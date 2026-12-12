<?php

namespace App\Http\Requests;

use App\Support\Tenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HearingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPerm('hearings.manage');
    }

    public function rules(): array
    {
        return [
            'legal_case_id' => [$this->isMethod('post') ? 'required' : 'nullable', Rule::exists('legal_cases', 'id')->where('chamber_id', Tenant::id())->whereNull('deleted_at')],
            'hearing_date' => ['required', 'date'],
            'hearing_time' => ['nullable', 'date_format:H:i'],
            'purpose' => ['nullable', 'string', 'max:200'],
        ];
    }
}
