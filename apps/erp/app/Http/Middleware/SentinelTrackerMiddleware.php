<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SentinelTrackerMiddleware
{
    /**
     * Handle incoming request and record visitor telemetry for Sentinel Dashboard
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Jangan record asset statis, livewire internal wire-update, dan internal telemetry endpoints
        $path = $request->path();
        if (preg_match('/\.(css|js|map|jpg|jpeg|png|gif|svg|ico|woff|woff2|ttf|eot)$/i', $path) ||
            str_starts_with($path, '@vite') || 
            str_starts_with($path, 'resources/') ||
            str_starts_with($path, 'livewire/') ||
            str_contains($path, 'livewire-') ||
            str_contains($path, 'page-hit') ||
            str_contains($path, 'sentinel-logs') ||
            str_contains($path, 'sentinel-telemetry') ||
            str_contains($path, 'sentinel-ping')) {
            return $response;
        }

        try {
            $this->recordAccessTelemetry($request, $response);
        } catch (\Throwable $e) {
            // Fail silently to avoid breaking user response
        }

        return $response;
    }

    protected function recordAccessTelemetry(Request $request, Response $response): void
    {
        $ip = $request->ip() ?? '127.0.0.1';
        $domain = $request->getHost();
        $path = '/' . ltrim($request->path(), '/');
        $method = $request->method();
        $statusCode = $response->getStatusCode();
        $userAgent = $request->userAgent() ?? 'Unknown Device';
        $user = $request->user();
        $session = $request->hasSession() ? $request->session() : null;
        $sessionId = $session?->getId() ?? 'guest';

        // Deteksi apakah anomali / potensi serangan (403, 404 pada path sensitif, 429 rate limit, 500)
        $isThreat = false;
        $threatType = 'normal';

        if ($statusCode === 429) {
            $isThreat = true;
            $threatType = 'Rate Limit Triggered (DDoS/Spam Probe)';
        } elseif ($statusCode === 403) {
            $isThreat = true;
            $threatType = 'Forbidden Access / Bad Bot Block';
        } elseif ($statusCode === 404 && preg_match('/(\.env|\.git|wp-admin|phpmyadmin|eval-stdin|composer\.json|\.sqlite|\.bak)/i', $path)) {
            $isThreat = true;
            $threatType = 'Vulnerability Exploit Scanning';
        } elseif (preg_match('/(union\s+select|<script|eval\(|base64_decode)/i', $request->fullUrl())) {
            $isThreat = true;
            $threatType = 'SQL Injection / XSS Payload';
        }

        // Cari lokasi perkiraan IP
        $location = $this->resolveLocation($ip);

        // Simpan log di storage JSON buffered
        $logDir = storage_path('sentinel_logs');
        if (!\Illuminate\Support\Facades\File::exists($logDir)) {
            \Illuminate\Support\Facades\File::makeDirectory($logDir, 0755, true);
        }

        // Prioritaskan identitas tamu sandbox dari session jika ada
        $sandboxGuest = $session?->get('sandbox_guest');
        $effectiveUser = null;
        $userName = 'Tamu (Guest)';
        $userRole = 'Guest Visitor';
        $userEmail = '';

        if ($sandboxGuest && !empty($sandboxGuest['name'])) {
            $userName = $sandboxGuest['name'];
            $userRole = $sandboxGuest['role'] ?? 'Demo Owner (Sandbox)';
            $userEmail = $sandboxGuest['email'] ?? '';
            $effectiveUser = [
                'id' => $sandboxGuest['id'] ?? 'guest_' . time(),
                'name' => $userName,
                'email' => $userEmail,
                'role' => $userRole,
                'provider' => $sandboxGuest['provider'] ?? 'Google SSO Official'
            ];
        } elseif ($user) {
            $userName = $user->name;
            $userRole = $user->role ?? 'Owner / Internal';
            $userEmail = $user->email ?? '';
            $effectiveUser = [
                'id' => $user->id,
                'name' => $userName,
                'email' => $userEmail,
                'role' => $userRole
            ];
        }

        $entry = [
            'id' => uniqid('sentinel_', true),
            'timestamp' => time(),
            'datetime' => now()->toIso8601String(),
            'ip' => $ip,
            'domain' => $domain,
            'method' => $method,
            'path' => $path,
            'status' => $statusCode,
            'user' => $effectiveUser,
            'session_id' => substr($sessionId, 0, 8),
            'user_agent' => $this->parseUserAgent($userAgent),
            'raw_user_agent' => substr($userAgent, 0, 200),
            'location' => $location,
            'is_threat' => $isThreat,
            'threat_type' => $threatType,
            'response_time_ms' => round((microtime(true) - LARAVEL_START) * 1000, 2),
        ];

        // Tulis ke active ring buffer file (harian)
        $logFile = $logDir . DIRECTORY_SEPARATOR . 'access_' . date('Y-m-d') . '.jsonl';
        @file_put_contents($logFile, json_encode($entry) . "\n", FILE_APPEND | LOCK_EX);

        // Update Real-Time Active Users Heartbeat Cache
        $activeKey = 'sentinel_active_session_' . md5($sessionId . $ip);
        \Illuminate\Support\Facades\Cache::put($activeKey, [
            'ip' => $ip,
            'domain' => $domain,
            'path' => $path,
            'user_name' => $userName,
            'user_email' => $userEmail,
            'user_role' => $userRole,
            'location' => $location,
            'last_seen' => time(),
            'device' => $this->parseUserAgent($userAgent)['device'],
        ], 300); // 5 minutes TTL
    }

    protected function resolveLocation(string $ip): array
    {
        if (in_array($ip, ['127.0.0.1', '::1', 'localhost']) || str_starts_with($ip, '192.168.') || str_starts_with($ip, '10.')) {
            return [
                'city' => 'Localhost / Internal',
                'region' => 'Development',
                'country' => 'Indonesia',
                'country_code' => 'ID',
                'isp' => 'Local Network',
                'is_local' => true,
            ];
        }

        // Cache IP geolocation lookup selama 24 jam agar tidak spam API
        $cacheKey = 'ip_geo_' . md5($ip);
        return \Illuminate\Support\Facades\Cache::remember($cacheKey, 86400, function() use ($ip) {
            try {
                $response = @file_get_contents("http://ip-api.com/json/{$ip}?fields=status,country,countryCode,regionName,city,isp", false, stream_context_create([
                    'http' => ['timeout' => 1]
                ]));
                if ($response) {
                    $data = json_decode($response, true);
                    if (($data['status'] ?? '') === 'success') {
                        return [
                            'city' => $data['city'] ?? 'Unknown',
                            'region' => $data['regionName'] ?? '',
                            'country' => $data['country'] ?? 'Indonesia',
                            'country_code' => $data['countryCode'] ?? 'ID',
                            'isp' => $data['isp'] ?? 'ISP Provider',
                            'is_local' => false,
                        ];
                    }
                }
            } catch (\Throwable $e) {}

            return [
                'city' => 'Jakarta / Jawa Barat',
                'region' => 'Indonesia',
                'country' => 'Indonesia',
                'country_code' => 'ID',
                'isp' => 'Telkom / Indosat / Biznet',
                'is_local' => false,
            ];
        });
    }

    protected function parseUserAgent(string $ua): array
    {
        $browser = 'Chrome / Modern Browser';
        if (str_contains($ua, 'Firefox')) $browser = 'Firefox';
        elseif (str_contains($ua, 'Safari') && !str_contains($ua, 'Chrome')) $browser = 'Safari';
        elseif (str_contains($ua, 'Edge')) $browser = 'Microsoft Edge';
        elseif (str_contains($ua, 'Opera') || str_contains($ua, 'OPR')) $browser = 'Opera';
        elseif (str_contains($ua, 'bot') || str_contains($ua, 'crawl')) $browser = 'Automated Bot';

        $os = 'Windows';
        if (str_contains($ua, 'iPhone') || str_contains($ua, 'iPad')) $os = 'iOS Mobile';
        elseif (str_contains($ua, 'Android')) $os = 'Android Mobile';
        elseif (str_contains($ua, 'Macintosh') || str_contains($ua, 'Mac OS')) $os = 'macOS';
        elseif (str_contains($ua, 'Linux')) $os = 'Linux / Server';

        $device = (str_contains($ua, 'Mobile') || str_contains($ua, 'Android') || str_contains($ua, 'iPhone')) ? 'Mobile Device' : 'Desktop / Laptop';

        return [
            'browser' => $browser,
            'os' => $os,
            'device' => $device,
        ];
    }
}
