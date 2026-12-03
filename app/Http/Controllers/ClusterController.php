<?php

namespace App\Http\Controllers;

use App\Services\ClusterService;
use Illuminate\Contracts\View\View;

class ClusterController extends Controller
{
    public function index(ClusterService $clusters): View
    {
        return view('clusters.index', ['clusters' => $clusters->open()]);
    }
}
