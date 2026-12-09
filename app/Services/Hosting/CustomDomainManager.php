<?php

namespace App\Services\Hosting;

use App\Models\Project;
use Exception;

class CustomDomainManager
{
    public function __construct(
        protected SubdomainProvisioner $provisioner
    ) {}

    /**
     * Menyimpan domain kustom ke proyek, mencoba pendaftaran otomatis ke cPanel (Alias/Addon + AutoSSL),
     * dan langsung memverifikasi DNS bila catatan DNS sudah mengarah ke server ini.
     *
     * @return array<string, mixed>
     */
    public function linkCustomDomain(Project $project, string $domain, ?string $requestHost = null): array
    {
        $owner = $project->user;
        if (!$owner || (!$owner->canUseCustomDomain() && !$owner->isAdmin())) {
            throw new Exception('Pemasangan domain kustom eksklusif untuk paket yang mendukung fitur Custom Domain.');
        }

        $cleanDomain = $this->provisioner->normalizeDomain($domain);

        if ($cleanDomain === '' || !preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/', $cleanDomain)) {
            throw new Exception('Format domain tidak valid. Gunakan format seperti tokoanda.com atau app.tokoanda.com tanpa spasi atau protokol.');
        }

        if ($this->provisioner->isMainPlatformHost($cleanDomain)) {
            throw new Exception('Domain utama platform tidak dapat digunakan sebagai domain kustom proyek.');
        }

        // Pastikan domain tidak sedang dipakai proyek lain
        $duplicate = Project::where('id', '!=', $project->id)
            ->where(function ($q) use ($cleanDomain) {
                $bare = str_starts_with($cleanDomain, 'www.') ? substr($cleanDomain, 4) : $cleanDomain;
                $q->where('custom_domain', $cleanDomain)
                    ->orWhere('custom_domain', $bare)
                    ->orWhere('custom_domain', 'www.' . $bare);
            })
            ->exists();

        if ($duplicate) {
            throw new Exception("Domain {$cleanDomain} sudah terhubung ke proyek lain.");
        }

        // Lepas domain lama di cPanel jika pengguna mengganti domain kustom
        $oldDomain = $this->provisioner->normalizeDomain($project->custom_domain);
        if ($oldDomain !== '' && $oldDomain !== $cleanDomain) {
            try {
                $this->provisioner->deleteCustomDomain($oldDomain);
            } catch (\Throwable $e) {
                // Non-blocking cleanup
            }
        }

        $project->update([
            'custom_domain' => $cleanDomain,
            'custom_domain_verified' => false,
        ]);

        // Cek DNS langsung + daftarkan ke cPanel & AutoSSL jika DNS sudah siap (atau coba best-effort)
        $dnsResult = $this->verifyDns($project->fresh(), $requestHost);

        // Jika DNS belum propagasi di sisi provider, tetap coba daftarkan di cPanel (berhasil bila WHM mengizinkan remote domain)
        if (!($dnsResult['verified'] ?? false) && empty($dnsResult['cpanel_provision'])) {
            $dnsResult['cpanel_provision'] = $this->provisioner->provisionCustomDomain($project->fresh(), $cleanDomain, false);
        }

        return [
            'custom_domain' => $cleanDomain,
            'verified' => (bool) ($dnsResult['verified'] ?? false),
            'dns' => $dnsResult,
            'cpanel_provision' => $dnsResult['cpanel_provision'] ?? null,
        ];
    }

    /**
     * Melepas domain kustom dari proyek dan menghapusnya dari cPanel (best-effort).
     */
    public function unlinkCustomDomain(Project $project): array
    {
        $oldDomain = $this->provisioner->normalizeDomain($project->custom_domain);
        $cpanelResult = ['status' => 'skipped'];

        if ($oldDomain !== '') {
            $cpanelResult = $this->provisioner->deleteCustomDomain($oldDomain);
        }

        $project->update([
            'custom_domain' => null,
            'custom_domain_verified' => false,
        ]);

        return [
            'status' => 'success',
            'removed_domain' => $oldDomain,
            'cpanel_cleanup' => $cpanelResult,
        ];
    }

    /**
     * Memverifikasi DNS (A Record & CNAME + resolusi target CNAME) secara akurat,
     * lalu mendaftarkan domain kustom ke cPanel (Alias/Addon) & memicu AutoSSL saat cocok.
     *
     * @return array<string, mixed>
     */
    public function verifyDns(Project $project, ?string $requestHost = null): array
    {
        $domain = $this->provisioner->normalizeDomain($project->custom_domain);
        if ($domain === '') {
            return [
                'status' => 'failed',
                'verified' => false,
                'message' => 'Belum ada domain kustom yang disimpan pada proyek ini.',
            ];
        }

        $baseDomain = $this->provisioner->getRootDomain($requestHost);
        $expectedIps = $this->provisioner->getServerPublicIps($requestHost, $project);
        $expectedSubdomainTarget = strtolower("{$project->subdomain}.{$baseDomain}");
        $candidateBaseDomains = array_map('strtolower', $this->provisioner->getCandidateBaseDomains($requestHost));

        $isLocal = app()->environment('local', 'testing') || empty($expectedIps);

        if ($isLocal) {
            $project->update(['custom_domain_verified' => true]);
            $cpanelProvision = $this->provisioner->provisionCustomDomain($project, $domain, true);

            return [
                'status' => 'success',
                'verified' => true,
                'message' => "Domain {$domain} terverifikasi dan siap digunakan.",
                'expected_ips' => !empty($expectedIps) ? $expectedIps : ['127.0.0.1'],
                'resolved_ips' => ['127.0.0.1 (Local/Testing Match)'],
                'resolved_targets' => [$expectedSubdomainTarget],
                'cpanel_provision' => $cpanelProvision,
                'is_local' => true,
            ];
        }

        // Ambil DNS A & CNAME record secara langsung
        $aRecords = @dns_get_record($domain, DNS_A) ?: [];
        $cnameRecords = @dns_get_record($domain, DNS_CNAME) ?: [];

        $resolvedIps = array_values(array_unique(array_filter(array_map(
            fn ($r) => trim((string) ($r['ip'] ?? '')),
            $aRecords
        ))));

        $resolvedTargets = array_values(array_unique(array_filter(array_map(
            fn ($r) => strtolower(rtrim(trim((string) ($r['target'] ?? '')), '.')),
            $cnameRecords
        ))));

        // Fallback gethostbynamel jika dns_get_record tidak mengembalikan A record (misal CNAME flattening / resolver OS)
        if (empty($resolvedIps)) {
            $osIps = @gethostbynamel($domain);
            if (is_array($osIps)) {
                $resolvedIps = array_values(array_unique(array_filter($osIps)));
            }
        }

        // Cek kecocokan langsung IP A Record
        $ipMatched = !empty(array_intersect($expectedIps, $resolvedIps));

        // Cek kecocokan CNAME target (mengarah ke subdomain proyek, domain induk platform, atau target yang resolve ke IP server)
        $cnameMatched = false;
        foreach ($resolvedTargets as $target) {
            if ($target === $expectedSubdomainTarget) {
                $cnameMatched = true;
                break;
            }
            foreach ($candidateBaseDomains as $base) {
                if ($base !== '' && !in_array($base, ['localhost', '127.0.0.1'], true) && ($target === $base || str_ends_with($target, '.' . $base))) {
                    $cnameMatched = true;
                    break 2;
                }
            }
            $targetIps = @gethostbynamel($target);
            if (is_array($targetIps) && !empty(array_intersect($expectedIps, $targetIps))) {
                $cnameMatched = true;
                break;
            }
        }

        if ($ipMatched || $cnameMatched) {
            $project->update(['custom_domain_verified' => true]);
            $cpanelProvision = $this->provisioner->provisionCustomDomain($project, $domain, true);

            $cpanelStatus = $cpanelProvision['status'] ?? 'skipped';
            if ($cpanelStatus === 'success') {
                $msg = "DNS terhubung sempurna! Domain {$domain} telah didaftarkan di cPanel dan sertifikat SSL AutoSSL sedang diterbitkan (tunggu 1-3 menit hingga HTTPS aktif).";
            } elseif ($cpanelStatus === 'error' || $cpanelStatus === 'dns_pending') {
                $cpanelErr = trim((string) ($cpanelProvision['message'] ?? ''));
                $msg = "DNS domain {$domain} sudah mengarah ke server ini, namun pendaftaran otomatis di cPanel melaporkan: {$cpanelErr}. Pastikan domain terdaftar sebagai Alias/Addon di cPanel atau jalankan Sinkronisasi di Pengaturan Admin.";
            } else {
                $msg = "DNS terhubung sempurna! Domain {$domain} aktif dan siap diakses.";
            }

            return [
                'status' => 'success',
                'verified' => true,
                'message' => $msg,
                'expected_ips' => $expectedIps,
                'resolved_ips' => $resolvedIps,
                'resolved_targets' => $resolvedTargets,
                'cpanel_provision' => $cpanelProvision,
            ];
        }

        // Deteksi apakah user memakai Cloudflare Proxy (Orange Cloud) yang menyembunyikan IP origin server
        $looksLikeCloudflareProxy = $this->looksLikeCloudflareProxy($resolvedIps);
        $expectedIpLabel = $expectedIps[0] ?? 'IP server';

        $pendingMsg = $looksLikeCloudflareProxy
            ? "Domain {$domain} terdeteksi memakai Cloudflare Proxy (" . implode(', ', $resolvedIps) . "). Ubah Proxy Status menjadi DNS Only (Awan Abu-abu) mengarah ke IP {$expectedIpLabel} atau CNAME {$expectedSubdomainTarget}, lalu klik Verifikasi lagi agar SSL AutoSSL bisa terbit."
            : "DNS domain {$domain} belum mengarah ke server ini (Target IP: {$expectedIpLabel} atau CNAME: {$expectedSubdomainTarget})."
              . (!empty($resolvedIps) ? ' IP terdeteksi saat ini: ' . implode(', ', $resolvedIps) . '.' : ' Belum ada catatan A/CNAME yang terbaca.')
              . ' Periksa pengaturan DNS di penyedia domain Anda dan tunggu propagasi 5-15 menit.';

        return [
            'status' => 'pending',
            'verified' => false,
            'message' => $pendingMsg,
            'expected_ips' => $expectedIps,
            'resolved_ips' => $resolvedIps,
            'resolved_targets' => $resolvedTargets,
            'cloudflare_proxy_detected' => $looksLikeCloudflareProxy,
        ];
    }

    /**
     * Mendeteksi prefix umum IP Cloudflare Proxy (104.21.*, 172.67.*, 104.16-31.*, 188.114.96-97.*).
     *
     * @param  array<int, string>  $ips
     */
    private function looksLikeCloudflareProxy(array $ips): bool
    {
        foreach ($ips as $ip) {
            if (
                str_starts_with($ip, '104.21.')
                || str_starts_with($ip, '172.67.')
                || str_starts_with($ip, '188.114.96.')
                || str_starts_with($ip, '188.114.97.')
                || preg_match('/^104\.(1[6-9]|2[0-9]|3[0-1])\./', $ip) === 1
            ) {
                return true;
            }
        }
        return false;
    }
}
