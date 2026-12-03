<?php

namespace App\Http\Controllers;

use App\Models\MergeLog;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

class AuditController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', MergeLog::class);

        return view('audit.index', [
            'logs' => MergeLog::query()->with(['survivor', 'loser', 'user'])->latest('id')->paginate(25),
        ]);
    }
}
