<?php

namespace App\Http\Controllers;

use App\Authorization\StaffAccess;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\SessionResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Handle HTTP requests for session.
 */

final class SessionController extends Controller
{
    /**
     * Verify demo credentials and issue a four-hour Sanctum session.
     */

    public function login(LoginRequest $request, StaffAccess $access)
    {
        $user = User::where('email', $request->validated('email'))->first();
        abort_unless($user && Hash::check($request->validated('password'), $user->password), 401, 'Incorrect sign-in details.');

        return new SessionResource($access->session($user) + ['token' => $user->createToken('local-demo', ['*'], now()->addHours(4))->plainTextToken]);
    }

    /**
     * Refresh the effective permissions of the authenticated account.
     */

    public function me(Request $request, StaffAccess $access)
    {
        return new SessionResource($access->session($request->user()));
    }

    /**
     * Revoke only the active Sanctum token.
     */

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
