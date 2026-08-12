<?php

namespace App\Services;

use App\Models\AdminActivityLog;
use Illuminate\Http\Request;

class ActivityLogger
{
    /**
     * Log an admin activity record into the database.
     *
     * @param  array<string, mixed>|null  $details
     */
    public static function log(
        string $action,
        ?string $entityType = null,
        ?int $entityId = null,
        ?array $details = null,
        ?Request $request = null
    ): AdminActivityLog {
        $req = $request ?? request();

        return AdminActivityLog::create([
            'user_id' => session('user_id'),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'ip_address' => $req ? $req->ip() : null,
            'user_agent' => $req ? $req->userAgent() : null,
            'details' => $details,
        ]);
    }
}
