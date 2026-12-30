<?php

namespace App\Http\Controllers;

use App\Models\Restaurant;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = collect([
            route('restaurants.index'),
            route('login'),
            route('register'),
            route('register.restaurant'),
            route('privacy'),
            route('terms'),
            route('help'),
        ]);
        $urls = $urls->merge(Restaurant::query()
            ->where('is_active', true)
            ->where('is_suspended', false)
            ->pluck('slug')
            ->map(fn (string $slug): string => route('restaurants.show', $slug)));

        $xml = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as $url) {
            $xml .= '<url><loc>'.e($url).'</loc><changefreq>weekly</changefreq></url>';
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}
