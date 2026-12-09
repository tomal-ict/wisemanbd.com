<?php

namespace App\Http\Controllers;

use App\Services\SeoAutomationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class SeoController extends Controller
{
    /** @var SeoAutomationService */
    private $seo;

    public function __construct(SeoAutomationService $seo)
    {
        $this->seo = $seo;
    }

    public function index()
    {
        $stats = $this->seo->getStats();
        $robotsPreview = $this->seo->getRobotsTxt();
        $sitemapUrl = url('/sitemap.xml');
        $robotsUrl = url('/robots.txt');

        return view('backend.setup_configurations.seo', compact('stats', 'robotsPreview', 'sitemapUrl', 'robotsUrl'));
    }

    public function updateSettings(Request $request)
    {
        $fields = [
            'google_site_verification',
            'bing_site_verification',
            'seo_ga4_id',
            'seo_gtm_id',
            'meta_title',
            'meta_description',
            'meta_keywords',
            'meta_image',
            'seo_robots_txt',
        ];

        foreach ($fields as $key) {
            $val = $request->input($key, '');
            if ($key === 'google_site_verification' && stripos($val, '<meta') !== false) {
                if (preg_match('/content=["\']([^"\']+)["\']/i', $val, $m)) {
                    $val = $m[1];
                }
            }
            $this->seo->setSetting($key, is_string($val) ? trim($val) : $val);
        }

        $this->seo->setSetting('google_analytics', $request->has('google_analytics') ? '1' : '0');
        $this->seo->setSetting('seo_schema_enabled', $request->has('seo_schema_enabled') ? '1' : '0');
        $this->seo->setSetting('seo_auto_on_save', $request->has('seo_auto_on_save') ? '1' : '0');

        $this->seo->refreshSitemapCache();
        Artisan::call('cache:clear');

        flash(translate('SEO settings & automation updated successfully.'))->success();
        return back();
    }

    public function generateAutoSeo(Request $request)
    {
        $overwrite = $request->boolean('overwrite');
        $counts = $this->seo->generateAll($overwrite);
        Artisan::call('cache:clear');

        $totalUpdated = array_sum($counts);
        flash(translate("Auto-SEO completed: {$totalUpdated} items updated ({$counts['products']} products, {$counts['categories']} categories, {$counts['brands']} brands, {$counts['blogs']} blogs, {$counts['pages']} pages) and sitemap.xml refreshed."))->success();
        return back();
    }

    public function refreshSitemap()
    {
        $this->seo->refreshSitemapCache();
        flash(translate('Dynamic sitemap.xml & robots.txt refreshed successfully.'))->success();
        return back();
    }

    public function sitemapXml()
    {
        $xml = $this->seo->getSitemapXml();
        return response($xml, 200, [
            'Content-Type'  => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=1800',
        ]);
    }

    public function robotsTxt()
    {
        $txt = $this->seo->getRobotsTxt();
        return response($txt, 200, [
            'Content-Type'  => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=1800',
        ]);
    }
}
