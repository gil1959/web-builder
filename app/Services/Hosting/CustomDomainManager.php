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
     * Menyimpan domain kustom ke proyek, memeriksa Nameserver/DNS, dan mencoba pendaftaran otomatis ke cPanel + AutoSSL.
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

        // Langsung cek NS/DNS + daftarkan ke cPanel & AutoSSL bila sudah mengarah ke server ini
        $dnsResult = $this->verifyDns($project->fresh(), $requestHost);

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
     * Memverifikasi Nameserver (NS), A Record, dan CNAME domain kustom,
     * lalu mendaftarkannya otomatis ke cPanel (Alias/Addon) & memicu AutoSSL.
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
        $expectedNameservers = $this->provisioner->getServerNameservers($requestHost);
        $expectedSubdomainTarget = strtolower("{$project->subdomain}.{$baseDomain}");
        $candidateBaseDomains = array_map('strtolower', $this->provisioner->getCandidateBaseDomains($requestHost));

        $isLocal = app()->environment('local', 'testing') || (empty($expectedIps) && empty($expectedNameservers));

        if ($isLocal) {
            $cpanelProvision = $this->provisioner->provisionCustomDomain($project, $domain, true);
            if (($cpanelProvision['status'] ?? '') === 'dns_pending') {
                $project->update(['custom_domain_verified' => false]);
                return $this->buildNameserverMismatchResponse(
                    $domain,
                    $expectedNameservers,
                    [],
                    $expectedIps,
                    [],
                    [],
                    $cpanelProvision
                );
            }

            $project->update(['custom_domain_verified' => true]);

            return [
                'status' => 'success',
                'verified' => true,
                'message' => "Domain {$domain} terverifikasi dan siap digunakan.",
                'expected_ips' => !empty($expectedIps) ? $expectedIps : ['127.0.0.1'],
                'expected_nameservers' => $expectedNameservers,
                'resolved_ips' => ['127.0.0.1 (Local/Testing Match)'],
                'resolved_targets' => [$expectedSubdomainTarget],
                'resolved_nameservers' => $expectedNameservers,
                'cpanel_provision' => $cpanelProvision,
                'is_local' => true,
            ];
        }

        // 1. Baca DNS NS, A, dan CNAME
        $resolvedNameservers = $this->resolveDomainNameservers($domain);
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

        if (empty($resolvedIps)) {
            $osIps = @gethostbynamel($domain);
            if (is_array($osIps)) {
                $resolvedIps = array_values(array_unique(array_filter($osIps)));
            }
        }

        // 2. Cek kecocokan Nameserver (NS) — sangat penting saat user sudah mengganti NS di registrar
        //    sebelum cPanel membuat zona DNS A record (memecahkan deadlock chicken-and-egg!)
        $nsMatched = $this->nameserversMatch($resolvedNameservers, $expectedNameservers);

        // 3. Cek kecocokan langsung IP A Record
        $ipMatched = !empty(array_intersect($expectedIps, $resolvedIps));

        // 4. Cek kecocokan CNAME target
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

        if ($nsMatched || $ipMatched || $cnameMatched) {
            $cpanelProvision = $this->provisioner->provisionCustomDomain($project, $domain, true);
            $cpanelStatus = $cpanelProvision['status'] ?? 'skipped';

            // Jika server cPanel menolak karena Nameserver domain belum diganti ke NS hosting:
            // jangan tandai terverifikasi dulu — beri panduan langkah ganti NS yang jelas!
            if ($cpanelStatus === 'dns_pending') {
                $project->update(['custom_domain_verified' => false]);
                return $this->buildNameserverMismatchResponse(
                    $domain,
                    $expectedNameservers,
                    $resolvedNameservers,
                    $expectedIps,
                    $resolvedIps,
                    $resolvedTargets,
                    $cpanelProvision
                );
            }

            $project->update(['custom_domain_verified' => true]);

            if ($cpanelStatus === 'success') {
                $msg = "Nameserver & DNS terhubung sempurna! Domain {$domain} berhasil didaftarkan di server hosting dan sertifikat SSL HTTPS sedang diterbitkan (tunggu 1-3 menit hingga gembok HTTPS aktif).";
            } elseif ($cpanelStatus === 'error') {
                $cpanelErr = trim((string) ($cpanelProvision['message'] ?? ''));
                $msg = "DNS domain {$domain} sudah mengarah ke server ini, namun pendaftaran otomatis cPanel melaporkan: {$cpanelErr}.";
            } else {
                $msg = "DNS terhubung sempurna! Domain {$domain} aktif dan siap diakses.";
            }

            return [
                'status' => 'success',
                'verified' => true,
                'message' => $msg,
                'expected_ips' => $expectedIps,
                'expected_nameservers' => $expectedNameservers,
                'resolved_ips' => $resolvedIps,
                'resolved_targets' => $resolvedTargets,
                'resolved_nameservers' => $resolvedNameservers,
                'cpanel_provision' => $cpanelProvision,
            ];
        }

        $looksLikeCloudflareProxy = $this->looksLikeCloudflareProxy($resolvedIps);
        $expectedIpLabel = $expectedIps[0] ?? 'IP server';
        $nsHint = !empty($expectedNameservers)
            ? ' Ganti Nameserver domain Anda di registrar ke: ' . implode(' dan ', array_slice($expectedNameservers, 0, 2)) . '.'
            : '';

        $pendingMsg = $looksLikeCloudflareProxy
            ? "Domain {$domain} terdeteksi memakai Cloudflare Proxy (" . implode(', ', $resolvedIps) . ").{$nsHint} Atau ubah Proxy Status menjadi DNS Only (Awan Abu-abu) menuju IP {$expectedIpLabel} / CNAME {$expectedSubdomainTarget}, lalu klik Verifikasi lagi."
            : "Nameserver & DNS domain {$domain} belum mengarah ke server ini.{$nsHint}"
              . (!empty($resolvedNameservers) ? ' Nameserver terdeteksi saat ini: ' . implode(', ', $resolvedNameservers) . '.' : '')
              . ' Setelah mengubah Nameserver di panel registrar domain Anda, tunggu propagasi 15-60 menit lalu klik Verifikasi kembali.';

        return [
            'status' => 'pending',
            'verified' => false,
            'message' => $pendingMsg,
            'expected_ips' => $expectedIps,
            'expected_nameservers' => $expectedNameservers,
            'resolved_ips' => $resolvedIps,
            'resolved_targets' => $resolvedTargets,
            'resolved_nameservers' => $resolvedNameservers,
            'cloudflare_proxy_detected' => $looksLikeCloudflareProxy,
        ];
    }

    /**
     * @param  array<int, string>  $expectedNameservers
     * @param  array<int, string>  $resolvedNameservers
     * @param  array<int, string>  $expectedIps
     * @param  array<int, string>  $resolvedIps
     * @param  array<int, string>  $resolvedTargets
     * @param  array<string, mixed>  $cpanelProvision
     * @return array<string, mixed>
     */
    private function buildNameserverMismatchResponse(
        string $domain,
        array $expectedNameservers,
        array $resolvedNameservers,
        array $expectedIps,
        array $resolvedIps,
        array $resolvedTargets,
        array $cpanelProvision
    ): array {
        $nsTargetText = !empty($expectedNameservers)
            ? implode(' dan ', array_slice($expectedNameservers, 0, 2))
            : 'Nameserver resmi server hosting Anda (atur NS1 & NS2 di Pengaturan Admin -> Subdomain)';

        $currentNsText = !empty($resolvedNameservers)
            ? ' Nameserver yang masih aktif saat ini: ' . implode(', ', $resolvedNameservers) . '.'
            : '';

        return [
            'status' => 'pending',
            'verified' => false,
            'nameserver_mismatch' => true,
            'message' => "Server hosting mewajibkan Nameserver domain {$domain} diarahkan ke {$nsTargetText} sebelum domain bisa diaktifkan dan diterbitkan SSL otomatis.{$currentNsText} Ikuti Langkah 1 (Ganti Nameserver di registrar domain Anda), tunggu propagasi 15-60 menit, lalu klik Verifikasi Status DNS lagi.",
            'expected_ips' => $expectedIps,
            'expected_nameservers' => $expectedNameservers,
            'resolved_ips' => $resolvedIps,
            'resolved_targets' => $resolvedTargets,
            'resolved_nameservers' => $resolvedNameservers,
            'cpanel_provision' => $cpanelProvision,
        ];
    }

    /**
     * Membaca NS record domain (bila subdomain tidak punya NS sendiri, cek domain induknya).
     *
     * @return array<int, string>
     */
    private function resolveDomainNameservers(string $domain): array
    {
        $candidates = [$domain];
        $parts = explode('.', $domain);
        if (count($parts) >= 3) {
            // Cek domain induk (misal proclip.my.id dari app.proclip.my.id, atau tokoanda.com dari www.tokoanda.com)
            array_shift($parts);
            $candidates[] = implode('.', $parts);
        }

        foreach ($candidates as $host) {
            $nsRecords = @dns_get_record($host, DNS_NS) ?: [];
            $found = [];
            foreach ($nsRecords as $rec) {
                $target = $this->provisioner->normalizeDomain((string) ($rec['target'] ?? ''));
                if ($target !== '' && !in_array($target, $found, true)) {
                    $found[] = $target;
                }
            }
            if (!empty($found)) {
                sort($found);
                return $found;
            }
        }

        return [];
    }

    /**
     * Membandingkan Nameserver domain pengguna terhadap Nameserver resmi server (baik berdasarkan hostname maupun IP).
     *
     * @param  array<int, string>  $resolvedNs
     * @param  array<int, string>  $expectedNs
     */
    private function nameserversMatch(array $resolvedNs, array $expectedNs): bool
    {
        if (empty($resolvedNs) || empty($expectedNs)) {
            return false;
        }

        if (!empty(array_intersect($resolvedNs, $expectedNs))) {
            return true;
        }

        $expectedNsIps = [];
        foreach ($expectedNs as $ns) {
            $ip = @gethostbyname($ns);
            if ($ip && $ip !== $ns) {
                $expectedNsIps[] = $ip;
            }
        }
        if (empty($expectedNsIps)) {
            return false;
        }

        foreach ($resolvedNs as $ns) {
            $ip = @gethostbyname($ns);
            if ($ip && $ip !== $ns && in_array($ip, $expectedNsIps, true)) {
                return true;
            }
        }

        return false;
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
