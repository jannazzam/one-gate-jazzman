<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSsoRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if ($user === null) {
            return redirect()->route('login');
        }

        if ($roles === []) {
            return $next($request);
        }

        $allowedRoles = collect($roles)
            ->flatMap(static fn (string $role): array => explode('|', $role))
            ->map(static fn (string $role): string => strtolower(trim($role)))
            ->filter()
            ->values()
            ->all();

        $sessionRole = $request->session()->get('sso.role');
        $roleColumn = config('sso_client.columns.role', 'role');
        $modelRole = is_string($roleColumn) && $roleColumn !== '' ? $user->getAttribute($roleColumn) : null;
        $currentRole = strtolower(trim((string) ($sessionRole ?? $modelRole ?? '')));

        if ($currentRole === '' || ! in_array($currentRole, $allowedRoles, true)) {
            abort(403, 'Anda tidak memiliki hak akses role yang sesuai untuk halaman ini.');
        }

        return $next($request);
    }
}
