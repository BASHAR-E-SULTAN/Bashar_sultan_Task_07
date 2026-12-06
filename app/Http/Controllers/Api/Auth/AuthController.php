<?php

namespace App\Http\Controllers\Api\Auth;

use App\Enums\RoleName;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    /**
     * Public registration. A new account always gets the "patient" role.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create($request->validated()); // password is hashed by the model cast
        $user->assignRole(RoleName::Patient->value);

        $token = JWTAuth::fromUser($user);

        return ApiResponse::success([
            'user' => UserResource::make($user)->resolve(),
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => config('jwt.ttl') * 60, // seconds
        ], 'User registered successfully.', 201);
    }

    /**
     * Login with email + password. Returns the JWT token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->only('email', 'password');

        try {
            $token = JWTAuth::attempt($credentials);
        } catch (JWTException $e) {
            throw new BusinessRuleException('TOKEN_ERROR', 'Could not create the token.', 500);
        }

        if (!$token) {
            throw new BusinessRuleException('INVALID_CREDENTIALS', 'Invalid email or password.', 401);
        }

        $user = User::where('email', $credentials['email'])->first();

        return ApiResponse::success([
            'user' => UserResource::make($user)->resolve(),
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => config('jwt.ttl') * 60,
        ], 'Login successful.');
    }

    /**
     * Current user with his roles and permissions.
     */
    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success(
            UserResource::make($request->user())->resolve(),
            'Current user.'
        );
    }

    /**
     * Logout: the token is added to the blacklist so it cannot be used again.
     */
    public function logout(): JsonResponse
    {
        try {
            JWTAuth::parseToken()->invalidate();
        } catch (JWTException $e) {
            throw new BusinessRuleException('LOGOUT_FAILED', 'Failed to log out.', 500);
        }

        return ApiResponse::success(null, 'Successfully logged out.');
    }
}
