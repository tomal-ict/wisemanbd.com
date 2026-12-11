<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class FastPageCache
{
    public const VERSION_KEY = 'wm_page_cache_ver';

    public function handle(Request $request, Closure $next)
    {
        if (!$this->isCacheableRequest($request)) {
            return $next($request);
        }

        $ver = (int) Cache::get(self::VERSION_KEY, 1);
        $locale = app()->getLocale();
        $cacheKey = 'wm_fpc_v' . $ver . '_' . $locale . '_' . md5($request->fullUrl());

        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            $freshHtml = $this->refreshCsrfTokens($cached, csrf_token());
            return response($freshHtml, 200, [
                'Content-Type'      => 'text/html; charset=UTF-8',
                'X-Wm-Page-Cache'   => 'HIT',
            ]);
        }

        /** @var Response $response */
        $response = $next($request);

        if ($this->isCacheableResponse($request, $response)) {
            $content = $response->getContent();
            if (is_string($content) && strlen($content) > 512) {
                Cache::put($cacheKey, $content, 300);
                $response->headers->set('X-Wm-Page-Cache', 'MISS');
            }
        }

        return $response;
    }

    private function isCacheableRequest(Request $request): bool
    {
        if (!$request->isMethod('GET')) {
            return false;
        }
        if ($request->ajax() || $request->expectsJson()) {
            return false;
        }
        if (Auth::check()) {
            return false;
        }
        if ($request->session()->has('flash_notification') || $request->session()->has('errors') || $request->session()->has('success')) {
            return false;
        }

        $path = '/' . ltrim($request->path(), '/');
        if ($path === '/') {
            return true;
        }

        return (bool) preg_match('#^/(product|category|brand|categories|brands|flash-deals|flash-deal|coupons|blog|landing)(/|$)#i', $path);
    }

    private function isCacheableResponse(Request $request, $response): bool
    {
        if (!$response instanceof Response || $response->getStatusCode() !== 200) {
            return false;
        }
        if (Auth::check() || $request->session()->has('flash_notification')) {
            return false;
        }
        $ct = (string) $response->headers->get('Content-Type', 'text/html');
        return stripos($ct, 'text/html') !== false;
    }

    private function refreshCsrfTokens(string $html, string $token): string
    {
        $escaped = htmlspecialchars($token, ENT_QUOTES, 'UTF-8');
        $html = preg_replace(
            '/(<meta\s+name=["\']csrf-token["\']\s+content=["\'])[^"\']*(["\'])/i',
            '${1}' . $escaped . '${2}',
            $html
        );
        $html = preg_replace(
            '/(<input\b[^>]*name=["\']_token["\'][^>]*value=["\'])[^"\']*(["\'])/i',
            '${1}' . $escaped . '${2}',
            $html
        );
        return (string) $html;
    }
}
