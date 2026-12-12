<?php

namespace App\Http\Requests;

use App\Models\LegalCase;
use App\Support\Tenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPerm('cases.manage');
    }

    public function rules(): array
    {
        $tenant = Tenant::id();

        return [
            'client_id' => ['nullable', Rule::exists('clients', 'id')->where('chamber_id', $tenant)->whereNull('deleted_at')],
            'case_no' => ['required', 'string', 'max:100'],
            'case_type' => ['nullable', 'string', 'max:100'],
            'section_law' => ['nullable', 'string', 'max:250'],
            'court_id' => ['nullable', Rule::exists('courts', 'id')->where(fn ($q) => $q->whereNull('chamber_id')->orWhere('chamber_id', $tenant))],
            'court_name' => ['nullable', 'string', 'max:250'],
            'client_side' => ['nullable', Rule::in(array_keys(LegalCase::SIDES))],
            'first_party' => ['nullable', 'string', 'max:250'],
            'second_party' => ['nullable', 'string', 'max:250'],
            'opposite_lawyer' => ['nullable', 'string', 'max:150'],
            'opposite_lawyer_phone' => ['nullable', 'string', 'max:30'],
            'filing_date' => ['nullable', 'date'],
            'status' => ['required', Rule::in(array_keys(LegalCase::STATUSES))],
            'agreed_fee' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'assigned_to' => ['nullable', Rule::exists('users', 'id')->where('chamber_id', $tenant)],
            'description' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'first_hearing_date' => ['nullable', 'date'],
            'first_hearing_purpose' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function payload(): array
    {
        $data = collect($this->validated())->except(['first_hearing_date', 'first_hearing_purpose'])->all();
        $data['agreed_fee'] = $data['agreed_fee'] ?? 0;
        if (! empty($data['court_id']) && empty($data['court_name'])) {
            $data['court_name'] = \App\Models\Court::find($data['court_id'])?->label();
        }

        return $data;
    }
}
