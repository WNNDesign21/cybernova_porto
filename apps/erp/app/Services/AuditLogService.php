<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditLogService
{
    /**
     * Log a data mutation.
     *
     * @param string $action e.g., 'CREATE', 'UPDATE', 'DELETE'
     * @param string $table
     * @param array|null $oldData
     * @param array|null $newData
     * @return void
     */
    public function log(string $action, string $table, ?array $oldData = null, ?array $newData = null): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => Auth::id(),
            'action' => $action,
            'target_table' => $table,
            'old_json' => $oldData ? json_encode($oldData) : null,
            'new_json' => $newData ? json_encode($newData) : null,
            'ip' => Request::ip() ?? '127.0.0.1',
            'timestamp' => now(),
        ]);
    }
}
