<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;
use App\Jobs\ProcessEventJob;

class QueueTest extends TestCase
{
    use RefreshDatabase;

    public function test_process_event_job_dispatches_successfully(): void
    {
        Queue::fake();

        ProcessEventJob::dispatch('user.created', [
            'user' => ['id' => 1, 'name' => 'Test User'],
            'correlation_id' => 'test-correlation-id'
        ]);

        Queue::assertPushed(ProcessEventJob::class);
    }

    public function test_process_event_job_handles_different_event_types(): void
    {
        $job = new ProcessEventJob('user.created', [
            'user' => ['id' => 1, 'name' => 'Test User'],
            'correlation_id' => 'test-correlation-id'
        ]);

        $this->assertInstanceOf(ProcessEventJob::class, $job);
        $this->assertEquals('user.created', $job->eventType);
    }
}