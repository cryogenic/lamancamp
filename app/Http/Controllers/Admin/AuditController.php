<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;

class AuditController extends Controller
{
    public function index()
    {
        $logs = AuditLog::with('actor')->latest()->take(150)->get();

        return view('admin.audits', compact('logs'));
    }
}
