<?php

namespace App\Http\Middleware;

use App\Services\SiteSettingService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user();
        $siteSettings = app(SiteSettingService::class)->getPublicData();

        return [
            ...parent::share($request),
            'csrf_token' => csrf_token(),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'avatar_path' => $user->avatar_path,
                    'avatar_url' => $user->avatar_url,
                    'phone' => $user->phone,
                    'address' => $user->address,
                    'city' => $user->city,
                    'bio' => $user->bio,
                    'role' => $user->role,
                    'plan' => $user->plan,
                    'plan_id' => $user->plan_id,
                    'ai_credits' => $user->ai_credits,
                    'max_ai_credits' => $user->max_ai_credits,
                    'max_projects' => $user->max_projects,
                    'capabilities' => $user->capabilities,
                ] : null,
            ],
            'impersonation' => $request->session()->has('impersonator_admin_id') ? [
                'active' => true,
                'admin_id' => $request->session()->get('impersonator_admin_id'),
                'admin_name' => $request->session()->get('impersonator_admin_name', 'Administrator'),
            ] : [
                'active' => false,
            ],
            'site_settings' => $siteSettings,
            'flash' => [
                'message' => fn () => $request->session()->get('message'),
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
