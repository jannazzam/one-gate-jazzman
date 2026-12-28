<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sso;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\User;
use App\Services\Sso\SsoCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class SsoAuthorizeController extends Controller
{
    public function __construct(
        protected SsoCodeService $ssoCodeService,
    ) {}

    public function authorize(Request $request): RedirectResponse|Response
    {
        $clientKey = trim((string) $request->query('client_key', ''));
        $projectSlug = trim((string) $request->query('project', ''));
        $state = $request->query('state');
        $stateStr = is_string($state) && $state !== '' ? $state : null;

        if ($clientKey === '' && $projectSlug === '') {
            return response()->view('sso.error', [
                'title' => 'Permintaan SSO Tidak Valid',
                'message' => 'Parameter client_key atau project tidak ditemukan pada permintaan otorisasi.',
                'project' => null,
            ], 400);
        }

        $project = Project::query()
            ->where('is_active', true)
            ->when(
                $clientKey !== '',
                static fn ($query) => $query->where('client_key', $clientKey),
                static fn ($query) => $query->where('slug', $projectSlug),
            )
            ->first();

        if ($project === null) {
            return response()->view('sso.error', [
                'title' => 'Aplikasi Tidak Tersedia',
                'message' => 'Aplikasi tujuan tidak terdaftar di Portal SSO atau sedang dinonaktifkan.',
                'project' => null,
            ], 404);
        }

        if (! Auth::check()) {
            return redirect()->route('login', array_filter([
                'project' => $project->slug,
                'state' => $stateStr,
            ]));
        }

        /** @var User $user */
        $user = $request->user();

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login', ['project' => $project->slug])
                ->withErrors(['login' => 'Akun Anda sedang dinonaktifkan. Hubungi Portal Administrator.']);
        }

        $access = $this->ssoCodeService->findActiveAccess($user, $project);
        if ($access === null) {
            return response()->view('sso.error', [
                'title' => 'Akses Aplikasi Ditolak',
                'message' => "Akun {$user->name} (@{$user->username}) tidak memiliki izin akses aktif untuk membuka {$project->name}.",
                'project' => $project,
            ], 403);
        }

        $callbackUrl = $this->ssoCodeService->issueRedirectUrl(
            user: $user,
            project: $project,
            access: $access,
            state: $stateStr,
            request: $request,
        );

        return redirect()->away($callbackUrl);
    }

    public function launch(Request $request, Project $project): RedirectResponse|Response
    {
        /** @var User $user */
        $user = $request->user();

        if (! $project->is_active || ! $user->is_active) {
            return response()->view('sso.error', [
                'title' => 'Aplikasi Tidak Dapat Dibuka',
                'message' => 'Akun atau project tujuan saat ini berstatus nonaktif.',
                'project' => $project,
            ], 403);
        }

        $access = $this->ssoCodeService->findActiveAccess($user, $project);
        if ($access === null) {
            return response()->view('sso.error', [
                'title' => 'Akses Aplikasi Ditolak',
                'message' => "Anda belum memiliki izin akses aktif untuk membuka {$project->name}.",
                'project' => $project,
            ], 403);
        }

        $callbackUrl = $this->ssoCodeService->issueRedirectUrl(
            user: $user,
            project: $project,
            access: $access,
            request: $request,
        );

        return redirect()->away($callbackUrl);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $redirectTo = $request->query('redirect_to');
        if (is_string($redirectTo) && $this->ssoCodeService->isAllowedRedirectUrl($redirectTo)) {
            return redirect()->away($redirectTo);
        }

        $projectSlug = trim((string) $request->query('project', ''));
        if ($projectSlug !== '' && Project::query()->where('slug', $projectSlug)->where('is_active', true)->exists()) {
            return redirect()
                ->route('login', ['project' => $projectSlug])
                ->with('success', 'Anda telah keluar dari sesi SSO.');
        }

        return redirect()
            ->route('login')
            ->with('success', 'Anda telah keluar dari sesi SSO.');
    }
}
