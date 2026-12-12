<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Rules\BdMobile;
use App\Services\Messaging\MessageService;
use App\Services\Messaging\SmsGateway;
use App\Support\Permissions;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function edit()
    {
        $chamber = Tenant::get();

        return view('app.settings', [
            'chamber' => $chamber,
            'templates' => collect(MessageService::DEFAULT_TEMPLATES)->mapWithKeys(fn ($v, $k) => [$k => MessageService::template($chamber, $k)]),
            'presets' => SmsGateway::PRESETS,
            'matrix' => Permissions::matrix(),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'name_en' => ['nullable', 'string', 'max:150'],
            'owner_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
            'address' => ['nullable', 'string', 'max:500'],
            'bar_association' => ['nullable', 'string', 'max:150'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ]);
        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')->store('chambers', 'public');
        } else {
            unset($data['logo']);
        }
        Tenant::get()->update($data);

        return back()->with('success', __('Chamber profile saved.'));
    }

    public function updateReminders(Request $request)
    {
        $data = $request->validate([
            'reminder_days_before' => ['required', 'integer', 'min:1', 'max:30'],
            'reminder_send_time' => ['required', 'date_format:H:i'],
        ]);
        Tenant::get()->putSettings($data + [
            'reminder_days_before' => (int) $data['reminder_days_before'],
            'reminder_one_day' => $request->boolean('reminder_one_day'),
            'sms_reminders' => $request->boolean('sms_reminders'),
            'whatsapp_reminders' => $request->boolean('whatsapp_reminders'),
            'result_message' => $request->boolean('result_message'),
        ]);

        return back()->with('success', __('Reminder settings saved.'));
    }

    public function updateTemplates(Request $request)
    {
        $data = $request->validate([
            'templates' => ['required', 'array'],
            'templates.*' => ['nullable', 'string', 'max:700'],
        ]);
        $templates = array_intersect_key($data['templates'], MessageService::DEFAULT_TEMPLATES);
        if ($request->boolean('reset')) {
            $templates = [];
        }
        Tenant::get()->putSettings(['templates' => $templates]);

        return back()->with('success', __('Message templates saved.'));
    }

    public function updateGateway(Request $request)
    {
        $data = $request->validate([
            'provider' => ['nullable', Rule::in(array_keys(SmsGateway::PRESETS))],
            'method' => ['nullable', Rule::in(['GET', 'POST', 'POST_JSON'])],
            'url' => ['nullable', 'url', 'max:500'],
            'params' => ['nullable', 'string', 'max:2000'],
            'headers' => ['nullable', 'string', 'max:1000'],
            'api_key' => ['nullable', 'string', 'max:500'],
            'sender_id' => ['nullable', 'string', 'max:50'],
            'success_keyword' => ['nullable', 'string', 'max:100'],
        ]);
        $chamber = Tenant::get();
        $existing = (array) $chamber->setting('sms_gateway', []);
        if (($data['api_key'] ?? '') === '' && ! empty($existing['api_key'])) {
            $data['api_key'] = $existing['api_key'];
        }
        $chamber->putSettings(['own_sms_gateway' => $request->boolean('own_sms_gateway'), 'sms_gateway' => $data + ['enabled' => true]]);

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
        ]);
        $chamber = Tenant::get();
        $existing = (array) $chamber->setting('whatsapp', []);
        if (($data['access_token'] ?? '') === '' && ! empty($existing['access_token'])) {
            $data['access_token'] = $existing['access_token'];
        }
        $chamber->putSettings(['whatsapp' => $data]);

        return back()->with('success', __('WhatsApp settings saved.'));
    }

    public function updatePermissions(Request $request)
    {
        $input = (array) $request->input('perm', []);
        $matrix = [];
        foreach (Permissions::ROLES as $role) {
            if ($role === 'owner') {
                continue;
            }
            $matrix[$role] = array_values(array_intersect(array_keys((array) ($input[$role] ?? [])), Permissions::PERMISSIONS));
        }
        Tenant::get()->putSettings(['permissions' => $matrix]);

        return back()->with('success', __('Permissions saved.'));
    }

    public function testSms(Request $request)
    {
        $request->validate(['to' => ['required', new BdMobile]]);
        $result = SmsGateway::forChamber(Tenant::get())->send($request->input('to'), __('Test message from :name', ['name' => Tenant::get()->name]));

        return back()->with($result['ok'] ? 'success' : 'error', $result['ok'] ? __('Test SMS sent.') : __('Sending failed').': '.$result['error'].' '.mb_substr($result['response'], 0, 200));
    }
}
