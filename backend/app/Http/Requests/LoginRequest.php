<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Define the input contract for the login endpoint.
 */

final class LoginRequest extends FormRequest
{
    /**
     * Validate the login input contract.
     */

    public function rules(): array
    {
        return ['email' => 'required|email', 'password' => 'required|string'];
    }
}
