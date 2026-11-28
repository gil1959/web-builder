<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSufficientAiCredits
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || $request->user()->ai_credits < 500) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kredit Token AI Anda tidak mencukupi untuk memproses permintaan ini. Silakan isi ulang kuota kredit token Anda.',
            ], 402);
        }

        return $next($request);
    }
}

