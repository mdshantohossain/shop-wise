<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class CatalogController extends Controller
{
    private string $serviceUrl;

    public function __construct()
    {
        $this->serviceUrl = config('services.catalog.url');
    }

    public function exclusiveProducts()
    {
        return forward($this->serviceUrl. '/api/v1/exclusive-products', request());
    }

    public function trendingProducts()
    {
        return forward($this->serviceUrl. '/api/v1/trending-products', request());
    }
}
