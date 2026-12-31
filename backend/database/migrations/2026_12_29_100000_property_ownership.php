<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Stage a UUID copy while the application and scheduler are offline.
 * Keep contract JSON byte-identical. Only live pricing rules contain policy references.
 */

return new class extends Migration
{
    private const TABLES = ['users', 'roles', 'permissions', 'resource_pools', 'room_types', 'cancellation_policies', 'policy_revisions', 'rate_plans', 'daily_rates', 'maintenance_blocks', 'reservations', 'sessions', 'personal_access_tokens', 'role_has_permissions', 'model_has_permissions', 'model_has_roles'];

    private const TARGETS = ['model_id' => 'users', 'tokenable_id' => 'users', 'user_id' => 'users', 'role_id' => 'roles', 'permission_id' => 'permissions', 'resource_pool_id' => 'resource_pools', 'room_type_id' => 'room_types', 'cancellation_policy_id' => 'cancellation_policies', 'policy_id' => 'cancellation_policies', 'active_revision_id' => 'policy_revisions', 'policy_revision_id' => 'policy_revisions', 'rate_plan_id' => 'rate_plans'];

    private array $keys = [];

    private string $alder;

    /**
     * Validate staged relationships before atomically renaming the MariaDB tables.
     */

    public function up(): void
    {
        $this->alder = (string) Str::uuid7();
        Schema::create('next_properties', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('slug')->unique();
            $t->string('name');
            $t->text('description');
        });
        DB::table('next_properties')->insert(['id' => $this->alder, 'slug' => 'alder-and-tide', 'name' => 'Alder & Tide', 'description' => 'A coastal retreat with private garden suites overlooking Alder Bay.']);
        foreach (self::TABLES as $table) {
            DB::statement("CREATE TABLE next_$table LIKE $table");
            foreach (DB::select("SHOW COLUMNS FROM $table") as $field) {
                $key = $field->Field;
                if ($key === 'id' && str_contains($field->Extra, 'auto_increment') && $table !== 'personal_access_tokens') {
                    foreach (DB::table($table)->orderBy('id')->pluck('id') as $id) {
                        $this->keys[$table][$id] = (string) Str::uuid7();
                    }
                } elseif (! isset(self::TARGETS[$key])) {
                    continue;
                }
                $nullable = $field->Null === 'YES' ? 'NULL' : 'NOT NULL';
                DB::statement("ALTER TABLE next_$table MODIFY $key CHAR(36) $nullable");
            }
            if (in_array($table, ['resource_pools', 'cancellation_policies'])) {
                DB::statement("ALTER TABLE next_$table ADD property_id CHAR(36) NOT NULL REFERENCES next_properties(id)");
            }
        }
        foreach (self::TABLES as $table) {
            $this->copy($table);
        }
        $constraints = DB::select('SELECT k.TABLE_NAME,k.COLUMN_NAME,k.REFERENCED_TABLE_NAME,r.DELETE_RULE FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME AND r.TABLE_NAME=k.TABLE_NAME WHERE k.TABLE_SCHEMA=database()');
        foreach ($constraints as $fk) {
            if (in_array($fk->TABLE_NAME, self::TABLES)) {
                DB::statement("ALTER TABLE next_{$fk->TABLE_NAME} ADD FOREIGN KEY ({$fk->COLUMN_NAME}) REFERENCES next_{$fk->REFERENCED_TABLE_NAME}(id) ON DELETE {$fk->DELETE_RULE}");
            }
        }
        Schema::create('next_property_user', function (Blueprint $t) {
            $t->foreignUuid('property_id')->constrained('next_properties');
            $t->foreignUuid('user_id')->constrained('next_users');
            $t->primary(['property_id', 'user_id']);
        });
        foreach (DB::table('next_users')->pluck('id') as $user) {
            DB::table('next_property_user')->insert(['user_id' => $user, 'property_id' => $this->alder]);
        }
        $swap = ['next_properties TO properties', 'next_property_user TO property_user'];
        foreach (self::TABLES as $table) {
            $swap[] = "$table TO legacy_$table, next_$table TO $table";
        }
        DB::statement('RENAME TABLE '.implode(', ', $swap));
        Schema::withoutForeignKeyConstraints(function () {
            foreach (self::TABLES as $table) {
                Schema::drop("legacy_$table");
            }
        });
        DB::table('cache')->where('key', 'like', '%spatie.permission.cache')->delete();
    }

    private function copy(string $table): void
    {
        $batch = [];
        foreach (DB::table($table)->get() as $record) {
            $row = (array) $record;
            if (in_array($table, ['resource_pools', 'cancellation_policies'])) {
                $row['property_id'] = $this->alder;
            }
            if (isset($this->keys[$table])) {
                $row['id'] = $this->keys[$table][$row['id']];
            }
            array_walk($row, $this->remap(...));
            if (isset($row['pricing_config'])) {
                $config = json_decode($row['pricing_config'], true, 512, JSON_THROW_ON_ERROR);
                array_walk_recursive($config, $this->remap(...));
                $row['pricing_config'] = json_encode($config, JSON_THROW_ON_ERROR);
            }
            $batch[] = $row;
            if (count($batch) === 100) {
                DB::table("next_$table")->insert($batch);
                $batch = [];
            }
        }
        if ($batch) {
            DB::table("next_$table")->insert($batch);
        }
        if (DB::table($table)->count() !== DB::table("next_$table")->count()) {
            throw new RuntimeException("Incomplete copy of $table");
        }
    }

    private function remap(mixed &$value, string $key): void
    {
        if (isset(self::TARGETS[$key]) && $value !== null) {
            $value = $this->keys[self::TARGETS[$key]][$value] ?? throw new RuntimeException("Unresolved $key");
        }
    }
};
