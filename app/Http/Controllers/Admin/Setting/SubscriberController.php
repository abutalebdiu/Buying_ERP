<?php

namespace App\Http\Controllers\Admin\Setting;


use Illuminate\Http\Request;
use App\Models\Setting\Subscriber;
use App\Http\Controllers\Controller;

class SubscriberController extends Controller
{
    use \App\Traits\AjaxTable;

    /**
     * Lookup table: ajax, search and pagination only.
     *
     * No PDF/Excel and no date range — this table has neither a business date
     * column nor the row count to make either worth the routes and permissions.
     * Say the word and both are four lines away.
     */
    /** Header text => column for click-to-sort (App\Lib\ListSort); this list has no export map to derive them from. */
    protected function sortableColumns(): array
    {
        return [
            'Email' => 'email',
            'Subscribe At' => 'created_at',
        ];
    }

    public function index(Request $request)
    {
        $query = Subscriber::query()
            ->latest();

        $this->applySearch($request, $query, ['email']);

        $data['subscribers'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.subscriber.inc.table', $data)) {
            return $response;
        }

        return view('admin.subscriber.index', $data);
    }


    public function sendEmailForm()
    {
        return view('admin.subscriber.send_email');
    }

    public function remove($id)
    {
        $subscriber = Subscriber::findOrFail($id);
        $subscriber->delete();

        $notify[] = ['success', 'Subscriber deleted successfully'];
        return back()->withNotify($notify);
    }

    public function sendEmail(Request $request)
    {
        $request->validate([
            'subject' => 'required',
            'body' => 'required',
        ]);
        $subscribers = Subscriber::cursor();
        foreach ($subscribers as $subscriber) {
            $receiverName = explode('@', $subscriber->email)[0];
            $user = [
                'username' => $subscriber->email,
                'email' => $subscriber->email,
                'fullname' => $receiverName,
            ];
            notify($user, 'DEFAULT', [
                'subject' => $request->subject,
                'message' => $request->body,
            ], ['email']);
        }
        $notify[] = ['success', 'Email will be send to all subscribers'];
        return back()->withNotify($notify);
    }
}
