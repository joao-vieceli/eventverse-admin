<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(): JsonResponse
    {
        $users = User::with('roleRelation:id,name,slug')
            ->orderBy('created_at')
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'cpf' => $u->cpf,
                'cep' => $u->cep,
                'role' => $u->role_slug ?? 'user',
                'created_at' => $u->created_at?->toIso8601String() ?? null,
            ]);

        return response()->json(['data' => $users->values()->all()]);
    }

    public function show(User $user): JsonResponse
    {
        $user->load('roleRelation:id,name,slug');

        return response()->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'cpf' => $user->cpf,
                'cep' => $user->cep,
                'role' => $user->role_slug ?? 'user',
                'created_at' => $user->created_at?->toIso8601String(),
            ],
        ]);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'cpf' => ['nullable', 'string', 'max:14'],
            'cep' => ['nullable', 'string', 'max:10'],
            'role' => ['required', 'string', 'exists:roles,slug'],
        ]);

        $role = Role::where('slug', $validated['role'])->firstOrFail();

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'cpf' => $validated['cpf'] ?? null,
            'cep' => $validated['cep'] ?? null,
            'role_id' => $role->id,
        ]);

        $user->load('roleRelation:id,name,slug');

        return response()->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'cpf' => $user->cpf,
                'cep' => $user->cep,
                'role' => $user->role_slug ?? 'user',
                'created_at' => $user->created_at?->toIso8601String(),
            ],
        ]);
    }
}
