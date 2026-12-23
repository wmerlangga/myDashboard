<?php

namespace App\Http\Controllers;

class PortalController extends Controller
{
    public function home()
    {
        return view('portal.home', ['supplier' => auth()->user()->supplier]);
    }
}