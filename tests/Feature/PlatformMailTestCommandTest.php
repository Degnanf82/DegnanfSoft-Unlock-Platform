<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PlatformMailTestCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_mail_test_command_does_not_send_without_operator_confirmation(): void
    {
        Mail::fake();

        $this->artisan('platform:mail:test', ['recipient' => 'operator@example.test'])
            ->expectsConfirmation('Send a test email to operator@example.test using the configured mail transport?', 'no')
            ->assertExitCode(1);

        Mail::assertNothingOutgoing();
    }
}
