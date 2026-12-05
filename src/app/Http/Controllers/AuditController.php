<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(Request $request): View
    {
        return view('audit.index', [
            'events' => AuditEvent::query()
                ->with('actor')
                ->when($request->filled('action'), fn ($query) => $query->where('action', $request->string('action')))
                ->orderByDesc('id')
                ->paginate(30)
                ->withQueryString(),
        ]);
    }
}
