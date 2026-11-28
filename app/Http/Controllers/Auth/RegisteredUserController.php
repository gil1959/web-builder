<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;

use App\Services\PageConfigService;

class RegisteredUserController extends Controller
{
    public function create(PageConfigService $pageConfig): Response
    {
        return Inertia::render('Auth/Register', [
            'pageConfig' => $pageConfig->getPageConfig('register'),
            'customSections' => $pageConfig->getVisibleSections('register'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $starterPlan = Plan::where('slug', 'starter_lifetime')->where('is_active', true)->first()
            ?? Plan::where('price', 0)->where('is_active', true)->first();
        $initialCredits = (int) ($starterPlan?->ai_credits_bonus ?: 50000);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'user',
            'plan' => 'starter',
            'plan_id' => $starterPlan?->id,
            'ai_credits' => $initialCredits,
            'max_ai_credits' => $initialCredits,
        ]);

        $user->sendEmailVerificationOtp();

        Auth::login($user);

        return redirect()->route('verification.notice');
    }
}
