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

        $provisioner = app(\App\Services\Hosting\SubdomainProvisioner::class);
        $cleanDomain = $provisioner->normalizeDomain($domain);

        // 1. Cek jika domain adalah subdomain proyek (*.root_domain)
        foreach ($provisioner->getCandidateBaseDomains($cleanDomain) as $baseDomain) {
            if ($baseDomain !== '' && str_ends_with($cleanDomain, '.' . $baseDomain)) {
                $subdomain = substr($cleanDomain, 0, -strlen('.' . $baseDomain));
                if (
                    $subdomain !== ''
                    && !str_contains($subdomain, '.')
                    && !in_array($subdomain, \App\Services\Hosting\SubdomainProvisioner::RESERVED_SUBDOMAINS, true)
                    && Project::where('subdomain', $subdomain)->exists()
                ) {
                    return response('Authorized', 200);
                }
            }
        }

        // 2. Cek jika domain adalah Custom Domain PRO terverifikasi (termasuk varian www / non-www)
        $bareCustom = str_starts_with($cleanDomain, 'www.') ? substr($cleanDomain, 4) : $cleanDomain;
        $customExists = Project::where('custom_domain_verified', true)
            ->where(function ($q) use ($cleanDomain, $bareCustom) {
                $q->where('custom_domain', $cleanDomain)
                    ->orWhere('custom_domain', $bareCustom)
                    ->orWhere('custom_domain', 'www.' . $bareCustom);
            })
            ->exists();

        if ($customExists) {
            return response('Authorized', 200);
        }

        return response('Unauthorized Domain', 403);
    }
}

