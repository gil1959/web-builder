<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Mail\VerifyEmailOtpMail;
use App\Mail\ProfileOtpMail;
use Illuminate\Support\Facades\Mail;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    protected ?Plan $cachedResolvedPlan = null;
    protected ?string $cachedPlanLookupKey = null;

    protected $fillable = [
        'name',
        'email',
        'avatar_path',
        'phone',
        'address',
        'city',
        'bio',
        'google_id',
        'google_avatar',
        'password',
        'role',
        'plan',
        'plan_id',
        'pro_expires_at',
        'ai_credits',
        'max_ai_credits',
        'project_quota',
        'email_verified_at',
        'email_otp',
        'email_otp_expires_at',
        'pending_email',
        'profile_otp',
        'profile_otp_expires_at',
        'profile_otp_action',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'email_otp',
        'profile_otp',
    ];

    protected $casts = [
        'pro_expires_at' => 'datetime',
        'ai_credits' => 'integer',
        'max_ai_credits' => 'integer',
        'project_quota' => 'integer',
        'plan_id' => 'integer',
        'password' => 'hashed',
        'email_verified_at' => 'datetime',
        'email_otp_expires_at' => 'datetime',
        'profile_otp_expires_at' => 'datetime',
    ];

    protected $appends = [
        'max_projects',
        'max_ai_credits',
        'avatar_url',
        'capabilities',
    ];

    public function activePlan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    public function resolveCurrentPlan(): ?Plan
    {
        $isExpired = $this->pro_expires_at !== null && $this->pro_expires_at->isPast();
        $lookupKey = ($this->plan_id ?? 'none') . '|' . ($this->plan ?? 'starter') . '|' . ($isExpired ? 'exp' : 'act');

        if ($this->cachedPlanLookupKey === $lookupKey) {
            return $this->cachedResolvedPlan;
        }

        $resolved = null;

        try {
            if (!empty($this->plan_id) && !$isExpired) {
                $resolved = Plan::find($this->plan_id);
            }

            if (!$resolved) {
                if ($this->isPro()) {
                    $resolved = Plan::where('type', 'subscription')
                        ->where('is_active', true)
                        ->orderByDesc('price')
                        ->first()
                        ?? Plan::where('slug', 'pro_monthly')->first();
                } else {
                    $resolved = Plan::where('slug', 'starter_lifetime')->first()
                        ?? Plan::where('price', 0)->first();
                }
            }
        } catch (\Throwable $e) {
            $resolved = null;
        }

        $this->cachedPlanLookupKey = $lookupKey;
        $this->cachedResolvedPlan = $resolved;

        return $resolved;
    }

    public function getAvatarUrlAttribute(): ?string
    {
        if (!empty($this->avatar_path)) {
            if (str_starts_with($this->avatar_path, 'http') || str_starts_with($this->avatar_path, '/')) {
                return $this->avatar_path;
            }
            return '/storage/' . ltrim($this->avatar_path, '/');
        }

        if (!empty($this->google_avatar)) {
            return $this->google_avatar;
        }

        return null;
    }

    public function getMaxAiCreditsAttribute(): int
    {
        $storedMax = (int) ($this->attributes['max_ai_credits'] ?? 0);
        $currentCredits = (int) ($this->attributes['ai_credits'] ?? 0);
        $planBonus = (int) ($this->resolveCurrentPlan()?->ai_credits_bonus ?? ($this->isPro() ? 250000 : 50000));

        return max($storedMax, $currentCredits, $planBonus);
    }

    public function getMaxProjectsAttribute(): int
    {
        if (!is_null($this->project_quota) && (int) $this->project_quota >= 0) {
            return (int) $this->project_quota;
        }

        $plan = $this->resolveCurrentPlan();
        if ($plan && !is_null($plan->max_projects)) {
            return (int) $plan->max_projects;
        }

        return $this->isPro() ? 10 : 1;
    }

    public function canAccessStudio(): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        $plan = $this->resolveCurrentPlan();
        if ($plan) {
            return (bool) $plan->allow_studio;
        }

        return true;
    }

    public function canExportSource(): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        $plan = $this->resolveCurrentPlan();
        if ($plan) {
            return (bool) $plan->allow_source_export;
        }

        return $this->isPro();
    }

    public function canBuildAndroid(): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        $plan = $this->resolveCurrentPlan();
        if ($plan) {
            return (bool) $plan->allow_android_build;
        }

        return $this->isPro();
    }

    public function canUseCustomDomain(): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        $plan = $this->resolveCurrentPlan();
        if ($plan) {
            return (bool) $plan->allow_custom_domain;
        }

        return $this->isPro();
    }

    public function getCapabilitiesAttribute(): array
    {
        $plan = $this->resolveCurrentPlan();

        return [
            'plan_id' => $plan?->id,
            'plan_name' => $plan?->name ?? ($this->isPro() ? 'Paket Profesional' : 'Paket Pemula'),
            'plan_slug' => $plan?->slug ?? $this->plan,
            'max_projects' => $this->max_projects,
            'allow_studio' => $this->canAccessStudio(),
            'allow_source_export' => $this->canExportSource(),
            'allow_android_build' => $this->canBuildAndroid(),
            'allow_custom_domain' => $this->canUseCustomDomain(),
            'pro_expires_at' => $this->pro_expires_at?->toIso8601String(),
            'is_paid_plan' => $this->isPro(),
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isPro(): bool
    {
        return $this->plan === 'pro' && ($this->pro_expires_at === null || $this->pro_expires_at->isFuture());
    }

    public function hasVerifiedEmail(): bool
    {
        return !is_null($this->email_verified_at);
    }

    public function generateEmailOtp(): string
    {
        $otp = (string) random_int(100000, 999999);
        $this->update([
            'email_otp' => $otp,
            'email_otp_expires_at' => now()->addMinutes(15),
        ]);

        return $otp;
    }

    public function verifyEmailOtp(string $otp): bool
    {
        if (empty($this->email_otp) || empty($this->email_otp_expires_at)) {
            return false;
        }

        if ($this->email_otp_expires_at->isPast()) {
            return false;
        }

        if (trim($this->email_otp) !== trim($otp)) {
            return false;
        }

        $this->update([
            'email_verified_at' => now(),
            'email_otp' => null,
            'email_otp_expires_at' => null,
        ]);

        return true;
    }

    public function sendEmailVerificationOtp(): void
    {
        $otp = $this->generateEmailOtp();

        try {
            Mail::to($this->email)->send(new VerifyEmailOtpMail($this, $otp));
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning("Gagal mengirim email OTP verifikasi ke {$this->email}: " . $e->getMessage());
        }
    }

    public function generateProfileOtp(string $action, ?string $pendingEmail = null): string
    {
        $otp = (string) random_int(100000, 999999);
        $this->update([
            'profile_otp' => $otp,
            'profile_otp_expires_at' => now()->addMinutes(15),
            'profile_otp_action' => $action,
            'pending_email' => $pendingEmail,
        ]);

        return $otp;
    }

    public function sendProfileOtp(string $action, ?string $pendingEmail = null, ?string $targetEmail = null): string
    {
        $otp = $this->generateProfileOtp($action, $pendingEmail);
        $recipient = $targetEmail ?: $this->email;

        try {
            Mail::to($recipient)->send(new ProfileOtpMail($this, $otp, $action));
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning("Gagal mengirim email OTP profil ke {$recipient}: " . $e->getMessage());
        }

        return $otp;
    }

    public function verifyProfileOtp(string $otp, string $expectedAction): bool
    {
        if (
            empty($this->profile_otp) ||
            empty($this->profile_otp_expires_at) ||
            $this->profile_otp_action !== $expectedAction
        ) {
            return false;
        }

        if ($this->profile_otp_expires_at->isPast()) {
            return false;
        }

        return hash_equals(trim((string) $this->profile_otp), trim($otp));
    }

    public function clearProfileOtp(): void
    {
        $this->update([
            'profile_otp' => null,
            'profile_otp_expires_at' => null,
            'profile_otp_action' => null,
            'pending_email' => null,
        ]);
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'author_id');
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }
}
