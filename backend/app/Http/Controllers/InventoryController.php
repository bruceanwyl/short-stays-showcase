<?php

namespace App\Http\Controllers;

use App\Application\Inventory;
use App\Http\Requests\CreateClosureRequest;
use App\Http\Requests\CreatePoolRequest;
use App\Http\Requests\DeleteClosureRequest;
use App\Http\Requests\DeletePoolRequest;
use App\Http\Requests\UpdateClosureRequest;
use App\Http\Requests\UpdatePoolRequest;
use App\Models\Property;

/**
 * Handle HTTP requests for inventory.
 */

final class InventoryController extends Controller
{
    /**
     * Check existing inventory commitments before resizing the pool.
     */

    public function updatePool(UpdatePoolRequest $request, Inventory $service, Property $property, string $id)
    {
        return $this->result($service->updatePool($property, $id, $request->validated()));
    }

    /**
     * Remove physical stock only when all dependent records are absent.
     */

    public function deletePool(DeletePoolRequest $request, Inventory $service, Property $property, string $id)
    {
        return $this->result($service->deletePool($property, $id));
    }

    /**
     * Create physical stock in the selected property.
     */

    public function createPool(CreatePoolRequest $request, Inventory $service, Property $property)
    {
        return $this->result($service->createPool($property, $request->validated()));
    }

    /**
     * Reserve maintenance capacity under the physical pool lock.
     */

    public function createClosure(CreateClosureRequest $request, Inventory $service, Property $property)
    {
        return $this->result($service->createClosure($property, $request->validated()));
    }

    /**
     * Replace a closure after crediting its existing allocation.
     */

    public function updateClosure(UpdateClosureRequest $request, Inventory $service, Property $property, string $id)
    {
        return $this->result($service->updateClosure($property, $id, $request->validated()));
    }

    /**
     * Release maintenance inventory under the pool lock.
     */

    public function deleteClosure(DeleteClosureRequest $request, Inventory $service, Property $property, string $id)
    {
        return $this->result($service->deleteClosure($property, $id));
    }
}
