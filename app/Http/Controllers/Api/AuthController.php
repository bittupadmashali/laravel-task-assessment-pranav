<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    /**
     * Register a new user.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create($request->validated());

        return $this->successResponse([
            'user' => new UserResource($user),
            'token' => $user->createToken('task-management-token')->plainTextToken,
            'token_type' => 'Bearer',
        ], 'User registered successfully.', Response::HTTP_CREATED);
    }

    /**
     * Login user and issue an API token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            return $this->errorResponse(
                'Invalid credentials.',
                ['email' => ['These credentials do not match our records.']],
                Response::HTTP_UNAUTHORIZED
            );
        }

        return $this->successResponse([
            'user' => new UserResource($user),
            'token' => $user->createToken('task-management-token')->plainTextToken,
            'token_type' => 'Bearer',
        ], 'Login successful.');
    }

    /**
     * Revoke the current access token.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->successResponse(null, 'Logged out successfully.');
    }
}
