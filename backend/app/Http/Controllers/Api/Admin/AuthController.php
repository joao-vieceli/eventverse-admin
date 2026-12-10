<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Concerns\AuthenticatesUsers;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Auth do backoffice. Sem registro público; somente role admin. */
class AuthController extends Controller
{
    use AuthenticatesUsers;

    public function login(Request $request): JsonResponse
    {
        $user = $this->attemptCredentials($request);

        if (! $user->isAdmin()) {
            return response()->json(['message' => 'O acesso à plataforma está disponível apenas para administradores.'], 403);
        }

        return response()->json($this->issueToken($user, 'admin'));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }
}
