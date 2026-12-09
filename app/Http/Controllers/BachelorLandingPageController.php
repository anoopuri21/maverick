<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class BachelorLandingPageController extends Controller
{
    public function show(): View
    {
        return view('pages.bachelor-landing-page.index');
    }
}
