<?php

namespace App\Services\Hosting;

use App\Models\Project;
use App\Services\SiteSettingService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SubdomainProvisioner
{
    public const RESERVED_SUBDOMAINS = [
        'www', 'app', 'admin', 'api', 'mail', 'cpanel', 'webmail', 'ftp', 'ns1', 'ns2', 'whm', 'autoconfig', 'autodiscover',
    ];

    public function __construct(
        protected SiteSettingService $settings
    ) {}

    public function normalizeDomain(?string $domain): string
    {
        $clean = strtolower(trim((string) $domain));
        $clean = preg_replace('#^https?://#i', '', $clean) ?? $clean;
        $clean = explode('/', $clean)[0];
        $clean = explode(':', $clean)[0];

        return ltrim(rtrim($clean, '. '), '. ');
    }

    private function isPlaceholderDomain(string $domain): bool
    {
        return in_array($this->normalizeDomain($domain), ['', 'vibecoder.my.id', 'vibecoder.id', 'domainanda.com'], true);
    }

    public function getConfig(?string $requestHost = null): array
    {
        $saved = $this->settings->getGroup('hosting_subdomain', []);

        $rootDomain = $this->normalizeDomain($saved['root_domain'] ?? '');
        if ($rootDomain === '') {
            $envBase = $this->normalizeDomain((string) config('ai_agent.base_domain', ''));
            if (!$this->isPlaceholderDomain($envBase)) {
                $rootDomain = $envBase;
            }
        }
        if ($rootDomain === '') {
            $normReq = $this->normalizeDomain($requestHost);
            $appHost = $this->normalizeDomain((string) parse_url((string) config('app.url'), PHP_URL_HOST));

            if ($normReq !== '' && !in_array($normReq, ['localhost', '127.0.0.1', '::1'], true)) {
                $rootDomain = $normReq;
            } elseif ($appHost !== '' && !in_array($appHost, ['localhost', '127.0.0.1', '::1'], true)) {
                $rootDomain = $appHost;
            } elseif ($normReq !== '') {
                $rootDomain = $normReq;
            } else {
                $rootDomain = $appHost ?: 'localhost';
            }
        }

        $isRealProductionDomain = $rootDomain !== ''
            && !in_array($rootDomain, ['localhost', '127.0.0.1', '::1'], true)
            && !filter_var($rootDomain, FILTER_VALIDATE_IP);

        $envWildcard = config('ai_agent.wildcard_subdomain_enabled');
        if ($envWildcard !== null && $envWildcard !== '') {
            $defaultMode = filter_var($envWildcard, FILTER_VALIDATE_BOOLEAN) ? 'subdomain_wildcard' : 'path_live';
        } else {
            $defaultMode = $isRealProductionDomain ? 'subdomain_wildcard' : 'path_live';
        }

        $mode = trim((string) ($saved['mode'] ?? ''));
        if (!in_array($mode, ['path_live', 'subdomain_wildcard', 'subdomain_cpanel'], true)) {
            $mode = $defaultMode;
        }

        $rawToken = (string) ($saved['cpanel_api_token'] ?? '');
        $decryptedToken = '';
        if ($rawToken !== '') {
            try {
                $decryptedToken = Crypt::decryptString($rawToken);
            } catch (\Throwable $e) {
                $decryptedToken = $rawToken;
            }
        }

        $cpanelHost = $this->normalizeDomain($saved['cpanel_host'] ?? '');
        if ($cpanelHost === '' && $rootDomain !== '' && !in_array($rootDomain, ['localhost', '127.0.0.1'], true)) {
            $cpanelHost = str_starts_with($rootDomain, 'app.') ? substr($rootDomain, 4) : $rootDomain;
        }

        $docRoot = trim((string) ($saved['cpanel_document_root'] ?? 'public_html'));
        if ($docRoot === '') {
            $docRoot = 'public_html';
        }

        return [
            'mode' => $mode,
            'root_domain' => $rootDomain,
            'cpanel_host' => $cpanelHost,
            'cpanel_port' => (int) ($saved['cpanel_port'] ?? 2083) ?: 2083,
            'cpanel_username' => trim((string) ($saved['cpanel_username'] ?? '')),
            'cpanel_api_token' => trim($decryptedToken),
            'cpanel_document_root' => $docRoot,
            'nameserver_1' => $this->normalizeDomain($saved['nameserver_1'] ?? ''),
            'nameserver_2' => $this->normalizeDomain($saved['nameserver_2'] ?? ''),
        ];
    }

    public function getPublicConfig(?string $requestHost = null): array
    {
        $cfg = $this->getConfig($requestHost);
        $hasToken = $cfg['cpanel_api_token'] !== '';

        return [
            'mode' => $cfg['mode'],
            'root_domain' => $cfg['root_domain'],
            'cpanel_host' => $cfg['cpanel_host'],
            'cpanel_port' => $cfg['cpanel_port'],
            'cpanel_username' => $cfg['cpanel_username'],
            'cpanel_api_token' => $hasToken ? '••••••••' : '',
            'has_cpanel_token' => $hasToken,
            'cpanel_document_root' => $cfg['cpanel_document_root'],
            'nameserver_1' => $cfg['nameserver_1'],
            'nameserver_2' => $cfg['nameserver_2'],
        ];
    }

    public function saveConfig(array $input): array
    {
        $existing = $this->settings->getGroup('hosting_subdomain', []);

        $mode = in_array($input['mode'] ?? '', ['path_live', 'subdomain_wildcard', 'subdomain_cpanel'], true)
            ? $input['mode']
            : 'path_live';

        $rootDomain = $this->normalizeDomain($input['root_domain'] ?? '');
        $cpanelHost = $this->normalizeDomain($input['cpanel_host'] ?? '');
        $cpanelPort = max(1, (int) ($input['cpanel_port'] ?? 2083));
        $cpanelUser = trim((string) ($input['cpanel_username'] ?? ''));
        $docRoot = trim((string) ($input['cpanel_document_root'] ?? 'public_html')) ?: 'public_html';
        $ns1 = $this->normalizeDomain($input['nameserver_1'] ?? ($existing['nameserver_1'] ?? ''));
        $ns2 = $this->normalizeDomain($input['nameserver_2'] ?? ($existing['nameserver_2'] ?? ''));

        $storedToken = (string) ($existing['cpanel_api_token'] ?? '');
        $incomingToken = trim((string) ($input['cpanel_api_token'] ?? ''));
        if ($incomingToken !== '' && $incomingToken !== '••••••••') {
            $storedToken = Crypt::encryptString($incomingToken);
        }

        $this->settings->setGroup('hosting_subdomain', [
            'mode' => $mode,
            'root_domain' => $rootDomain,
            'cpanel_host' => $cpanelHost,
            'cpanel_port' => (string) $cpanelPort,
            'cpanel_username' => $cpanelUser,
            'cpanel_api_token' => $storedToken,
            'cpanel_document_root' => $docRoot,
            'nameserver_1' => $ns1,
            'nameserver_2' => $ns2,
        ]);

        Cache::forget('cpanel_detected_nameservers');

        return $this->getPublicConfig();
    }

    public function isRealSubdomainEnabled(?string $requestHost = null): bool
    {
        return in_array($this->getConfig($requestHost)['mode'], ['subdomain_cpanel', 'subdomain_wildcard'], true);
    }

    public function getRootDomain(?string $requestHost = null): string
    {
        return $this->getConfig($requestHost)['root_domain'];
    }

    /**
     * Daftar seluruh domain induk kandidat untuk mencocokkan request subdomain masuk.
     *
     * @return array<int, string>
     */
    public function getCandidateBaseDomains(?string $requestHost = null): array
    {
        $candidates = [];

        $cfgRoot = $this->getRootDomain($requestHost);
        if ($cfgRoot !== '') {
            $candidates[] = $cfgRoot;
            if (str_starts_with($cfgRoot, 'app.')) {
                $candidates[] = substr($cfgRoot, 4);
            }
        }

        $envBase = $this->normalizeDomain((string) config('ai_agent.base_domain', ''));
        if (!$this->isPlaceholderDomain($envBase)) {
            $candidates[] = $envBase;
            if (str_starts_with($envBase, 'app.')) {
                $candidates[] = substr($envBase, 4);
            }
        }

        $appHost = $this->normalizeDomain((string) parse_url((string) config('app.url'), PHP_URL_HOST));
        if ($appHost !== '') {
            $candidates[] = $appHost;
            if (str_starts_with($appHost, 'app.')) {
                $candidates[] = substr($appHost, 4);
            }
        }

        $candidates[] = 'localhost';
        $candidates[] = '127.0.0.1';

        return array_values(array_unique(array_filter($candidates)));
    }

    public function isMainPlatformHost(string $host): bool
    {
        $clean = $this->normalizeDomain($host);
        if ($clean === '' || in_array($clean, ['localhost', '127.0.0.1', '::1'], true)) {
            return true;
        }

        $appHost = $this->normalizeDomain((string) parse_url((string) config('app.url'), PHP_URL_HOST));
        $savedRoot = $this->normalizeDomain($this->settings->get('hosting_subdomain', 'root_domain', ''));
        $envBase = $this->normalizeDomain((string) config('ai_agent.base_domain', ''));
        if ($this->isPlaceholderDomain($envBase)) {
            $envBase = '';
        }

        $parentAppHost = ($appHost !== '' && str_starts_with($appHost, 'app.')) ? substr($appHost, 4) : '';

        $exactMainHosts = array_filter([
            $appHost !== '' && !in_array($appHost, ['localhost', '127.0.0.1'], true) ? $appHost : null,
            $appHost !== '' && !in_array($appHost, ['localhost', '127.0.0.1'], true) ? "www.{$appHost}" : null,
            $parentAppHost ?: null,
            $parentAppHost ? "www.{$parentAppHost}" : null,
            $savedRoot ?: null,
            $savedRoot ? "www.{$savedRoot}" : null,
            $envBase ?: null,
            $envBase ? "www.{$envBase}" : null,
        ]);

        if (in_array($clean, $exactMainHosts, true)) {
            return true;
        }

        // Subdomain tercadang (www, app, admin, api, mail, cpanel, dll.) HANYA berlaku pada domain induk platform,
        // BUKAN pada custom domain eksternal pengguna (mis. app.tokoanda.com atau www.tokoanda.com).
        foreach ($this->getCandidateBaseDomains($clean) as $baseDomain) {
            if (
                $baseDomain !== ''
                && !in_array($baseDomain, ['localhost', '127.0.0.1'], true)
                && str_ends_with($clean, '.' . $baseDomain)
            ) {
                $sub = substr($clean, 0, -strlen('.' . $baseDomain));
                if ($sub !== '' && !str_contains($sub, '.') && in_array($sub, self::RESERVED_SUBDOMAINS, true)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Mendeteksi seluruh IP publik IPv4 yang valid milik server ini (untuk panduan DNS A Record & verifikasi DNS).
     *
     * @return array<int, string>
     */
    public function getServerPublicIps(?string $requestHost = null, ?Project $project = null): array
    {
        $cfg = $this->getConfig($requestHost);
        $ips = [];

        $addIfPublicIp = static function (?string $candidate) use (&$ips): void {
            $ip = trim((string) $candidate);
            if (
                $ip !== ''
                && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)
                && !in_array($ip, $ips, true)
            ) {
                $ips[] = $ip;
            }
        };

        // 1. Konfigurasi eksplisit SERVER_PUBLIC_IP di .env
        $addIfPublicIp((string) config('ai_agent.server_public_ip', ''));

        // 2. IP asli server web (pada cPanel Apache/LiteSpeed, SERVER_ADDR adalah IP shared hosting asli)
        $addIfPublicIp((string) ($_SERVER['SERVER_ADDR'] ?? ''));

        // 3. Host cPanel bila diisi IP publik atau hostname non-loopback
        $cpanelHost = $cfg['cpanel_host'] ?? '';
        if ($cpanelHost !== '' && !in_array($cpanelHost, ['localhost', '127.0.0.1'], true)) {
            if (filter_var($cpanelHost, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                $addIfPublicIp($cpanelHost);
            } else {
                $resolved = @gethostbyname($cpanelHost);
                if ($resolved && $resolved !== $cpanelHost) {
                    $addIfPublicIp($resolved);
                }
            }
        }

        // 4. Subdomain proyek aktif (umumnya DNS Only -> langsung ke IP origin server cPanel)
        $rootDomain = $cfg['root_domain'] ?? '';
        if ($project && !empty($project->subdomain) && $rootDomain !== '' && !in_array($rootDomain, ['localhost', '127.0.0.1'], true)) {
            $subHost = "{$project->subdomain}.{$rootDomain}";
            $resolvedSub = @gethostbyname($subHost);
            if ($resolvedSub && $resolvedSub !== $subHost) {
                $addIfPublicIp($resolvedSub);
            }
        }

        // 5. Domain induk platform (misal app.sividev.com)
        if ($rootDomain !== '' && !in_array($rootDomain, ['localhost', '127.0.0.1'], true)) {
            $resolvedRoot = @gethostbyname($rootDomain);
            if ($resolvedRoot && $resolvedRoot !== $rootDomain) {
                $addIfPublicIp($resolvedRoot);
            }
        }

        return $ips;
    }

    /**
     * Mengembalikan 1 IP publik utama server untuk ditampilkan di panduan DNS A Record pada UI.
     */
    public function getServerPublicIp(?string $requestHost = null, ?Project $project = null): string
    {
        $ips = $this->getServerPublicIps($requestHost, $project);
        return $ips[0] ?? '';
    }

    /**
     * Mengembalikan daftar Nameserver (NS1, NS2) resmi milik server cPanel/hosting.
     * Prioritas: (1) Konfigurasi Admin, (2) Deteksi otomatis dari Zona DNS lokal cPanel UAPI, (3) Lookup DNS NS domain induk.
     *
     * @return array<int, string>
     */
    public function getServerNameservers(?string $requestHost = null): array
    {
        $cfg = $this->getConfig($requestHost);
        $configured = array_values(array_unique(array_filter([
            $cfg['nameserver_1'] ?? '',
            $cfg['nameserver_2'] ?? '',
        ])));
        if (!empty($configured)) {
            return $configured;
        }

        // Deteksi otomatis dari cPanel UAPI DNS/parse_zone (di-cache 1 jam agar cepat)
        if ($cfg['cpanel_host'] !== '' && $cfg['cpanel_username'] !== '' && $cfg['cpanel_api_token'] !== '') {
            $cacheKey = 'cpanel_detected_nameservers';
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && !empty($cached)) {
                return $cached;
            }

            $detected = $this->fetchNameserversFromCpanelZone($cfg);
            if (!empty($detected)) {
                Cache::put($cacheKey, $detected, now()->addHour());
                return $detected;
            }
        }

        // Fallback: lookup DNS NS milik domain induk (lewati NS Cloudflare bila mode cPanel aktif)
        $rootDomain = $cfg['root_domain'] ?? '';
        if ($rootDomain !== '' && !in_array($rootDomain, ['localhost', '127.0.0.1'], true)) {
            $nsRecords = @dns_get_record($rootDomain, DNS_NS) ?: [];
            $found = [];
            foreach ($nsRecords as $rec) {
                $target = $this->normalizeDomain((string) ($rec['target'] ?? ''));
                if ($target !== '' && !str_ends_with($target, '.ns.cloudflare.com') && !in_array($target, $found, true)) {
                    $found[] = $target;
                }
            }
            if (!empty($found)) {
                sort($found);
                return array_slice($found, 0, 4);
            }
        }

        return [];
    }

    /**
     * Membaca record NS resmi server dari cPanel UAPI DNS/parse_zone (selalu menampilkan NS hosting asli
     * meskipun domain induk memakai Cloudflare di sisi luar).
     *
     * @param  array<string, mixed>  $cfg
     * @return array<int, string>
     */
    public function fetchNameserversFromCpanelZone(array $cfg): array
    {
        $zone = $this->normalizeDomain((string) ($cfg['root_domain'] ?? ''));
        if ($zone === '' || in_array($zone, ['localhost', '127.0.0.1'], true)) {
            return [];
        }

        try {
            $endpoint = "https://{$cfg['cpanel_host']}:{$cfg['cpanel_port']}/execute/DNS/parse_zone";
            $response = Http::withoutVerifying()
                ->withHeaders([
                    'Authorization' => "cpanel {$cfg['cpanel_username']}:{$cfg['cpanel_api_token']}",
                ])
                ->withOptions([
                    'force_ip_resolve' => 'v4',
                    'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4],
                ])
                ->timeout(10)
                ->get($endpoint, ['zone' => $zone]);

            if (!$response->successful()) {
                return [];
            }

            $json = $response->json();
            if (!is_array($json) || (int) ($json['status'] ?? 0) !== 1) {
                return [];
            }

            $nsList = [];
            foreach ((array) ($json['data'] ?? []) as $row) {
                if (strtoupper((string) ($row['record_type'] ?? '')) !== 'NS') {
                    continue;
                }
                $rawTargets = [];
                if (!empty($row['data_b64']) && is_array($row['data_b64'])) {
                    foreach ($row['data_b64'] as $b64) {
                        $dec = base64_decode((string) $b64, true);
                        if (is_string($dec) && $dec !== '') {
                            $rawTargets[] = $dec;
                        }
                    }
                } elseif (!empty($row['data']) && is_array($row['data'])) {
                    $rawTargets = $row['data'];
                }

                foreach ($rawTargets as $t) {
                    $cleanNs = $this->normalizeDomain((string) $t);
                    if ($cleanNs !== '' && !in_array($cleanNs, $nsList, true)) {
                        $nsList[] = $cleanNs;
                    }
                }
            }

            sort($nsList);
            return array_slice($nsList, 0, 4);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function getProjectLiveUrl(Project $project, ?string $requestHost = null): string
    {
        if (!empty($project->custom_domain) && $project->custom_domain_verified) {
            return 'https://' . $this->normalizeDomain($project->custom_domain);
        }

        if ($this->isRealSubdomainEnabled($requestHost)) {
            $root = $this->getRootDomain($requestHost);
            $scheme = in_array($root, ['localhost', '127.0.0.1'], true) ? 'http' : 'https';
            return "{$scheme}://{$project->subdomain}.{$root}";
        }

        return url("/live/{$project->subdomain}");
    }

    public function getProjectDisplayDomain(Project $project, ?string $requestHost = null): string
    {
        if (!empty($project->custom_domain) && $project->custom_domain_verified) {
            return $this->normalizeDomain($project->custom_domain);
        }

        if ($this->isRealSubdomainEnabled($requestHost)) {
            return $project->subdomain . '.' . $this->getRootDomain($requestHost);
        }

        $cleanHost = $this->normalizeDomain($requestHost);
        if ($cleanHost !== '') {
            return "{$cleanHost}/live/{$project->subdomain}";
        }

        return "live/{$project->subdomain}";
    }

    /**
     * Menguji koneksi API UAPI cPanel menggunakan API Token.
     */
    public function testCpanelConnection(?array $override = null): array
    {
        $cfg = $this->getConfig();
        if ($override) {
            $cfg['cpanel_host'] = $this->normalizeDomain($override['cpanel_host'] ?? $cfg['cpanel_host']);
            $cfg['cpanel_port'] = max(1, (int) ($override['cpanel_port'] ?? $cfg['cpanel_port']));
            $cfg['cpanel_username'] = trim((string) ($override['cpanel_username'] ?? $cfg['cpanel_username']));
            $tokenOverride = trim((string) ($override['cpanel_api_token'] ?? ''));
            if ($tokenOverride !== '' && $tokenOverride !== '••••••••') {
                $cfg['cpanel_api_token'] = $tokenOverride;
            }
        }

        if ($cfg['cpanel_host'] === '' || $cfg['cpanel_username'] === '' || $cfg['cpanel_api_token'] === '') {
            return [
                'status' => 'error',
                'message' => 'Host cPanel, Username cPanel, dan cPanel API Token wajib diisi.',
            ];
        }

        try {
            $endpoint = "https://{$cfg['cpanel_host']}:{$cfg['cpanel_port']}/execute/DomainInfo/list_domains";
            $response = Http::withoutVerifying()
                ->withHeaders([
                    'Authorization' => "cpanel {$cfg['cpanel_username']}:{$cfg['cpanel_api_token']}",
                ])
                ->withOptions([
                    'force_ip_resolve' => 'v4',
                    'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4],
                ])
                ->timeout(20)
                ->get($endpoint);

            if (!$response->successful()) {
                return [
                    'status' => 'error',
                    'message' => "Gagal terhubung ke cPanel UAPI (HTTP {$response->status()}). Periksa host, port 2083, username, dan API Token.",
                ];
            }

            $json = $response->json();
            if (!is_array($json)) {
                $bodySample = strtolower(substr($response->body(), 0, 500));
                $isCloudflareOrHtml = str_contains($bodySample, '<html') || str_contains($bodySample, 'cloudflare') || str_contains($bodySample, 'verified');
                return [
                    'status' => 'error',
                    'message' => $isCloudflareOrHtml
                        ? 'Server cPanel mengembalikan halaman HTML/verifikasi (kemungkinan terhalang Cloudflare Proxy atau Imunify360). Gunakan hostname asli server hosting (contoh: cs76-14.koneksiaman.net) atau IP asli server cPanel pada kolom Host cPanel.'
                        : 'Respons server cPanel tidak berupa JSON valid. Periksa Host cPanel dan port 2083.',
                ];
            }
            if ((int) ($json['status'] ?? 0) !== 1) {
                $errs = implode('; ', (array) ($json['errors'] ?? ['Autentikasi cPanel ditolak.']));
                return [
                    'status' => 'error',
                    'message' => "cPanel menolak permintaan: {$errs}",
                ];
            }

            $data = $json['data'] ?? [];
            $domains = array_values(array_unique(array_filter(array_merge(
                [(string) ($data['main_domain'] ?? '')],
                (array) ($data['addon_domains'] ?? []),
                (array) ($data['parked_domains'] ?? []),
                (array) ($data['sub_domains'] ?? [])
            ))));

            $detectedNs = $this->fetchNameserversFromCpanelZone($cfg);

            return [
                'status' => 'success',
                'message' => 'Koneksi cPanel UAPI berhasil dan API Token valid.',
                'domains' => $domains,
                'nameservers' => $detectedNs,
            ];
        } catch (\Throwable $e) {
            return [
                'status' => 'error',
                'message' => 'Tidak dapat menjangkau server cPanel: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Membuat subdomain otomatis di cPanel dan memicu AutoSSL agar HTTPS langsung aktif.
     */
    public function provisionSubdomain(Project $project, bool $triggerAutoSsl = true): array
    {
        $cfg = $this->getConfig();
        if ($cfg['mode'] !== 'subdomain_cpanel') {
            return ['status' => 'skipped', 'message' => 'Mode subdomain cPanel tidak aktif.'];
        }

        if ($cfg['cpanel_host'] === '' || $cfg['cpanel_username'] === '' || $cfg['cpanel_api_token'] === '' || $cfg['root_domain'] === '') {
            return ['status' => 'skipped', 'message' => 'Konfigurasi kredensial cPanel belum lengkap.'];
        }

        try {
            $endpoint = "https://{$cfg['cpanel_host']}:{$cfg['cpanel_port']}/execute/SubDomain/addsubdomain";
            $response = Http::withoutVerifying()
                ->withHeaders([
                    'Authorization' => "cpanel {$cfg['cpanel_username']}:{$cfg['cpanel_api_token']}",
                ])
                ->withOptions([
                    'force_ip_resolve' => 'v4',
                    'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4],
                ])
                ->timeout(20)
                ->get($endpoint, [
                    'domain' => $project->subdomain,
                    'rootdomain' => $cfg['root_domain'],
                    'dir' => $cfg['cpanel_document_root'],
                ]);

            $json = $response->json() ?? [];
            $ok = $response->successful() && (int) ($json['status'] ?? 0) === 1;
            $errorsText = implode('; ', (array) ($json['errors'] ?? []));
            $alreadyExists = str_contains(strtolower($errorsText), 'already exists')
                || str_contains(strtolower($errorsText), 'sudah ada');

            if (!$ok && !$alreadyExists) {
                // Fallback cPanel API 2 (wajib untuk cPanel 110+/138 Jupiter di mana modul UAPI SubDomain tidak tersedia)
                $api2Endpoint = "https://{$cfg['cpanel_host']}:{$cfg['cpanel_port']}/json-api/cpanel";
                $api2Resp = Http::withoutVerifying()
                    ->withHeaders([
                        'Authorization' => "cpanel {$cfg['cpanel_username']}:{$cfg['cpanel_api_token']}",
                    ])
                    ->withOptions([
                        'force_ip_resolve' => 'v4',
                        'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4],
                    ])
                    ->timeout(20)
                    ->get($api2Endpoint, [
                        'cpanel_jsonapi_user' => $cfg['cpanel_username'],
                        'cpanel_jsonapi_apiversion' => 2,
                        'cpanel_jsonapi_module' => 'SubDomain',
                        'cpanel_jsonapi_func' => 'addsubdomain',
                        'domain' => $project->subdomain,
                        'rootdomain' => $cfg['root_domain'],
                        'dir' => $cfg['cpanel_document_root'],
                    ]);

                $api2Json = $api2Resp->json() ?? [];
                $api2ResultRow = $api2Json['cpanelresult']['data'][0] ?? [];
                $api2Ok = $api2Resp->successful() && (int) ($api2ResultRow['result'] ?? 0) === 1;
                $api2Err = trim((string) ($api2Json['cpanelresult']['error'] ?? ($api2ResultRow['reason'] ?? '')));
                $api2Already = str_contains(strtolower($api2Err), 'already exists')
                    || str_contains(strtolower($api2Err), 'sudah ada');

                if (!$api2Ok && !$api2Already) {
                    $combinedErr = $api2Err !== '' ? $api2Err : ($errorsText ?: "HTTP {$response->status()} saat membuat subdomain di cPanel.");
                    Log::warning('cPanel addsubdomain gagal (UAPI & API2)', [
                        'project_id' => $project->id,
                        'subdomain' => $project->subdomain,
                        'uapi_http' => $response->status(),
                        'uapi_errors' => $errorsText,
                        'api2_http' => $api2Resp->status(),
                        'api2_error' => $api2Err,
                    ]);
                    return [
                        'status' => 'error',
                        'message' => $combinedErr,
                    ];
                }
            }

            if ($triggerAutoSsl) {
                $this->triggerAutoSsl($cfg);
            }

            return [
                'status' => 'success',
                'message' => "Subdomain {$project->subdomain}.{$cfg['root_domain']} siap di cPanel.",
            ];
        } catch (\Throwable $e) {
            Log::warning('cPanel addsubdomain exception', [
                'project_id' => $project->id,
                'error' => $e->getMessage(),
            ]);
            return [
                'status' => 'error',
                'message' => $e->getMessage(),
            ];
        }
    }

    public function deleteSubdomain(Project $project): array
    {
        $cfg = $this->getConfig();
        if ($cfg['mode'] !== 'subdomain_cpanel') {
            return ['status' => 'skipped', 'message' => 'Mode subdomain cPanel tidak aktif.'];
        }

        if ($cfg['cpanel_host'] === '' || $cfg['cpanel_username'] === '' || $cfg['cpanel_api_token'] === '' || $cfg['root_domain'] === '') {
            return ['status' => 'skipped', 'message' => 'Konfigurasi cPanel belum lengkap.'];
        }

        try {
            $fullDomain = "{$project->subdomain}.{$cfg['root_domain']}";
            $endpoint = "https://{$cfg['cpanel_host']}:{$cfg['cpanel_port']}/execute/SubDomain/delsubdomain";
            $response = Http::withoutVerifying()
                ->withHeaders([
                    'Authorization' => "cpanel {$cfg['cpanel_username']}:{$cfg['cpanel_api_token']}",
                ])
                ->withOptions([
                    'force_ip_resolve' => 'v4',
                    'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4],
                ])
                ->timeout(15)
                ->get($endpoint, [
                    'domain' => $fullDomain,
                ]);

            $json = $response->json() ?? [];
            $ok = $response->successful() && (int) ($json['status'] ?? 0) === 1;

            if (!$ok) {
                $api2Endpoint = "https://{$cfg['cpanel_host']}:{$cfg['cpanel_port']}/json-api/cpanel";
                $api2Resp = Http::withoutVerifying()
                    ->withHeaders([
                        'Authorization' => "cpanel {$cfg['cpanel_username']}:{$cfg['cpanel_api_token']}",
                    ])
                    ->withOptions([
                        'force_ip_resolve' => 'v4',
                        'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4],
                    ])
                    ->timeout(15)
                    ->get($api2Endpoint, [
                        'cpanel_jsonapi_user' => $cfg['cpanel_username'],
                        'cpanel_jsonapi_apiversion' => 2,
                        'cpanel_jsonapi_module' => 'SubDomain',
                        'cpanel_jsonapi_func' => 'delsubdomain',
                        'domain' => $fullDomain,
                    ]);
                $api2Json = $api2Resp->json() ?? [];
                $api2Row = $api2Json['cpanelresult']['data'][0] ?? [];
                $ok = $api2Resp->successful() && (int) ($api2Row['result'] ?? 0) === 1;
            }

            return [
                'status' => $ok ? 'success' : 'error',
                'message' => $ok ? "Subdomain {$fullDomain} dihapus." : implode('; ', (array) ($json['errors'] ?? ['Gagal menghapus subdomain'])),
            ];
        } catch (\Throwable $e) {
            return [
                'status' => 'error',
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Mendaftarkan domain kustom pengguna ke cPanel (Alias / Parked Domain atau Addon Domain)
     * mengarah ke document root Laravel (public_html) dan memicu AutoSSL agar HTTPS aktif otomatis.
     */
    public function provisionCustomDomain(Project $project, ?string $domainOverride = null, bool $triggerAutoSsl = true): array
    {
        $cfg = $this->getConfig();
        $customDomain = $this->normalizeDomain($domainOverride ?? $project->custom_domain);
        if ($customDomain === '') {
            return ['status' => 'skipped', 'message' => 'Domain kustom kosong.'];
        }

        if ($cfg['cpanel_host'] === '' || $cfg['cpanel_username'] === '' || $cfg['cpanel_api_token'] === '') {
            return [
                'status' => 'skipped',
                'message' => 'Kredensial cPanel API belum diisi di Pengaturan Admin — domain kustom hanya disimpan di database.',
            ];
        }

        $api2Endpoint = "https://{$cfg['cpanel_host']}:{$cfg['cpanel_port']}/json-api/cpanel";
        $docRoot = trim((string) ($cfg['cpanel_document_root'] ?? 'public_html')) ?: 'public_html';
        $headers = [
            'Authorization' => "cpanel {$cfg['cpanel_username']}:{$cfg['cpanel_api_token']}",
        ];
        $httpOptions = [
            'force_ip_resolve' => 'v4',
            'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4],
        ];

        $isAlreadyExistsMsg = static function (string $msg): bool {
            $lower = strtolower($msg);
            return str_contains($lower, 'already exists')
                || str_contains($lower, 'already parked')
                || str_contains($lower, 'already configured')
                || str_contains($lower, 'sudah ada')
                || str_contains($lower, 'owned by') && str_contains($lower, 'you');
        };

        $isDnsNotReadyMsg = static function (string $msg): bool {
            $lower = strtolower($msg);
            return str_contains($lower, 'nameserver')
                || str_contains($lower, 'does not resolve')
                || str_contains($lower, 'points to an ip')
                || str_contains($lower, 'cannot determine the nameserver')
                || str_contains($lower, 'is not registered');
        };

        $lastError = '';

        try {
            // 1. Jika document root adalah public_html, prioritaskan Alias / Parked Domain (Park::park)
            // karena langsung berbagi public_html Laravel tanpa perlu membuat subdomain perantara.
            if ($docRoot === 'public_html') {
                $parkResp = Http::withoutVerifying()
                    ->withHeaders($headers)
                    ->withOptions($httpOptions)
                    ->timeout(25)
                    ->get($api2Endpoint, [
                        'cpanel_jsonapi_user' => $cfg['cpanel_username'],
                        'cpanel_jsonapi_apiversion' => 2,
                        'cpanel_jsonapi_module' => 'Park',
                        'cpanel_jsonapi_func' => 'park',
                        'domain' => $customDomain,
                    ]);

                $parkJson = $parkResp->json() ?? [];
                $parkRow = $parkJson['cpanelresult']['data'][0] ?? [];
                $parkOk = $parkResp->successful() && (int) ($parkRow['result'] ?? 0) === 1;
                $parkErr = trim((string) ($parkJson['cpanelresult']['error'] ?? ($parkRow['reason'] ?? '')));

                if ($parkOk || $isAlreadyExistsMsg($parkErr)) {
                    if ($triggerAutoSsl) {
                        $this->triggerAutoSsl($cfg);
                    }
                    return [
                        'status' => 'success',
                        'method' => 'park',
                        'message' => "Domain kustom {$customDomain} terdaftar di cPanel (Alias -> {$docRoot}) dan AutoSSL telah dipicu.",
                    ];
                }

                $lastError = $parkErr ?: "HTTP {$parkResp->status()} saat Park::park.";
            }

            // 2. Fallback: Addon Domain mengarah langsung ke cpanel_document_root (public_html / folder Laravel)
            $safeSubAlias = substr(preg_replace('/[^a-z0-9]/', '', $customDomain) ?: ('cd' . $project->id), 0, 20) . 'p' . $project->id;
            $addonResp = Http::withoutVerifying()
                ->withHeaders($headers)
                ->withOptions($httpOptions)
                ->timeout(25)
                ->get($api2Endpoint, [
                    'cpanel_jsonapi_user' => $cfg['cpanel_username'],
                    'cpanel_jsonapi_apiversion' => 2,
                    'cpanel_jsonapi_module' => 'AddonDomain',
                    'cpanel_jsonapi_func' => 'addaddondomain',
                    'newdomain' => $customDomain,
                    'subdomain' => $safeSubAlias,
                    'dir' => $docRoot,
                ]);

            $addonJson = $addonResp->json() ?? [];
            $addonRow = $addonJson['cpanelresult']['data'][0] ?? [];
            $addonOk = $addonResp->successful() && (int) ($addonRow['result'] ?? 0) === 1;
            $addonErr = trim((string) ($addonJson['cpanelresult']['error'] ?? ($addonRow['reason'] ?? '')));

            if ($addonOk || $isAlreadyExistsMsg($addonErr)) {
                if ($triggerAutoSsl) {
                    $this->triggerAutoSsl($cfg);
                }
                return [
                    'status' => 'success',
                    'method' => 'addon',
                    'message' => "Domain kustom {$customDomain} terdaftar di cPanel (Addon -> {$docRoot}) dan AutoSSL telah dipicu.",
                ];
            }

            $combinedErr = $addonErr ?: $lastError ?: "HTTP {$addonResp->status()} saat mendaftarkan domain kustom di cPanel.";

            Log::warning('cPanel provisionCustomDomain gagal', [
                'project_id' => $project->id,
                'custom_domain' => $customDomain,
                'park_error' => $lastError,
                'addon_error' => $addonErr,
            ]);

            return [
                'status' => $isDnsNotReadyMsg($combinedErr) ? 'dns_pending' : 'error',
                'message' => $combinedErr,
            ];
        } catch (\Throwable $e) {
            Log::warning('cPanel provisionCustomDomain exception', [
                'project_id' => $project->id,
                'custom_domain' => $customDomain,
                'error' => $e->getMessage(),
            ]);
            return [
                'status' => 'error',
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Menghapus domain kustom dari cPanel (Alias/Park atau Addon Domain) saat dilepas dari proyek.
     */
    public function deleteCustomDomain(?string $customDomain): array
    {
        $cfg = $this->getConfig();
        $cleanDomain = $this->normalizeDomain($customDomain);
        if ($cleanDomain === '' || $cfg['cpanel_host'] === '' || $cfg['cpanel_username'] === '' || $cfg['cpanel_api_token'] === '') {
            return ['status' => 'skipped', 'message' => 'Tidak ada domain kustom atau kredensial cPanel belum aktif.'];
        }

        $api2Endpoint = "https://{$cfg['cpanel_host']}:{$cfg['cpanel_port']}/json-api/cpanel";
        $headers = [
            'Authorization' => "cpanel {$cfg['cpanel_username']}:{$cfg['cpanel_api_token']}",
        ];
        $httpOptions = [
            'force_ip_resolve' => 'v4',
            'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4],
        ];

        try {
            $unparkResp = Http::withoutVerifying()
                ->withHeaders($headers)
                ->withOptions($httpOptions)
                ->timeout(15)
                ->get($api2Endpoint, [
                    'cpanel_jsonapi_user' => $cfg['cpanel_username'],
                    'cpanel_jsonapi_apiversion' => 2,
                    'cpanel_jsonapi_module' => 'Park',
                    'cpanel_jsonapi_func' => 'unpark',
                    'domain' => $cleanDomain,
                ]);

            $unparkJson = $unparkResp->json() ?? [];
            $unparkRow = $unparkJson['cpanelresult']['data'][0] ?? [];
            if ($unparkResp->successful() && (int) ($unparkRow['result'] ?? 0) === 1) {
                return ['status' => 'success', 'message' => "Domain kustom {$cleanDomain} dihapus dari cPanel."];
            }

            $delAddonResp = Http::withoutVerifying()
                ->withHeaders($headers)
                ->withOptions($httpOptions)
                ->timeout(15)
                ->get($api2Endpoint, [
                    'cpanel_jsonapi_user' => $cfg['cpanel_username'],
                    'cpanel_jsonapi_apiversion' => 2,
                    'cpanel_jsonapi_module' => 'AddonDomain',
                    'cpanel_jsonapi_func' => 'deladdondomain',
                    'domain' => $cleanDomain,
                ]);
            $delJson = $delAddonResp->json() ?? [];
            $delRow = $delJson['cpanelresult']['data'][0] ?? [];
            $ok = $delAddonResp->successful() && (int) ($delRow['result'] ?? 0) === 1;

            return [
                'status' => $ok ? 'success' : 'error',
                'message' => $ok ? "Domain kustom {$cleanDomain} dihapus dari cPanel." : (string) ($delJson['cpanelresult']['error'] ?? 'Gagal menghapus domain kustom di cPanel.'),
            ];
        } catch (\Throwable $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    public function syncAllProjectsToCpanel(): array
    {
        $cfg = $this->getConfig();
        $projects = Project::all();
        $synced = 0;
        $failed = 0;
        $details = [];

        foreach ($projects as $project) {
            $res = $this->provisionSubdomain($project, false);
            if (($res['status'] ?? '') === 'success') {
                $synced++;
            } else {
                $failed++;
            }
            $details[] = [
                'subdomain' => $project->subdomain,
                'status' => $res['status'] ?? 'error',
                'message' => $res['message'] ?? '',
            ];

            // Sinkronkan juga custom domain yang sudah terpasang pada proyek
            if (!empty($project->custom_domain)) {
                $cdRes = $this->provisionCustomDomain($project, $project->custom_domain, false);
                $details[] = [
                    'subdomain' => $project->custom_domain . ' (custom)',
                    'status' => $cdRes['status'] ?? 'error',
                    'message' => $cdRes['message'] ?? '',
                ];
            }
        }

        if ($synced > 0 && $cfg['mode'] === 'subdomain_cpanel') {
            $this->triggerAutoSsl($cfg);
        }

        return [
            'synced' => $synced,
            'failed' => $failed,
            'total' => $projects->count(),
            'details' => $details,
        ];
    }

    private function triggerAutoSsl(array $cfg): void
    {
        try {
            // Endpoint UAPI cPanel resmi untuk memicu AutoSSL akun cPanel (port 2083)
            $endpoint = "https://{$cfg['cpanel_host']}:{$cfg['cpanel_port']}/execute/SSL/start_autossl_check";
            $res = Http::withoutVerifying()
                ->withHeaders([
                    'Authorization' => "cpanel {$cfg['cpanel_username']}:{$cfg['cpanel_api_token']}",
                ])
                ->withOptions([
                    'force_ip_resolve' => 'v4',
                    'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4],
                ])
                ->timeout(15)
                ->get($endpoint);

            if (!$res->successful()) {
                Log::warning('cPanel UAPI start_autossl_check mengembalikan error', [
                    'http' => $res->status(),
                    'body' => substr($res->body(), 0, 250),
                ]);
            }
        } catch (\Throwable $e) {
            // AutoSSL bersifat best-effort di latar belakang
        }
    }
}
