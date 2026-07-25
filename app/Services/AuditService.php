<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;

class AuditService
{
    public static function log(
        string $action,
        string $description,
        ?Model $subject = null,
        array $metadata = []
    ): void {
        try {
            AuditLog::create([
                'user_id'      => Auth::id(),
                'action'       => $action,
                'subject_type' => $subject ? get_class($subject) : null,
                'subject_id'   => $subject?->getKey(),
                'description'  => $description,
                'ip_address'   => Request::ip(),
                'user_agent'   => substr(Request::userAgent() ?? '', 0, 300),
                'metadata'     => $metadata ?: null,
            ]);
        } catch (\Throwable $e) {
            Log::error("AuditLog write failed [{$action}]: {$e->getMessage()}");
        }
    }
}
