<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Define the input contract for the calendar endpoint.
 */

final class CalendarRequest extends FormRequest
{
    /**
     * Allow guests to request a published listing without a staff account.
     */

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validate the calendar input contract.
     */

    public function rules(): array
    {
        return ['room_id' => 'required|uuid', 'start_date' => 'required|date_format:Y-m-d', 'end_date' => 'required|date_format:Y-m-d'];
    }
}
