<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class PlatformMailTestCommand extends Command
{
    protected $signature = 'platform:mail:test {recipient : Email address to receive the test message}';

    protected $description = 'Send a simple test email after explicit operator confirmation';

    public function handle(): int
    {
        $recipient = (string) $this->argument('recipient');

        if (! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            $this->error('A valid recipient email address is required.');

            return self::INVALID;
        }

        if (! $this->confirm('Send a test email to '.$recipient.' using the configured mail transport?')) {
            $this->warn('No email was sent.');

            return self::FAILURE;
        }

        try {
            Mail::raw(
                'This is a test message from DegnanfSoft Unlock Platform. No account, device or payment data is included.',
                function ($message) use ($recipient): void {
                    $message->to($recipient)->subject('DegnanfSoft Unlock Platform mail test');
                },
            );
        } catch (Throwable $exception) {
            report($exception);
            $this->error('The test email could not be sent. Check the mail transport configuration and application logs.');

            return self::FAILURE;
        }

        $this->info('The test email was handed to the configured mail transport.');

        return self::SUCCESS;
    }
}
