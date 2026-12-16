<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function __invoke(): View
    {
        $logs = AuditLog::with(['actor', 'school'])->latest('created_at')->paginate(30);

        return view('super-admin.audit', compact('logs'));
    }
}
