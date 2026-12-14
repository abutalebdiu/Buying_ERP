<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;

/**
 * The one mail the Send Mail screen sends (FUN-01).
 *
 * Not `ShouldQueue`: SendEmailJob is already the queued unit, and queueing each message again
 * from inside it hid every failure. The subject comes from the message itself — it used to
 * read `$this->history`, which was never set — and the sender from the chosen domain
 * configuration instead of a placeholder address.
 *
 * @param array{subject?:string,message_body?:string,title?:string|null} $message
 * @param list<string> $attachments paths on the `local` disk
 */
class EmailTemplate extends Mailable
{
    public array $payload;

    public function __construct(array $message, protected ?string $fromAddress = null, protected ?string $fromName = null, protected array $attachmentPaths = [])
    {
        $this->payload = $message;
    }

    public function build()
    {
        if ($this->fromAddress) {
            $this->from($this->fromAddress, $this->fromName ?: null);
        }

        $this->subject((string) ($this->payload['subject'] ?? ''))
            ->view('emails.template', ['data' => $this->payload]);

        foreach ($this->attachmentPaths as $path) {
            $this->attach(Attachment::fromStorageDisk('local', $path));
        }

        return $this;
    }
}
