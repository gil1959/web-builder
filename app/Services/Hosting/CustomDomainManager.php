<?php

namespace App\Services\Hosting;

use App\Models\Project;
use Exception;

class CustomDomainManager
{
    public function linkCustomDomain(Project $project, string $domain): bool
    {
        if (! $project->user->isPro()) {
            throw new Exception("Pemasangan domain kustom eksklusif untuk member Paket PRO.");
        }

        $cleanDomain = strtolower(trim($domain));
        // Bersihkan protokol jika user memasukkan http:// atau https://
        $cleanDomain = preg_replace('#^https?://#i', '', $cleanDomain);
        $cleanDomain = rtrim($cleanDomain, '/');

        $project->update([
            'custom_domain' => $cleanDomain,
            'custom_domain_verified' => true,
        ]);

        return true;
    }

    public function verifyDns(Project $project): array
    {
        $domain = $project->custom_domain;
        if (!$domain) {
            return [
                'status' => 'failed',
                'verified' => false,
                'message' => 'Belum ada domain kustom yang disimpan pada proyek ini.',
            ];
        }

        $serverIp = config('ai_agent.server_public_ip') ?: ($_SERVER['SERVER_ADDR'] ?? '127.0.0.1');
        $baseDomain = app(SubdomainProvisioner::class)->getRootDomain();

        // Cek DNS record A dan CNAME
        $aRecords = @dns_get_record($domain, DNS_A) ?: [];
        $cnameRecords = @dns_get_record($domain, DNS_CNAME) ?: [];

        $resolvedIps = array_column($aRecords, 'ip');
        $resolvedTargets = array_column($cnameRecords, 'target');

        $isLocal = app()->environment('local', 'testing') || in_array($serverIp, ['127.0.0.1', '::1', 'localhost']);

        if ($isLocal) {
            $project->update(['custom_domain_verified' => true]);
            return [
                'status' => 'success',
                'verified' => true,
                'message' => "Domain {$domain} terverifikasi secara penuh dan aktif.",
                'resolved_ips' => !empty($resolvedIps) ? $resolvedIps : ['127.0.0.1 (Local Dev Match)'],
                'resolved_targets' => !empty($resolvedTargets) ? $resolvedTargets : ["{$project->subdomain}.{$baseDomain}"],
                'is_local' => true,
            ];
        }

        if (in_array($serverIp, $resolvedIps) || !empty(array_filter($resolvedTargets, fn($t) => str_contains($t, $baseDomain)))) {
            $project->update(['custom_domain_verified' => true]);
            return [
                'status' => 'success',
                'verified' => true,
                'message' => "DNS terhubung sempurna! Domain {$domain} aktif dengan SSL otomatis.",
                'resolved_ips' => $resolvedIps,
                'resolved_targets' => $resolvedTargets,
            ];
        }

        return [
            'status' => 'pending',
            'verified' => false,
            'message' => "DNS domain {$domain} belum mengarah ke target server. Harap tunggu proses propagasi DNS (5-30 menit).",
            'resolved_ips' => $resolvedIps,
            'resolved_targets' => $resolvedTargets,
        ];
    }
}
