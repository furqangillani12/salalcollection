<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    /**
     * XML sitemap for search engines: static pages + every category, brand and
     * product currently visible on the storefront. Cached for an hour.
     */
    public function index()
    {
        $xml = Cache::remember('shop.sitemap.xml', now()->addHour(), function () {
            $urls = [];

            $urls[] = ['loc' => route('shop.home'), 'changefreq' => 'daily', 'priority' => '1.0'];
            $urls[] = ['loc' => route('shop.catalog'), 'changefreq' => 'daily', 'priority' => '0.9'];
            foreach (['about', 'contact', 'privacy', 'terms', 'returns'] as $page) {
                $urls[] = ['loc' => route('shop.' . $page), 'changefreq' => 'yearly', 'priority' => '0.3'];
            }

            Category::onWebsite()->whereNotNull('slug')->where('slug', '!=', '')
                ->get(['slug', 'updated_at'])
                ->each(function ($c) use (&$urls) {
                    $urls[] = ['loc' => route('shop.category', $c->slug), 'lastmod' => $c->updated_at,
                               'changefreq' => 'weekly', 'priority' => '0.8'];
                });

            Brand::where('is_active', true)->whereNotNull('slug')->where('slug', '!=', '')
                ->get(['slug', 'updated_at'])
                ->each(function ($b) use (&$urls) {
                    $urls[] = ['loc' => route('shop.brand', $b->slug), 'lastmod' => $b->updated_at,
                               'changefreq' => 'weekly', 'priority' => '0.6'];
                });

            Product::onWebsite()->whereNotNull('products.slug')->where('products.slug', '!=', '')
                ->orderByDesc('products.id')
                ->get(['products.slug', 'products.updated_at'])
                ->each(function ($p) use (&$urls) {
                    $urls[] = ['loc' => route('shop.product', $p->slug), 'lastmod' => $p->updated_at,
                               'changefreq' => 'weekly', 'priority' => '0.7'];
                });

            $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
                 . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
            foreach ($urls as $u) {
                $out .= '  <url><loc>' . htmlspecialchars($u['loc'], ENT_XML1) . '</loc>';
                if (!empty($u['lastmod'])) $out .= '<lastmod>' . $u['lastmod']->toAtomString() . '</lastmod>';
                $out .= '<changefreq>' . $u['changefreq'] . '</changefreq><priority>' . $u['priority'] . "</priority></url>\n";
            }
            return $out . '</urlset>';
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
