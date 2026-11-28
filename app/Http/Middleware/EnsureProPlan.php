<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProPlan
{
    public function handle(Request $request, Closure $next, ?string $feature = null): Response
    {
        $user = $request->user();

        if (!$user) {
            if ($request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => 'Autentikasi diperlukan.'], 401);
            }
            return redirect()->route('login');
        }

        $allowed = match ($feature) {
            'android_build' => $user->canBuildAndroid(),
            'custom_domain' => $user->canUseCustomDomain(),
            'source_export' => $user->canExportSource(),
            'studio' => $user->canAccessStudio(),
            default => $user->isPro() || $user->isAdmin(),
        };

        if (!$allowed) {
            $featureLabels = [
                'android_build' => 'Kompilasi APK / AAB Android',
                'custom_domain' => 'Custom Domain On-Demand TLS',
                'source_export' => 'Unduh Arsip ZIP Sumber Kode',
                'studio' => 'Studio AI Web Builder',
            ];
            $label = $featureLabels[$feature] ?? 'Fitur Paket Berbayar';
            $msg = "Fitur {$label} tidak tersedia pada paket langganan Anda saat ini. Silakan tingkatkan paket Anda.";

            if ($request->wantsJson() || $request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $msg,
                ], 403);
            }

            return redirect()->route('billing.index')->with('error', $msg);
        }

        return $next($request);
    }
}
