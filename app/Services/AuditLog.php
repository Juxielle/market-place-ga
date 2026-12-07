<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class AuditLog
{
    public function record(int $actor, string $action, string $subject, int $id, array $details): void
    {
        DB::table('audit_logs')->insert([
            'actor_id' => $actor,
            'action' => $action,
            'subject_type' => $subject,
            'subject_id' => $id,
            'details' => json_encode($details, JSON_THROW_ON_ERROR),
        ]);
    }
}
