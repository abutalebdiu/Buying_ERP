<?php

namespace App\Jobs;

use App\Mail\EmailTemplate;
use App\Models\Mail\History;
use App\Traits\MailConfigTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sends one Send Mail history row to every address on it (FUN-01).
 *
 * No `sleep(90)` between messages: with QUEUE_CONNECTION=sync that ran inside the web request
 * and held it for 90 seconds per recipient. Each recipient is tried on its own, so one bad
 * address no longer stops the rest, and the row records how many went and how many did not.
 */
class SendEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, MailConfigTrait;

    public $history_id;

    public $tries = 1;

    public $timeout = 600;

    public function __construct($history_id)
    {
        $this->history_id = $history_id;
    }

    public function handle()
    {
        $history = History::find($this->history_id);

        if (!$history) {
            Log::info("No history found with id: " . $this->history_id);
            return;
        }

        @set_time_limit(300);

        $recipients = json_decode((string) $history->email, true);
        $recipients = is_array($recipients) ? array_values(array_filter($recipients)) : [];

        $mailer = $this->registerMailer($history->domain);

        if (!$mailer || !$recipients) {
            $history->forceFill(['status' => History::FAILED, 'sent_count' => 0, 'failed_count' => count($recipients)])->save();
            Log::error('Send Mail #' . $history->id . ': ' . (!$mailer ? 'the sender domain has no usable settings' : 'no recipients'));
            return;
        }

        $config = $this->mailConfig($history->domain);
        $files  = json_decode((string) $history->attachment, true);
        $files  = is_array($files) ? $files : [];

        $history->forceFill(['status' => History::SENDING])->save();

        $sent = $failed = 0;

        foreach ($recipients as $email) {
            try {
                Mail::mailer($mailer)->to(trim($email))->send(new EmailTemplate([
                    'subject'      => (string) $history->subject,
                    'message_body' => (string) $history->message,
                ], $config['from']['address'] ?? null, $config['from']['name'] ?? null, $files));
                $sent++;
            } catch (\Throwable $e) {
                $failed++;
                Log::error('Send Mail #' . $history->id . ' to ' . $email . ': ' . $e->getMessage());
            }
        }

        $history->forceFill([
            'status'       => $sent > 0 ? History::COMPLETED : History::FAILED,
            'sent_count'   => $sent,
            'failed_count' => $failed,
        ])->save();
    }
}
