<?php

namespace App\Services;

use App\Models\AuditEvent;

class AuditLogger
{
    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function record(string $action, object|string $entity, ?array $before = null, ?array $after = null): AuditEvent
    {
        $entityType = is_string($entity) ? $entity : $entity::class;
        $entityId = is_string($entity) ? null : ($entity->getKey() ?? null);

        return AuditEvent::create([
            'actor_id' => auth()->id(),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'before' => $before,
            'after' => $after,
        ]);
    }
}
