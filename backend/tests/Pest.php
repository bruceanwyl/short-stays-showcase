<?php

use Tests\TestCase;

pest()->extend(TestCase::class)->beforeEach(function () {
    if (DB::connection()->getDatabaseName() !== 'stays_test') {
        throw new RuntimeException('Use stays_test only.');
    }
})->in('Feature', 'Integration', 'Migration');
