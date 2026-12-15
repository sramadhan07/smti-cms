<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class WebsiteAnalyticsFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        if (strtolower($request->getMethod()) !== 'get' || $response->getStatusCode() >= 400) {
            return;
        }

        $db = db_connect();
        if (! $db->tableExists('website_analytics')) {
            return;
        }

        $userAgent = substr((string) $request->getUserAgent(), 0, 255);
        $ip = $request->getIPAddress();
        $sessionId = session()->get('analytics_session_id');
        if (! is_string($sessionId) || $sessionId === '') {
            $sessionId = bin2hex(random_bytes(16));
            session()->set('analytics_session_id', $sessionId);
        }

        $secret = (string) config('Encryption')->key;
        $visitorHash = hash('sha256', $ip . "\n" . $userAgent . "\n" . $secret);
        $sessionHash = hash('sha256', $sessionId . "\n" . $secret);
        $path = '/' . ltrim($request->getUri()->getPath(), '/');
        $referrer = substr((string) $request->getHeaderLine('Referer'), 0, 500);

        try {
            $db->table('website_analytics')->insert([
                'visitor_hash' => $visitorHash,
                'session_hash' => $sessionHash,
                'path' => $path,
                'referrer' => $referrer !== '' ? $referrer : null,
                'traffic_source' => $this->trafficSource($referrer),
                'device' => $this->device($userAgent),
                'browser' => $this->browser($userAgent),
                'viewed_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Website analytics could not be recorded: {message}', ['message' => $e->getMessage()]);
        }
    }

    private function trafficSource(string $referrer): string
    {
        if ($referrer === '') {
            return 'Direct';
        }

        $host = parse_url($referrer, PHP_URL_HOST);
        $siteHost = parse_url(base_url(), PHP_URL_HOST);
        if (is_string($host) && is_string($siteHost) && $host === $siteHost) {
            return 'Internal';
        }

        $searchHosts = ['google.', 'bing.', 'yahoo.', 'duckduckgo.', 'yandex.'];
        foreach ($searchHosts as $searchHost) {
            if (is_string($host) && str_contains($host, $searchHost)) {
                return 'Organic Search';
            }
        }

        $socialHosts = ['facebook.', 'instagram.', 'tiktok.', 'twitter.', 'x.com', 'linkedin.', 'youtube.'];
        foreach ($socialHosts as $socialHost) {
            if (is_string($host) && str_contains($host, $socialHost)) {
                return 'Organic Social';
            }
        }

        return 'Referral';
    }

    private function device(string $userAgent): string
    {
        if (preg_match('/tablet|ipad/i', $userAgent)) {
            return 'Tablet';
        }
        if (preg_match('/mobile|android|iphone/i', $userAgent)) {
            return 'Mobile';
        }

        return 'Desktop';
    }

    private function browser(string $userAgent): string
    {
        return match (true) {
            preg_match('/edg\//i', $userAgent) === 1 => 'Edge',
            preg_match('/opr\/|opera/i', $userAgent) === 1 => 'Opera',
            preg_match('/chrome|crios/i', $userAgent) === 1 => 'Chrome',
            preg_match('/firefox|fxios/i', $userAgent) === 1 => 'Firefox',
            preg_match('/safari/i', $userAgent) === 1 => 'Safari',
            default => 'Lainnya',
        };
    }
}
