<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Define the input contract for the hold endpoint.
 */

final class HoldRequest extends FormRequest
{
    /**
     * Allow guests to request a published listing without a staff account.
     */

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validate the hold input contract.
     */

    public function rules(): array
    {
        return ['room_id' => 'required|uuid',
            'rate_plan_id' => 'required|uuid',
            'check_in' => 'required|date_format:Y-m-d',
            'check_out' => 'required|date_format:Y-m-d',
            'revision_id' => 'required|uuid',
            'total_cents' => 'required|integer|min:0',
            'guests' => 'nullable|integer|min:1|max:50',
            'addons' => 'sometimes|array',
            'addons.*' => 'string|distinct'];
    }
}
