<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SsoClientController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        $state = Str::random(40);
        $request->session()->put('sso_state', $state);

        $portalUrl = rtrim((string) config('sso_client.portal_url'), '/');
        $query = http_build_query([
            'client_key' => (string) config('sso_client.client_key'),
            'state' => $state,
        ]);

        return redirect()->away("{$portalUrl}/sso/authorize?{$query}");
    }

    public function callback(Request $request): RedirectResponse
    {
        $code = trim((string) $request->query('code', ''));
        $state = (string) $request->query('state', '');
        $expectedState = (string) $request->session()->pull('sso_state', '');

        if ($code === '') {
            abort(400, 'Parameter authorization code SSO tidak ditemukan.');
        }

        if ($expectedState !== '') {
            if ($state === '' || ! hash_equals($expectedState, $state)) {
                abort(403, 'State SSO tidak valid atau sesi kedaluwarsa.');
            }
        } elseif (config('sso_client.require_state', false)) {
            abort(403, 'State SSO wajib disertakan.');
        }

        $exchangeBaseUrl = rtrim(
            (string) (config('sso_client.portal_internal_url') ?: config('sso_client.portal_url')),
            '/'
        );

        $response = Http::acceptJson()
            ->timeout((int) config('sso_client.timeout', 10))
            ->post("{$exchangeBaseUrl}/api/sso/exchange", [
                'code' => $code,
                'client_key' => (string) config('sso_client.client_key'),
                'client_secret' => (string) config('sso_client.client_secret'),
            ]);

        if (! $response->successful()) {
            $message = (string) ($response->json('message') ?? 'Gagal memverifikasi sesi SSO dengan Portal.');
            abort(401, $message);
        }

        $ssoUser = $response->json('user');
        if (! is_array($ssoUser) || empty($ssoUser['id']) || empty($ssoUser['email'])) {
            abort(502, 'Payload pengguna dari SSO Portal tidak lengkap.');
        }

        $user = $this->syncLocalUser($ssoUser);
        $role = (string) ($ssoUser['role'] ?? 'staff');

        Auth::login($user, remember: false);
        $request->session()->regenerate();
        $request->session()->put('sso', [
            'user_id' => (string) $ssoUser['id'],
            'role' => $role,
            'project_slug' => (string) ($response->json('project.slug') ?? config('sso_client.project_slug')),
            'authenticated_at' => now()->toIso8601String(),
        ]);

        return redirect()->intended((string) config('sso_client.redirect_after_login', '/'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if (! config('sso_client.single_logout', true)) {
            return redirect()->route('login');
        }

        $portalUrl = rtrim((string) config('sso_client.portal_url'), '/');
        $projectSlug = trim((string) config('sso_client.project_slug', ''));
        $query = $projectSlug !== '' ? '?'.http_build_query(['project' => $projectSlug]) : '';

        return redirect()->away("{$portalUrl}/sso/logout{$query}");
    }

    /**
     * Synchronize the local Laravel user account neutrally (works with both
     * auto-increment integer IDs and UUID primary keys, matching by email by default).
     *
     * @param  array<string, mixed>  $ssoUser
     */
    protected function syncLocalUser(array $ssoUser): Authenticatable
    {
        /** @var class-string<Model&Authenticatable> $userModel */
        $userModel = (string) config('sso_client.user_model', User::class);
        $matchBy = strtolower((string) config('sso_client.match_by', 'email'));
        $ssoId = (string) $ssoUser['id'];
        $email = Str::lower(trim((string) $ssoUser['email']));

        $ssoIdColumn = config('sso_client.columns.sso_id', 'sso_id');
        $hasSsoIdColumn = $this->hasColumn($userModel, is_string($ssoIdColumn) ? $ssoIdColumn : null);

        /** @var (Model&Authenticatable)|null $user */
        $user = match ($matchBy) {
            'uuid' => $userModel::query()->find($ssoId)
                ?? $userModel::query()->where('email', $email)->first(),
            'sso_id' => ($hasSsoIdColumn ? $userModel::query()->where((string) $ssoIdColumn, $ssoId)->first() : null)
                ?? $userModel::query()->where('email', $email)->first(),
            default => $userModel::query()->where('email', $email)->first(),
        };

        if ($user === null) {
            $user = new $userModel;
            if ($matchBy === 'uuid') {
                $user->setAttribute($user->getKeyName(), $ssoId);
            }
            if ($this->hasColumn($userModel, 'email_verified_at')) {
                $user->setAttribute('email_verified_at', now());
            }
            $user->setAttribute('password', Hash::make(Str::random(40)));
        }

        $user->setAttribute('name', (string) ($ssoUser['name'] ?? 'Pengguna SSO'));
        $user->setAttribute('email', $email);

        if ($hasSsoIdColumn) {
            $user->setAttribute((string) $ssoIdColumn, $ssoId);
        }

        $roleColumn = config('sso_client.columns.role', 'role');
        if ($this->hasColumn($userModel, is_string($roleColumn) ? $roleColumn : null)) {
            $user->setAttribute((string) $roleColumn, (string) ($ssoUser['role'] ?? 'staff'));
        }

        $usernameColumn = config('sso_client.columns.username', null);
        if (isset($ssoUser['username']) && $ssoUser['username'] !== '' && $this->hasColumn($userModel, is_string($usernameColumn) ? $usernameColumn : null)) {
            $user->setAttribute((string) $usernameColumn, Str::lower((string) $ssoUser['username']));
        }

        $user->save();

        return $user;
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    protected function hasColumn(string $modelClass, ?string $column): bool
    {
        if ($column === null || $column === '') {
            return false;
        }

        /** @var Model $instance */
        $instance = new $modelClass;

        return $instance->getConnection()
            ->getSchemaBuilder()
            ->hasColumn($instance->getTable(), $column);
    }
}
