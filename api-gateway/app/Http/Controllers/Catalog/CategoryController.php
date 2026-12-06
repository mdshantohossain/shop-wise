<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    private string $catalogServiceUrl;

    public function __construct()
    {
        $this->catalogServiceUrl = config('services.catalog.url');
    }

    public function index(Request $request)
    {
        return forward($this->catalogServiceUrl. '/api/v1/categories', $request);
    }
}
