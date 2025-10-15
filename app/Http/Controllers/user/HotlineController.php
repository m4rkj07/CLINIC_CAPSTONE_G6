<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Hotline;

class HotlineController extends Controller
{
    // Show all hotlines
    public function index()
    {
        $hotlines = Hotline::all();
        return view('user.hotlines.index', compact('hotlines'));
    }

    // View a single hotline
    public function show($id)
    {
        $hotline = Hotline::findOrFail($id);
        return view('user.hotline.show', compact('hotline'));
    }
}
