<?php

namespace App\Services;

use App\Models\Blog;
use App\Models\Brand;
use App\Models\BusinessSetting;
use App\Models\Category;
use App\Models\LandingPage;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SeoAutomationService
{
    public const SITEMAP_CACHE_KEY = 'wm_dynamic_sitemap_xml';

    /**
     * Save or update a setting in business_settings cleanly.
     */
    public function setSetting(string $type, $value): void
    {
        $row = BusinessSetting::where('type', $type)->first();
        if (!$row) {
            $row = new BusinessSetting();
            $row->type = $type;
        }
        $row->value = $value;
        $row->save();
    }

    /**
     * Auto-populate missing (or all when $overwrite=true) SEO metadata on a model.
     */
    public function fillModelSeo($model, string $type, bool $overwrite = false): bool
    {
        $siteName = trim((string) get_setting('website_name', 'WISEMAN')) ?: 'WISEMAN';
        $changed  = false;

        if ($type === 'product') {
            $name = trim((string) (method_exists($model, 'getTranslation') ? $model->getTranslation('name') : $model->name));
            $desc = method_exists($model, 'getTranslation') ? $model->getTranslation('description') : ($model->description ?? '');
            $cleanDesc = $this->excerpt($desc, 155) ?: ($name . ' — Shop online at ' . $siteName . ' with Cash on Delivery across Bangladesh.');

            if ($overwrite || empty($model->meta_title)) {
                $model->meta_title = Str::limit($name . ' | ' . $siteName, 68, '');
                $changed = true;
            }
            if ($overwrite || empty($model->meta_description)) {
                $model->meta_description = $cleanDesc;
                $changed = true;
            }
            if (($overwrite || empty($model->meta_img)) && !empty($model->thumbnail_img)) {
                $model->meta_img = $model->thumbnail_img;
                $changed = true;
            }
        } elseif ($type === 'category') {
            $name = trim((string) (method_exists($model, 'getTranslation') ? $model->getTranslation('name') : $model->name));
            if ($overwrite || empty($model->meta_title)) {
                $model->meta_title = Str::limit($name . ' Collection | ' . $siteName, 68, '');
                $changed = true;
            }
            if ($overwrite || empty($model->meta_description)) {
                $model->meta_description = Str::limit('Explore premium ' . $name . ' at ' . $siteName . '. Fast delivery & Cash on Delivery all over Bangladesh.', 158, '');
                $changed = true;
            }
        } elseif ($type === 'brand') {
            $name = trim((string) (method_exists($model, 'getTranslation') ? $model->getTranslation('name') : $model->name));
            if ($overwrite || empty($model->meta_title)) {
                $model->meta_title = Str::limit($name . ' | ' . $siteName, 68, '');
                $changed = true;
            }
            if ($overwrite || empty($model->meta_description)) {
                $model->meta_description = Str::limit('Shop authentic ' . $name . ' products online at ' . $siteName . '.', 158, '');
                $changed = true;
            }
        } elseif ($type === 'blog') {
            $title = trim((string) $model->title);
            $excerpt = $this->excerpt($model->short_description ?: $model->description, 155) ?: $title;
            if ($overwrite || empty($model->meta_title)) {
                $model->meta_title = Str::limit($title . ' | ' . $siteName, 68, '');
                $changed = true;
            }
            if ($overwrite || empty($model->meta_description)) {
                $model->meta_description = $excerpt;
                $changed = true;
            }
            if (($overwrite || empty($model->meta_img)) && !empty($model->banner)) {
                $model->meta_img = $model->banner;
                $changed = true;
            }
            if ($overwrite || empty($model->meta_keywords)) {
                $model->meta_keywords = str_replace(' ', ', ', Str::limit($title, 80, ''));
                $changed = true;
            }
        } elseif ($type === 'page') {
            $title = trim((string) (method_exists($model, 'getTranslation') ? $model->getTranslation('title') : $model->title));
            $content = method_exists($model, 'getTranslation') ? $model->getTranslation('content') : ($model->content ?? '');
            $excerpt = $this->excerpt($content, 155) ?: ($title . ' - ' . $siteName);
            if ($overwrite || empty($model->meta_title)) {
                $model->meta_title = Str::limit($title . ' | ' . $siteName, 68, '');
                $changed = true;
            }
            if ($overwrite || empty($model->meta_description)) {
                $model->meta_description = $excerpt;
                $changed = true;
            }
            if (($overwrite || empty($model->meta_image)) && get_setting('meta_image')) {
                $model->meta_image = get_setting('meta_image');
                $changed = true;
            }
        }

        return $changed;
    }

    /**
     * Trigger Auto-SEO across all Products, Categories, Brands, Blogs, and Pages.
     */
    public function generateAll(bool $overwrite = false): array
    {
        $counts = [
            'products'   => 0,
            'categories' => 0,
            'brands'     => 0,
            'blogs'      => 0,
            'pages'      => 0,
        ];

        Product::chunk(100, function ($items) use ($overwrite, &$counts) {
            foreach ($items as $item) {
                if ($this->fillModelSeo($item, 'product', $overwrite)) {
                    $item->saveQuietly();
                    $counts['products']++;
                }
            }
        });

        foreach (Category::all() as $item) {
            if ($this->fillModelSeo($item, 'category', $overwrite)) {
                $item->saveQuietly();
                $counts['categories']++;
            }
        }

        foreach (Brand::all() as $item) {
            if ($this->fillModelSeo($item, 'brand', $overwrite)) {
                $item->saveQuietly();
                $counts['brands']++;
            }
        }

        foreach (Blog::all() as $item) {
            if ($this->fillModelSeo($item, 'blog', $overwrite)) {
                $item->saveQuietly();
                $counts['blogs']++;
            }
        }

        foreach (Page::all() as $item) {
            if ($this->fillModelSeo($item, 'page', $overwrite)) {
                $item->saveQuietly();
                $counts['pages']++;
            }
        }

        $this->refreshSitemapCache();
        $this->setSetting('seo_last_generated_at', date('Y-m-d H:i:s'));

        return $counts;
    }

    /**
     * Clear & rebuild dynamic sitemap cache + sync backup files cleanly.
     */
    public function refreshSitemapCache(): string
    {
        Cache::forget(self::SITEMAP_CACHE_KEY);
        return $this->getSitemapXml();
    }

    public function getSitemapXml(): string
    {
        $xml = Cache::remember(self::SITEMAP_CACHE_KEY, 21600, function () {
            return $this->buildSitemapXml();
        });

        // Keep static backup synchronized when possible
        @file_put_contents(base_path('sitemap.xml'), $xml);
        @file_put_contents(base_path('robots.txt'), $this->getRobotsTxt());

        return $xml;
    }

    /**
     * Build dynamic XML sitemap containing all live public URLs.
     */
    public function buildSitemapXml(): string
    {
        $urls = [];
        $push = function (string $loc, string $lastmod, string $changefreq, string $priority) use (&$urls) {
            $urls[$loc] = [
                'loc'        => $loc,
                'lastmod'    => $lastmod,
                'changefreq' => $changefreq,
                'priority'   => $priority,
            ];
        };

        $today = date('Y-m-d');
        $push(url('/'), $today, 'daily', '1.0');
        $push(url('/categories'), $today, 'weekly', '0.8');
        $push(url('/brands'), $today, 'weekly', '0.7');
        $push(url('/flash-deals'), $today, 'daily', '0.8');
        $push(url('/coupons'), $today, 'weekly', '0.7');
        $push(url('/blog'), $today, 'weekly', '0.7');
        $push(url('/search'), $today, 'daily', '0.7');

        Product::where('published', 1)->select(['slug', 'updated_at'])->orderBy('id', 'desc')->chunk(200, function ($items) use ($push, $today) {
            foreach ($items as $p) {
                if (!$p->slug) {
                    continue;
                }
                $push(url('/product/' . $p->slug), optional($p->updated_at)->format('Y-m-d') ?: $today, 'weekly', '0.9');
            }
        });

        foreach (Category::select(['slug', 'updated_at'])->get() as $c) {
            if ($c->slug) {
                $push(url('/category/' . $c->slug), optional($c->updated_at)->format('Y-m-d') ?: $today, 'weekly', '0.8');
            }
        }

        foreach (Brand::select(['slug', 'updated_at'])->get() as $b) {
            if ($b->slug) {
                $push(url('/brand/' . $b->slug), optional($b->updated_at)->format('Y-m-d') ?: $today, 'monthly', '0.6');
            }
        }

        foreach (LandingPage::where('status', 1)->select(['id', 'updated_at'])->get() as $lp) {
            $push(url('/landing/' . $lp->id), optional($lp->updated_at)->format('Y-m-d') ?: $today, 'weekly', '0.8');
        }

        foreach (Blog::where('status', 1)->select(['slug', 'updated_at'])->get() as $blog) {
            if ($blog->slug) {
                $push(url('/blog/' . $blog->slug), optional($blog->updated_at)->format('Y-m-d') ?: $today, 'weekly', '0.7');
            }
        }

        foreach (Page::select(['slug', 'updated_at'])->get() as $pg) {
            if ($pg->slug && $pg->slug !== 'home') {
                $push(url('/' . ltrim($pg->slug, '/')), optional($pg->updated_at)->format('Y-m-d') ?: $today, 'monthly', '0.6');
            }
        }

        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];
        foreach ($urls as $u) {
            $loc = htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8');
            $lines[] = '  <url>';
            $lines[] = "    <loc>{$loc}</loc>";
            $lines[] = "    <lastmod>{$u['lastmod']}</lastmod>";
            $lines[] = "    <changefreq>{$u['changefreq']}</changefreq>";
            $lines[] = "    <priority>{$u['priority']}</priority>";
            $lines[] = '  </url>';
        }
        $lines[] = '</urlset>';

        return implode("\n", $lines) . "\n";
    }

    /**
     * Build live robots.txt with auto-attached Sitemap URL.
     */
    public function getRobotsTxt(): string
    {
        $custom = trim((string) get_setting('seo_robots_txt'));
        if ($custom === '') {
            $custom = implode("\n", [
                'User-agent: *',
                'Disallow: /admin',
                'Disallow: /api',
                'Disallow: /aiz-uploader',
                'Disallow: /cart',
                'Disallow: /checkout',
                'Disallow: /login',
                'Disallow: /register',
                'Disallow: /users/login',
                'Disallow: /users/registration',
                'Disallow: /dashboard',
                'Disallow: /profile',
                'Allow: /',
            ]);
        }

        $sitemapLine = 'Sitemap: ' . url('/sitemap.xml');
        if (stripos($custom, 'Sitemap:') === false) {
            $custom .= "\n\n" . $sitemapLine;
        } else {
            $custom = preg_replace('/^Sitemap:.*$/mi', $sitemapLine, $custom);
        }

        return $custom . "\n";
    }

    public function getStats(): array
    {
        return [
            'products_total'        => Product::where('published', 1)->count(),
            'products_missing_seo'  => Product::where('published', 1)->where(function ($q) {
                $q->whereNull('meta_title')->orWhere('meta_title', '')->orWhereNull('meta_description')->orWhere('meta_description', '');
            })->count(),
            'categories_total'      => Category::count(),
            'brands_total'          => Brand::count(),
            'blogs_total'           => Blog::where('status', 1)->count(),
            'pages_total'           => Page::count(),
            'landing_pages_total'   => LandingPage::where('status', 1)->count(),
            'last_generated_at'     => get_setting('seo_last_generated_at'),
        ];
    }

    private function excerpt(?string $html, int $limit = 155): string
    {
        $plain = trim(preg_replace('/\s+/', ' ', strip_tags((string) $html)));
        return $plain !== '' ? Str::limit($plain, $limit, '') : '';
    }
}
