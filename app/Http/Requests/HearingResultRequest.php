<?php

namespace App\Http\Requests;

use App\Models\LegalCase;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HearingResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPerm('hearings.manage');
    }

    public function rules(): array
    {
        return [
            'result' => ['required', 'string', 'max:3000'],
            'next_date' => ['nullable', 'date', 'after_or_equal:'.$this->route('hearing')?->hearing_date?->toDateString()],
            'next_time' => ['nullable', 'date_format:H:i'],
            'next_purpose' => ['nullable', 'string', 'max:200'],
            'case_status' => ['nullable', Rule::in(array_keys(LegalCase::STATUSES))],
            'notify_client' => ['nullable', 'boolean'],
        ];
    }
}
