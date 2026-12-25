<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Enums\AuditChannel;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', AuditLog::class);

        $query = AuditLog::query()->with('user')->latest('created_at');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }
        if ($request->filled('action')) {
            $query->where('action', $request->string('action'));
        }
        if ($request->filled('record_type')) {
            $query->where('auditable_type', $request->string('record_type'));
        }
        if ($request->filled('record_id')) {
            $query->where('auditable_id', $request->integer('record_id'));
        }
        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->string('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->string('to'));
        }
        if ($request->filled('channel')) {
            $query->where('channel', $request->string('channel'));
        }

        return view('audit.index', [
            'rows' => $query->paginate(30)->withQueryString(),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'actions' => AuditAction::cases(),
            'channels' => AuditChannel::cases(),
        ]);
    }
}
