<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;

class SitemapController extends Controller
{
    /**
     * Render dynamic XML sitemap for public pages, categories, and visible products.
     */
    public function index()
    {
        $staticUrls = [
            ['loc' => url('/'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => route('shop.products.index'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => url('/about-us'), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['loc' => url('/contract-us'), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['loc' => url('/privacy-policy'), 'priority' => '0.4', 'changefreq' => 'yearly'],
            ['loc' => url('/terms'), 'priority' => '0.4', 'changefreq' => 'yearly'],
            ['loc' => url('/invoice-processing-procedure'), 'priority' => '0.4', 'changefreq' => 'yearly'],
            ['loc' => url('/delivery-method-and-fee-calculation'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => url('/return-or-exchange-and-refund-method'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => url('/payment-method'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => url('/anti-fraud'), 'priority' => '0.4', 'changefreq' => 'yearly'],
            ['loc' => url('/media-reports'), 'priority' => '0.6', 'changefreq' => 'monthly'],
        ];

        $categories = Category::select('id', 'updated_at')->get();
        $products = Product::where('visible', 1)->select('id', 'updated_at')->get();

        return response()
            ->view('sitemap', compact('staticUrls', 'categories', 'products'))
            ->header('Content-Type', 'application/xml; charset=utf-8');
    }
}
