<?php

namespace App\Support;

use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AuditLogger
{
    /**
     * Record an append-only audit entry for a domain subject.
     *
     * @param  array<string, mixed>  $properties
     */
    public function log(
        Model $subject,
        ?User $actor,
        string $action,
        array $properties = [],
        ?Request $request = null,
    ): AuditEvent {
        return AuditEvent::create([
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'actor_id' => $actor?->id,
            'action' => $action,
            'properties' => $properties,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent() !== null
                ? Str::limit($request->userAgent(), 255, '')
                : null,
        ]);
    }
}
