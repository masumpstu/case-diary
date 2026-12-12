<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MessageLog;
use App\Rules\BdMobile;
use App\Services\Messaging\SmsGateway;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MessagingController extends Controller
{
    public function edit()
    {
        $sms = (array) Settings::get('sms_gateway', []);
        if (empty($sms['webhook_token'])) {
            $sms['webhook_token'] = Str::random(32);
            Settings::set('sms_gateway', $sms);
        }

        return view('admin.messaging', [
            'sms' => $sms,
            'wa' => (array) Settings::get('whatsapp', []),
            'presets' => SmsGateway::PRESETS,
            'demoOtp' => (bool) Settings::get('portal_demo_otp', false),
        ]);
    }

    public function updateSms(Request $request)
    {
        $data = $request->validate([
            'provider' => ['nullable', Rule::in(array_keys(SmsGateway::PRESETS))],
            'method' => ['required', Rule::in(['GET', 'POST', 'POST_JSON'])],
            'url' => ['nullable', 'url', 'max:500'],
            'params' => ['nullable', 'string', 'max:2000'],
            'headers' => ['nullable', 'string', 'max:1000'],
            'api_key' => ['nullable', 'string', 'max:500'],
            'sender_id' => ['nullable', 'string', 'max:50'],
            'success_keyword' => ['nullable', 'string', 'max:100'],
            'id_path' => ['nullable', 'string', 'max:100'],
        ]);
        $existing = (array) Settings::get('sms_gateway', []);
        if (($data['api_key'] ?? '') === '' && ! empty($existing['api_key'])) {
            $data['api_key'] = $existing['api_key'];
        }
        Settings::set([
            'sms_gateway' => array_merge($existing, $data, ['enabled' => $request->boolean('enabled')]),
            'portal_demo_otp' => $request->boolean('portal_demo_otp'),
        ]);

        return back()->with('success', __('SMS gateway saved.'));
    }

    public function updateWhatsapp(Request $request)
    {
        $data = $request->validate([
            'phone_number_id' => ['nullable', 'string', 'max:60'],
            'access_token' => ['nullable', 'string', 'max:1000'],
            'template_name' => ['nullable', 'string', 'max:100'],
            'templates.reminder_before' => ['nullable', 'string', 'max:100'],
            'templates.reminder_day' => ['nullable', 'string', 'max:100'],
            'templates.result' => ['nullable', 'string', 'max:100'],
            'language' => ['nullable', 'string', 'max:10'],
            'param_order' => ['nullable', 'string', 'max:200'],
            'api_version' => ['nullable', 'string', 'max:10'],
            'verify_token' => ['nullable', 'string', 'max:100'],
            'app_secret' => ['nullable', 'string', 'max:200'],
        ]);
        $existing = (array) Settings::get('whatsapp', []);
        foreach (['access_token', 'app_secret'] as $secret) {
            if (($data[$secret] ?? '') === '' && ! empty($existing[$secret])) {
                $data[$secret] = $existing[$secret];
            }
        }
        Settings::set('whatsapp', array_merge($existing, $data));

        return back()->with('success', __('WhatsApp settings saved.'));
    }

    public function test(Request $request)
    {
        $request->validate(['to' => ['required', new BdMobile]]);
        $result = SmsGateway::forChamber(null)->send($request->input('to'), __('Test message from :name', ['name' => Settings::get('site.name', 'Case Diary')]));

        return back()->with($result['ok'] ? 'success' : 'error', $result['ok'] ? __('Test SMS sent.') : __('Sending failed').': '.$result['error'].' '.mb_substr($result['response'], 0, 200));
    }

    public function logs(Request $request)
    {
        $logs = MessageLog::withoutGlobalScopes()->with('chamber')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->latest()->paginate(40)->withQueryString();

        return view('admin.message-logs', compact('logs'));
    }
}
