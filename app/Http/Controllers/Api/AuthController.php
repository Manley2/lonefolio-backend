<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Traits\ApiResponses;
use App\Http\Resources\UserResource;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Requests\UpdateAvatarRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    use ApiResponses;

    /**
     * Handle registration request.
     *
     * @param RegisterRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function register(RegisterRequest $request)
    {
        $validated = $request->validated();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'user',
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return $this->successResponse([
            'user' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
        ], 'Register berhasil', 201);
    }

    /**
     * Handle login request.
     *
     * @param LoginRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function login(LoginRequest $request)
    {
        $validated = $request->validated();

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau password salah.'],
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return $this->successResponse([
            'user' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
        ], 'Login berhasil');
    }

    /**
     * Get authenticated user.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function me(Request $request)
    {
        return $this->successResponse([
            'user' => new UserResource($request->user()),
        ]);
    }

    /**
     * Handle logout request.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return $this->successResponse(null, 'Logout berhasil');
    }

    /**
     * Handle role switcher (Dev Switcher).
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateRole(Request $request)
    {
        $validated = $request->validate([
            'role' => 'required|string|in:user,admin',
        ]);

        $user = $request->user();
        $user->role = $validated['role'];
        $user->save();

        return $this->successResponse([
            'user' => new UserResource($user),
        ], 'Role berhasil diperbarui');
    }

    /**
     * Handle profile modifications.
     *
     * @param UpdateProfileRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateProfile(UpdateProfileRequest $request)
    {
        $user = $request->user();
        $validated = $request->validated();

        $user->name = $validated['name'];
        $user->email = $validated['email'];

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return $this->successResponse([
            'user' => new UserResource($user),
        ], 'Profil berhasil diperbarui');
    }

    /**
     * Handle avatar uploading.
     *
     * @param UpdateAvatarRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateAvatar(UpdateAvatarRequest $request)
    {
        $user = $request->user();

        if ($request->hasFile('avatar')) {
            // Delete old avatar if exists
            if ($user->avatar) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($user->avatar);
            }

            $path = $request->file('avatar')->store('avatars', 'public');
            $user->avatar = $path;
            $user->save();

            return $this->successResponse([
                'user' => new UserResource($user),
            ], 'Avatar berhasil diperbarui');
        }

        return $this->errorResponse('File tidak ditemukan', 400);
    }

    /**
     * Get system health and environment status.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getSystemStatus(Request $request)
    {
        try {
            \Illuminate\Support\Facades\DB::connection()->getPdo();
            $dbStatus = 'Connected';
        } catch (\Exception $e) {
            $dbStatus = 'Disconnected';
        }

        return $this->successResponse([
            'php_version' => PHP_VERSION,
            'laravel_version' => \Illuminate\Foundation\Application::VERSION,
            'db_status' => $dbStatus,
            'environment' => config('app.env'),
            'app_url' => config('app.url'),
            'timezone' => config('app.timezone'),
        ], 'System status retrieved successfully');
    }

    /**
     * Admin: retrieve all users.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function adminGetUsers(Request $request)
    {
        $users = User::where('id', '!=', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return $this->successResponse([
            'users' => UserResource::collection($users),
        ]);
    }

    /**
     * Admin: update a user's role.
     *
     * @param Request $request
     * @param User $user
     * @return \Illuminate\Http\JsonResponse
     */
    public function adminUpdateUserRole(Request $request, User $user)
    {
        $validated = $request->validate([
            'role' => 'required|string|in:user,admin',
        ]);

        $user->role = $validated['role'];
        $user->save();

        return $this->successResponse([
            'user' => new UserResource($user),
        ], "Role user {$user->name} berhasil diperbarui");
    }
}
