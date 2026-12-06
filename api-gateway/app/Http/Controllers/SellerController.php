<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class SellerController extends Controller
{
    public string $authServiceUrl;

    public function __construct()
    {
        $this->authServiceUrl = rtrim(config('services.auth.url'), '/');
    }

    public function register(Request $request)
    {
        return forward( $this->authServiceUrl .'/api/v1/seller/register', $request);
    }

    public function updateInfo(Request $request)
    {

    }
}
