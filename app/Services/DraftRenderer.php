<?php

namespace App\Services;

use App\Models\LegalCase;
use App\Models\User;
use App\Support\Bangla;
use App\Support\Tenant;

class DraftRenderer
{
    public const PLACEHOLDERS = [
        '{court}' => 'Court name',
        '{district}' => 'District',
        '{case_no}' => 'Case number',
        '{case_type}' => 'Case type',
        '{section}' => 'Section / law',
        '{first_party}' => 'First party (plaintiff/petitioner)',
        '{second_party}' => 'Second party (defendant/respondent)',
        '{client_name}' => 'Client name',
        '{client_father}' => "Client's father's name",
        '{client_address}' => 'Client address',
        '{client_mobile}' => 'Client mobile',
        '{client_side}' => 'Client side',
        '{next_date}' => 'Next hearing date',
        '{filing_date}' => 'Filing date',
        '{lawyer_name}' => 'Lawyer name',
        '{chamber_name}' => 'Chamber name',
        '{chamber_address}' => 'Chamber address',
        '{bar_association}' => 'Bar association',
        '{today}' => "Today's date",
    ];

    public function render(string $body, ?LegalCase $case, ?User $user): string
    {
        $chamber = Tenant::get();
        $owner = $chamber?->owner;
        $e = fn ($v) => e((string) $v);
        $map = [
            '{court}' => $e($case?->courtLabel()),
            '{district}' => $e($case?->court?->district),
            '{case_no}' => $e($case?->case_no),
            '{case_type}' => $e($case?->case_type),
            '{section}' => $e($case?->section_law),
            '{first_party}' => $e($case?->first_party),
            '{second_party}' => $e($case?->second_party),
            '{client_name}' => $e($case?->client?->name),
            '{client_father}' => $e($case?->client?->father_name),
            '{client_address}' => $e($case?->client?->address),
            '{client_mobile}' => $e(Bangla::num((string) $case?->client?->mobile)),
            '{client_side}' => $e($case?->sideLabel()),
            '{next_date}' => $e($case?->next_hearing_date ? Bangla::date($case->next_hearing_date, false, false) : '..................'),
            '{filing_date}' => $e($case?->filing_date ? Bangla::date($case->filing_date, false, false) : ''),
            '{lawyer_name}' => $e($owner?->name ?? $user?->name),
            '{chamber_name}' => $e($chamber?->name),
            '{chamber_address}' => $e($chamber?->address),
            '{bar_association}' => $e($chamber?->bar_association),
            '{today}' => $e(Bangla::date(today(), false, false)),
        ];
        foreach ($map as $k => $v) {
            if ($v === '') {
                $map[$k] = '..................';
            }
        }

        return $this->clean(strtr($body, $map));
    }

    /** Allow only simple formatting tags in drafts. */
    public function clean(string $html): string
    {
        $html = preg_replace('#<(script|style|iframe|object|embed)[^>]*>.*?</\1>#is', '', $html);
        $html = strip_tags($html, '<p><br><b><strong><i><em><u><h1><h2><h3><h4><ul><ol><li><table><thead><tbody><tr><td><th><div><span><hr><center>');
        $html = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);
        $html = preg_replace('/javascript:/i', '', $html);

        return $html;
    }
}
