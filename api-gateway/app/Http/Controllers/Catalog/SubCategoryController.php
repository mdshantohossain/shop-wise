<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;

class SubCategoryController extends Controller
{
    private string $catalogServiceUrl;

    public function __construct()
    {
        $this->catalogServiceUrl = config('services.catalog.url');
    }
}
