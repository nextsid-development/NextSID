<?php

namespace App\Http\Controllers;

use App\Services\PublicWebpImages;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PublicWebpImageController extends Controller
{
    public function __invoke(Request $request, string $image, PublicWebpImages $images): Response
    {
        return $images->response($request, $image);
    }
}
