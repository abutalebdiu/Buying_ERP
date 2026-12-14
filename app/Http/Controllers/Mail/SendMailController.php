<?php

namespace App\Http\Controllers\Mail;

use App\Http\Controllers\Controller;

use App\Jobs\SendEmailJob;
use App\Models\Mail\DomainConfig;
use App\Models\Mail\History;
use App\Models\User;
use App\Traits\FileUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SendMailController extends Controller
{
    use FileUpload;

    /**
     * Messages one request may send. With QUEUE_CONNECTION=sync the job runs inside the web
     * request, and an SMTP hand-off takes about a second per recipient. Raise it only once a
     * real queue worker is running.
     */
    public const MAX_RECIPIENTS = 100;

    public function index()
    {
        $data['domainconfigs'] = DomainConfig::get();
        return view('mail_vendor.mail.send', $data);
    }


    public function indexsendmail()
    {
        $data['domainconfigs'] = DomainConfig::get();
        return view('mail_vendor.mail.groupmailsend', $data);
    }


    public function store(Request $request)
    {
        $request->validate([
            "domain" => "required|exists:domain_configs,id",
            "email_address" => "required|string",
            "subject" => "required|string|max:255",
            "message" => "required|string",
            "attachment" => "nullable|array|max:5",
            "attachment.*" => "file|max:5120",
        ]);

        $email_lists = array_values(array_unique(array_filter(array_map('trim', preg_split('/[,;\s]+/', (string) $request->input('email_address'))))));

        foreach ($email_lists as $email) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return back()->withInput()->with('error', 'Invalid email address(es) provided.');
            }
        }

        if (!$email_lists) {
            return back()->withInput()->with('error', 'Enter at least one email address.');
        }

        return $this->send($request, $email_lists, null);
    }

    public function sendGroupMail(Request $request)
    {
        $request->validate([
            "domain" => "required|exists:domain_configs,id",
            "receiver" => "required|in:buyer,supplier",
            "subject" => "required|string|max:255",
            "message" => "required|string",
            "attachment" => "nullable|array|max:5",
            "attachment.*" => "file|max:5120",
        ]);

        // the same two kinds of contact the SMS screens use: users.type is customer or supplier
        $email_lists = User::where('type', $request->receiver === 'buyer' ? 'customer' : 'supplier')
            ->active()->whereNotNull('email')->pluck('email')
            ->map(fn ($e) => trim($e))
            ->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))
            ->unique()->values()->all();

        if (!$email_lists) {
            return back()->withInput()->with('error', 'No active ' . $request->receiver . ' has an email address.');
        }

        return $this->send($request, $email_lists, $request->receiver);
    }

    protected function send(Request $request, array $email_lists, ?string $receiver)
    {
        if (count($email_lists) > self::MAX_RECIPIENTS) {
            return back()->withInput()->with('error', 'That is ' . count($email_lists) . ' recipients; one send is limited to '
                . self::MAX_RECIPIENTS . ' until a queue worker is set up.');
        }

        $history = $this->historySave($request, $email_lists, $receiver);

        if (!$history) {
            return back()->withInput()->with('error', 'Mail send fail. Please try again or later');
        }

        SendEmailJob::dispatch($history->id);

        $history->refresh();

        // With the sync queue the job has already run; with a real one it is waiting.
        if ($history->status == History::COMPLETED) {
            $msg = $history->sent_count . ' email(s) sent' . ($history->failed_count ? ', ' . $history->failed_count . ' failed (see the log)' : '') . '.';
            return back()->with($history->failed_count ? 'error' : 'success', $msg);
        }

        if ($history->status == History::FAILED) {
            return back()->with('error', 'No email could be sent. Check the sender settings and the log.');
        }

        return back()->with('success', 'Mail queued; it will be sent shortly.');
    }

    protected function attachFile($request)
    {
        $stored = [];

        foreach ((array) $request->file('attachment', []) as $attach) {
            $stored[] = $this->fileUpload($attach);
        }

        return $stored;
    }


    public function historySave($request, $email_lists = null, ?string $receiver = null)
    {
        $files = [];

        try {
            $files = $this->attachFile($request);

            $history = new History();
            $history->type = 'email';
            $history->subject = $request->subject;
            $history->message = $request->message;
            $history->email = json_encode($email_lists);
            $history->domain = $request->domain;
            $history->code = $receiver;           // buyer / supplier for a group send
            $history->attachment = json_encode($files);
            $history->status = History::PENDING;
            $history->save();

            return $history;

        } catch (\Throwable $e) {
            // nothing refers to these files now
            foreach ($files as $f) {
                Storage::disk('local')->delete($f);
            }
            report($e);
            return false;
        }
    }

    public function mailhistory()
    {
        $data['mail_histories'] = History::where('type', 'email')->latest()->paginate();
        return view('mail_vendor.mail.history', $data);
    }
}
