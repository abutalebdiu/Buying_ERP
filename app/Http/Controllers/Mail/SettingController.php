<?php

namespace App\Http\Controllers\Mail;

use App\Http\Controllers\Controller;

use App\Models\Mail\DomainConfig;
use App\Models\Mail\SmsConfig;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function sms()
    {
        $data['providers'] = SmsConfig::get();
        return view('mail_vendor.setting.sms.index', $data);
    }

    public function email()
    {
        $data['providers'] = DomainConfig::get();
        return view('mail_vendor.setting.email.index', $data);
    }

    public function createEmail()
    {
        return view('mail_vendor.setting.email.create');
    }

    public function storeEmail(Request $request)
    {
        $request->validate([
            "title"     => "required|string|max:191",
            "domain"    => "required|string|max:191",
            "mail"      => "required|string|max:191",
            "host"      => "required|string|max:191",
            "port"      => "required|string|max:191",
            "user_name"       => "required|string|max:191",
            "password"        => "required|string|max:191",
            "encryption"      => "required|string|max:191",
            "address"         => "required|string|max:191",
            "status"          => "required"
        ]);

        $config = $request->except(['_token', 'title', 'domain', 'status']);
        $domain_config = new DomainConfig();
        $domain_config->title = $request->title;
        $domain_config->domain = $request->domain;
        $domain_config->config = json_encode($config);
        $domain_config->status = $request->status;
        $domain_config->save();

        return redirect()->route('admin.setting.email')->with(['success' => __('Setting update successful')]);
    }


    public function editSms($id){
        $sms = SmsConfig::findOrFail($id);
        $data['sms'] = $sms;

        return view('mail_vendor.setting.sms.edit', $data);
    }

    public function smsUpdate(Request $request, $id){

        $request->validate([
            "name"      =>  "required|string|max:191",
            "status"    =>  "required"
        ]);

        // sms_configs has no `config` column. The previous version packed every
        // posted field into JSON and assigned it to $smsConfig->config, which
        // Eloquent then tried to write to a column that does not exist.
        $request->validate([
            'url'      => 'nullable|url|max:255',
            'appkey'   => 'nullable|string|max:255',
            'senderid' => 'nullable|string|max:255',
            'email'    => 'nullable|email|max:255',
            'status'   => 'required|in:Active,Inactive',
        ]);

        $smsConfig           = SmsConfig::findOrFail($id);
        $smsConfig->name     = $request->name;
        $smsConfig->url      = $request->url;
        $smsConfig->appkey   = $request->appkey;
        $smsConfig->senderid = $request->senderid;
        $smsConfig->email    = $request->email;
        $smsConfig->status   = $request->status;
        $smsConfig->save();

        return redirect()->route('admin.setting.sms')->with(['success' => __('Setting update successful')]);
    }

    public function editEmail($id){
        $email = DomainConfig::findOrFail($id);
        $data['email'] = $email;

        return view('mail_vendor.setting.email.edit', $data);
    }

    public function emailUpdate(Request $request, $id){

        $request->validate([
            "title"   =>  "required|string|max:191",
            "status"  =>  "required"
        ]);

        $config = [];

        foreach ($request->except(['_token', 'title', 'status']) as $key => $val) {
            $config[$key] = $val;
        }

        $emailConfig = DomainConfig::findOrFail($id);
        $emailConfig->title = $request->title;
        $emailConfig->config = json_encode($config);
        $emailConfig->status = $request->status;
        $emailConfig->save();

        return redirect()->route('admin.setting.email')->with(['success' => __('Setting update successful')]);
    }
}
