<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function __construct(private UserRepositoryInterface $userRepository) {}

    public function index(): JsonResponse
    {
        return response()->json(UserResource::collection($this->userRepository->all()));
    }

    public function show(User $user): JsonResponse
    {
        return response()->json(UserResource::make($user));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['password'] = Hash::make($validated['password']);

        $user = $this->userRepository->create($validated);

        return response()->json(UserResource::make($user), 201);
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $validated = $request->validated();
        
        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $updated = $this->userRepository->update($user, $validated);

        return response()->json(UserResource::make($updated));
    }

    public function destroy(User $user): JsonResponse
    {
        $this->userRepository->delete($user);

        return response()->json(['message' => 'User deleted successfully.']);
    }
}
