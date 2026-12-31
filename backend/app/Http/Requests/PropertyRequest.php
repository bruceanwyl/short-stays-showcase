<?php

namespace App\Http\Requests;

use App\Models\CancellationPolicy;
use App\Models\ResourcePool;
use App\Models\RoomType;
use Illuminate\Foundation\Http\FormRequest;

abstract class PropertyRequest extends FormRequest
{
    /**
     * Authorize the owning model and reject references outside the selected property.
     */

    protected function permits(string $capability, ?string $model = null, string $ability = 'update'): bool
    {
        $property = $this->route('property');
        if (! $model && ! $this->user()->can($capability)) {
            return false;
        }
        if ($model) {
            $record = $model::findOrFail($this->route('id'));
            if (! $this->user()->can($ability, $record) || $record->propertyId() !== $property->id) {
                return false;
            }
        }
        $references = ['copy_from' => RoomType::class,
            'room_type_id' => RoomType::class,
            'resource_pool_id' => ResourcePool::class,
            'cancellation_policy_id' => CancellationPolicy::class,
            'policy_id' => CancellationPolicy::class];
        $payload = $this->all();
        array_walk_recursive($payload, function ($id, $key) use ($references, $property) {
            if (isset($references[$key]) && $id !== null) {
                abort_unless(is_string($id) && $references[$key]::atProperty($property)->whereKey($id)->exists(), 403);
            }
        });

        return true;
    }
}
