<?php

declare(strict_types=1);

namespace App\Services\Sso;

use App\Enums\ProjectRole;
use App\Models\Project;
use App\Models\ProjectUser;
use App\Models\SsoAuthorizationCode;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class SsoCodeService
{
    /**
     * Issue a short-lived one-time authorization code and return the callback redirect URL.
     */
    public function issueRedirectUrl(
        User $user,
        Project $project,
        ProjectUser $access,
        ?string $state = null,
        ?Request $request = null,
    ): string {
        $plainCode = $this->issueCode($user, $project, $access, $state, $request);

        return $this->buildCallbackUrl($project, $plainCode, $state);
    }

    /**
     * Persist a hashed one-time authorization code and return its plain token.
     */
    public function issueCode(
        User $user,
        Project $project,
        ProjectUser $access,
        ?string $state = null,
        ?Request $request = null,
    ): string {
        $plainCode = Str::random(64);
        $ttlSeconds = max(10, (int) config('sso.code_ttl_seconds', 60));
        $roleValue = $access->role instanceof ProjectRole
            ? $access->role->value
            : (string) $access->role;

        SsoAuthorizationCode::query()->create([
            'user_id' => $user->getKey(),
            'project_id' => $project->getKey(),
            'code_hash' => hash('sha256', $plainCode),
            'role_snapshot' => $roleValue,
            'state' => filled($state) ? Str::limit((string) $state, 255, '') : null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent() ? Str::limit((string) $request->userAgent(), 500, '') : null,
            'expires_at' => now()->addSeconds($ttlSeconds),
        ]);

        return $plainCode;
    }

    public function buildCallbackUrl(Project $project, string $plainCode, ?string $state = null): string
    {
        $callback = (string) $project->sso_callback_url;
        $separator = str_contains($callback, '?') ? '&' : '?';

        $params = ['code' => $plainCode];
        if (filled($state)) {
            $params['state'] = $state;
        }

        return $callback.$separator.http_build_query($params);
    }

    /**
     * Atomically validate client credentials, consume one-time code, and return user payload.
     *
     * @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string, message?: string}
     */
    public function exchangeCode(string $plainCode, string $clientKey, string $clientSecret): array
    {
        /** @var Project|null $project */
        $project = Project::query()
            ->where('client_key', trim($clientKey))
            ->where('is_active', true)
            ->first();

        if ($project === null) {
            return $this->failure(401, 'invalid_client', 'Kredensial client SSO tidak valid atau project nonaktif.');
        }

        try {
            $storedSecret = (string) $project->client_secret;
        } catch (Throwable) {
            return $this->failure(401, 'invalid_client', 'Kredensial client SSO tidak valid.');
        }

        if ($storedSecret === '' || ! hash_equals($storedSecret, $clientSecret)) {
            return $this->failure(401, 'invalid_client', 'Kredensial client SSO tidak valid.');
        }

        $codeHash = hash('sha256', $plainCode);

        return DB::transaction(function () use ($codeHash, $project): array {
            /** @var SsoAuthorizationCode|null $authCode */
            $authCode = SsoAuthorizationCode::query()
                ->where('code_hash', $codeHash)
                ->lockForUpdate()
                ->first();

            if ($authCode === null) {
                return $this->failure(422, 'invalid_code', 'Authorization code tidak valid atau tidak ditemukan.');
            }

            if ((string) $authCode->project_id !== (string) $project->getKey()) {
                return $this->failure(422, 'project_mismatch', 'Authorization code tidak diterbitkan untuk project ini.');
            }

            if ($authCode->used_at !== null) {
                return $this->failure(422, 'code_already_used', 'Authorization code sudah pernah digunakan.');
            }

            if ($authCode->expires_at === null || $authCode->expires_at->isPast()) {
                return $this->failure(422, 'code_expired', 'Authorization code sudah kedaluwarsa.');
            }

            $authCode->forceFill(['used_at' => now()])->save();

            /** @var User|null $user */
            $user = User::query()->find($authCode->user_id);
            if ($user === null || ! $user->is_active) {
                return $this->failure(403, 'user_inactive', 'Akun pengguna tidak ditemukan atau sedang nonaktif.');
            }

            $access = $this->findActiveAccess($user, $project);
            if ($access === null) {
                return $this->failure(403, 'access_revoked', 'Hak akses pengguna ke project ini telah dicabut atau nonaktif.');
            }

            $role = $access->role instanceof ProjectRole
                ? $access->role->value
                : (string) ($access->role ?: $authCode->role_snapshot);

            return [
                'ok' => true,
                'status' => 200,
                'data' => [
                    'user' => [
                        'id' => (string) $user->getKey(),
                        'name' => (string) $user->name,
                        'username' => (string) $user->username,
                        'email' => (string) $user->email,
                        'role' => $role,
                    ],
                    'project' => [
                        'id' => (string) $project->getKey(),
                        'slug' => (string) $project->slug,
                        'name' => (string) $project->name,
                    ],
                ],
            ];
        });
    }

    /**
     * Find an active authorization record connecting the user and project.
     */
    public function findActiveAccess(User $user, Project $project): ?ProjectUser
    {
        if (! $user->is_active || ! $project->is_active) {
            return null;
        }

        return ProjectUser::query()
            ->where('user_id', $user->getKey())
            ->where('project_id', $project->getKey())
            ->where('is_active', true)
            ->first();
    }

    /**
     * Validate that an arbitrary logout redirect URL matches an active registered project's host.
     */
    public function isAllowedRedirectUrl(?string $url): bool
    {
        if (! filled($url)) {
            return false;
        }

        $parts = parse_url((string) $url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $port = $parts['port'] ?? null;

        if ($host === '' || ! in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        return Project::query()
            ->where('is_active', true)
            ->get(['base_url'])
            ->contains(static function (Project $project) use ($scheme, $host, $port): bool {
                $baseParts = parse_url((string) $project->base_url);

                return strtolower((string) ($baseParts['scheme'] ?? '')) === $scheme
                    && strtolower((string) ($baseParts['host'] ?? '')) === $host
                    && ($baseParts['port'] ?? null) === $port;
            });
    }

    /**
     * @return array{ok: false, status: int, error: string, message: string}
     */
    protected function failure(int $status, string $error, string $message): array
    {
        return [
            'ok' => false,
            'status' => $status,
            'error' => $error,
            'message' => $message,
        ];
    }
}
