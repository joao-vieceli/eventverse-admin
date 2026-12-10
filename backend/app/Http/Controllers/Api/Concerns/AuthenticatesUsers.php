<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

trait AuthenticatesUsers
{
    protected function attemptCredentials(Request $request): User
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $user = User::where('email', strtolower(trim((string) $request->email)))->first();

        // Contas só-Google têm password null — login por senha sempre falha (422)
        if (! $user || ! $user->password || ! Hash::check((string) $request->password, $user->password)) {
            throw ValidationException::withMessages(['email' => [__('auth.failed')]]);
        }

        return $user;
    }

    protected function issueToken(User $user, string $context): array
    {
        $name = $context.'-auth';
        $user->tokens()->where('name', $name)->delete();
        $expires = $context === 'admin' ? now()->addHours(12) : now()->addDays(30);
        $token = $user->createToken($name, [$context], $expires)->plainTextToken;

        return ['user' => $user->toAuthArray(), 'token' => $token, 'token_type' => 'Bearer', 'context' => $context];
    }
}
