<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Garante que um token Sanctum emitido para um contexto (site|admin)
 * não seja usado nas rotas do outro. Tokens transitórios de teste
 * (Sanctum::actingAs) e o token legado "auth" seguem a role do usuário.
 */
class EnsureTokenContext
{
    public function handle(Request $request, Closure $next, string $context): Response
    {
        $token = $request->user()?->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            // Só tokens reais emitidos por um contexto são escopados; mocks
            // de teste (Sanctum::actingAs, sem nome de contexto) passam.
            $knownContexts = ['site-auth', 'admin-auth', 'auth'];
            $allowed = $context === 'admin'
                ? ['admin-auth', 'auth']
                : ['site-auth'];

            if (in_array($token->name, $knownContexts, true) && ! in_array($token->name, $allowed, true)) {
                return response()->json(['message' => 'Token não autorizado para este contexto.'], 403);
            }
        }

        return $next($request);
    }
}
