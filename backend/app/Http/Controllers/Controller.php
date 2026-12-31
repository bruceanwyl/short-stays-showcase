<?php

namespace App\Http\Controllers;

use App\Http\Resources\ResultResource;

abstract class Controller
{
    /**
     * Expose only identifiers and success indicators from a mutation.
     */

    protected function result(array $changes): ResultResource
    {
        return new ResultResource($changes);
    }
}
