<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;

class ProductController extends Controller
{
    private string $serviceUrl;

    public function __construct()
    {
        $this->serviceUrl = config('services.catalog.url');
    }

    public function index()
    {
        return forward($this->serviceUrl. '/exclusive-products');
    }

}
