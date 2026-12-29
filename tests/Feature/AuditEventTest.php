<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditEventTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_events_are_appendable_with_structured_metadata(): void
    {
        $event = AuditEvent::query()->create([
            'event_key' => 'platform.bootstrap.completed',
            'metadata' => ['source' => 'automated-test'],
            'occurred_at' => now(),
        ]);

        $this->assertDatabaseHas('audit_events', [
            'id' => $event->id,
            'event_key' => 'platform.bootstrap.completed',
        ]);

        $this->assertSame('automated-test', $event->fresh()->metadata['source']);
    }
}
