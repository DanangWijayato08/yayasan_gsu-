<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);

        $query = AuditLog::with('user:id,name,email')->latest('created_at');

        if ($type = $request->string('auditable_type')->toString()) {
            $query->where('auditable_type', $type);
        }

        if ($action = $request->string('action')->toString()) {
            $query->where('action', $action);
        }

        return response()->json($query->paginate($perPage), 200);
    }
}
