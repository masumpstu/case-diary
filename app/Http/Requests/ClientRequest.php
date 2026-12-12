<?php

namespace App\Http\Requests;

use App\Rules\BdMobile;
use Illuminate\Foundation\Http\FormRequest;

class ClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPerm('clients.manage');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'father_name' => ['nullable', 'string', 'max:150'],
            'mobile' => ['required', 'string', 'max:20', new BdMobile],
            'whatsapp' => ['nullable', 'string', 'max:20', new BdMobile],
            'nid' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
            'address' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'sms_enabled' => ['nullable', 'boolean'],
            'whatsapp_enabled' => ['nullable', 'boolean'],
            'portal_enabled' => ['nullable', 'boolean'],
        ];
    }

    public function payload(): array
    {
        $data = collect($this->validated())->except('photo')->all();
        $data['mobile'] = \App\Support\Bangla::localMobile($data['mobile']);
        $data['whatsapp'] = ! empty($data['whatsapp']) ? \App\Support\Bangla::localMobile($data['whatsapp']) : null;
        foreach (['sms_enabled', 'whatsapp_enabled', 'portal_enabled'] as $flag) {
            $data[$flag] = $this->boolean($flag);
        }

        return $data;
    }
}
