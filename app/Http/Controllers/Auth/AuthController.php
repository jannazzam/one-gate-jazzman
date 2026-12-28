<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\User;
use App\Services\Sso\SsoCodeService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function __construct(
        protected SsoCodeService $ssoCodeService,
    ) {}

    public function showLogin(Request $request): View
    {
        $projects = Project::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'base_url', 'icon', 'description', 'client_key']);

        $requestedProject = trim((string) $request->query('project', ''));
        $requestedClientKey = trim((string) $request->query('client_key', ''));

        $matchedProject = null;
        if ($requestedClientKey !== '') {
            $matchedProject = $projects->firstWhere('client_key', $requestedClientKey);
        } elseif ($requestedProject !== '') {
            $matchedProject = $projects->firstWhere('slug', $requestedProject)
                ?? $projects->firstWhere('id', $requestedProject);
        }

        $allowPortalLogin = (bool) config('sso.allow_portal_login', true);
        $defaultTarget = $matchedProject?->getKey() ?? ($allowPortalLogin && $projects->isEmpty() ? '__portal__' : '');
        $selectedTarget = (string) old('target', (string) $defaultTarget);

        return view('auth.login', [
            'projects' => $projects,
            'matchedProject' => $matchedProject,
            'selectedTarget' => $selectedTarget,
            'allowPortalLogin' => $allowPortalLogin,
            'ssoState' => (string) old('sso_state', (string) $request->query('state', '')),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $rawLogin = $request->input('login') ?? $request->input('username') ?? $request->input('email');
        $rawTarget = $request->input('target') ?? $request->input('project_id') ?? $request->input('project');

        $request->merge([
            'login' => is_string($rawLogin) ? trim($rawLogin) : $rawLogin,
            'target' => is_string($rawTarget) ? trim($rawTarget) : $rawTarget,
        ]);

        $validated = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'target' => ['required', 'string', 'max:100'],
            'sso_state' => ['nullable', 'string', 'max:255'],
        ], [
            'target.required' => 'Silakan pilih Web / Project tujuan terlebih dahulu.',
        ]);

        $identifier = Str::lower((string) $validated['login']);
        $throttleKey = 'sso-login|'.$request->ip().'|'.$identifier;
        $maxAttempts = max(1, (int) config('sso.rate_limits.login_per_minute', 10));

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withErrors(['login' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik."])
                ->withInput($request->only('login', 'target', 'remember', 'sso_state'));
        }

        $lookupColumn = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        /** @var User|null $user */
        $user = User::query()->where($lookupColumn, $identifier)->first();

        if ($user === null || ! Hash::check((string) $validated['password'], (string) $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withErrors(['login' => 'Username/email atau kata sandi tidak sesuai.'])
                ->withInput($request->only('login', 'target', 'remember', 'sso_state'));
        }

        if (! $user->is_active) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withErrors(['login' => 'Akun Anda sedang dinonaktifkan. Hubungi Portal Administrator.'])
                ->withInput($request->only('login', 'target', 'remember', 'sso_state'));
        }

        $target = (string) $validated['target'];
        $remember = $request->boolean('remember');

        if ($target === '__portal__') {
            if (! config('sso.allow_portal_login', true) || ! $user->is_portal_admin) {
                RateLimiter::hit($throttleKey, 60);

                return back()
                    ->withErrors(['target' => 'Akun Anda tidak memiliki akses ke Portal Admin SSO. Pilih aplikasi tujuan yang diizinkan.'])
                    ->withInput($request->only('login', 'target', 'remember', 'sso_state'));
            }

            RateLimiter::clear($throttleKey);
            Auth::login($user, $remember);
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
        }

        /** @var Project|null $project */
        $project = Project::query()
            ->where('is_active', true)
            ->where(static function ($query) use ($target): void {
                $query->where('id', $target)->orWhere('slug', $target);
            })
            ->first();

        if ($project === null) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withErrors(['target' => 'Web / Project tujuan tidak ditemukan atau sedang nonaktif.'])
                ->withInput($request->only('login', 'target', 'remember', 'sso_state'));
        }

        $access = $this->ssoCodeService->findActiveAccess($user, $project);
        if ($access === null) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withErrors(['target' => "Akun Anda belum memiliki izin akses aktif ke {$project->name}."])
                ->withInput($request->only('login', 'target', 'remember', 'sso_state'));
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user, $remember);
        $request->session()->regenerate();

        $callbackUrl = $this->ssoCodeService->issueRedirectUrl(
            user: $user,
            project: $project,
            access: $access,
            state: $validated['sso_state'] ?? null,
            request: $request,
        );

        return redirect()->away($callbackUrl);
    }

    public function showRegister(): View
    {
        abort_unless((bool) config('sso.allow_public_register', false), 404);

        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        abort_unless((bool) config('sso.allow_public_register', false), 404);

        $request->merge([
            'username' => Str::lower(trim((string) $request->input('username', ''))),
            'email' => Str::lower(trim((string) $request->input('email', ''))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:100', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'username')],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::query()->create([
            ...$validated,
            'is_active' => true,
            'is_portal_admin' => false,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Akun berhasil dibuat.');
    }

    public function showProfile(): View
    {
        return view('auth.profile', [
            'user' => Auth::user(),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $request->merge([
            'username' => Str::lower(trim((string) $request->input('username', ''))),
            'email' => Str::lower(trim((string) $request->input('email', ''))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:100', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($user->getKey())],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($user->getKey())],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $user->update($validated);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
