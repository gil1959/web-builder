<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CaddyTlsVerifyController extends Controller
{
    /**
     * Endpoint On-Demand TLS Caddy Server
     * Caddy query param: ?domain=subdomain.vibecoder.my.id atau ?domain=customdomain.com
     */
    public function verify(Request $request): Response
    {
        $domain = $request->query('domain');

        if (empty($domain)) {
            return response('Domain tidak valid', 400);
        }

        $baseDomain = config('ai_agent.base_domain');

        // 1. Cek jika domain adalah Wildcard Subdomain resmi (*.vibecoder.my.id)
        if (str_ends_with($domain, '.' . $baseDomain)) {
            $subdomain = substr($domain, 0, -strlen('.' . $baseDomain));
            $exists = Project::where('subdomain', $subdomain)->exists();

            if ($exists) {
                return response('Authorized', 200);
            }
        }

        // 2. Cek jika domain adalah Custom Domain PRO terverifikasi
        $customExists = Project::where('custom_domain', $domain)
            ->where('custom_domain_verified', true)
            ->exists();

        if ($customExists) {
            return response('Authorized', 200);
        }

        return response('Unauthorized Domain', 403);
    }
}

