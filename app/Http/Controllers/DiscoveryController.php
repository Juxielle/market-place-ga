<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Listing;
use App\Models\ProfessionalProfile;
use Illuminate\Http\Request;

class DiscoveryController extends Controller
{
    private const PAGE_SIZE = 10000;

    public function robots(Request $request)
    {
        $rules = $this->indexable($request)
            ? "Disallow: /administration\nDisallow: /mon-compte\nDisallow: /messagerie\nDisallow: /api/\nSitemap: ".route('discovery.sitemap')."\n"
            : "Disallow: /\n";

        return response("User-agent: *\n".$rules, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(Request $request)
    {
        abort_unless($this->indexable($request), 404);

        $sources = [
            'categories' => Category::where('active', true)->where(fn ($query) => $query->whereNull('parent_id')
                ->orWhereHas('parent', fn ($parent) => $parent->where('active', true))),
            'annonces' => Listing::visible()->where('title', 'not like', '[Démo] %'),
            'professionnels' => ProfessionalProfile::visible(),
        ];
        $kind = $request->route('kind');
        $page = (int) $request->route('page');
        $headers = ['Content-Type' => 'application/xml; charset=UTF-8', 'Cache-Control' => 'no-store'];

        if ($kind === null) {
            return response()->stream(function () use ($sources) {
                echo '<?xml version="1.0" encoding="UTF-8"?><sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
                echo '<sitemap><loc>'.e(route('discovery.sitemap.page', ['kind' => 'pages', 'page' => 1])).'</loc></sitemap>';
                foreach ($sources as $name => $query) {
                    $pages = (int) ceil($query->count() / self::PAGE_SIZE);
                    for ($number = 1; $number <= $pages; $number++) {
                        echo '<sitemap><loc>'.e(route('discovery.sitemap.page', ['kind' => $name, 'page' => $number])).'</loc></sitemap>';
                    }
                }
                echo '</sitemapindex>';
            }, 200, $headers);
        }

        abort_if($page < 1 || ($kind === 'pages' && $page !== 1), 404);

        return response()->stream(function () use ($sources, $kind, $page) {
            echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
            if ($kind === 'pages') {
                foreach (['home', 'catalog.index', 'professionals.index'] as $name) {
                    $this->url(route($name));
                }
            } else {
                [$name, $key] = match ($kind) {
                    'categories' => ['catalog.category', 'slug'],
                    'annonces' => ['catalog.show', 'reference'],
                    'professionnels' => ['professionals.show', 'reference'],
                };
                foreach ($sources[$kind]->select([$key, 'updated_at'])->orderBy('id')->forPage($page, self::PAGE_SIZE)->cursor() as $record) {
                    $this->url(route($name, $record->{$key}), $record->updated_at?->toAtomString());
                }
            }
            echo '</urlset>';
        }, 200, $headers);
    }

    private function indexable(Request $request): bool
    {
        return config('marketplace.indexable') && $request->getHost() === parse_url(config('app.url'), PHP_URL_HOST);
    }

    private function url(string $location, ?string $updated = null): void
    {
        echo '<url><loc>'.e($location).'</loc>';
        if ($updated !== null) {
            echo '<lastmod>'.e($updated).'</lastmod>';
        }
        echo '</url>';
    }
}
