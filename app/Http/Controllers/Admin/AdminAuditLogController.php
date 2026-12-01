<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use Illuminate\View\View;

class AdminAuditLogController extends Controller
{
    public function index(): View
    {
        $logs = AdminAuditLog::with('actor')
            ->latest()
            ->paginate(25);

        return view('admin.audit_logs.index', compact('logs'));
    }
}
