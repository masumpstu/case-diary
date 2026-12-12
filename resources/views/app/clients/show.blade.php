@extends('layouts.app', ['title' => $client->name])
@section('content')
@php $u = auth()->user(); @endphp
<x-page-header :title="$client->name" :subtitle="$client->father_name ? __('Father/Husband').': '.$client->father_name : null" :back="route('clients.index')">
    <x-slot:actions>
        @if ($u->hasPerm('clients.manage'))<a href="{{ route('clients.edit', $client) }}" class="btn-outline btn-sm"><x-icon name="edit" class="size-4"/> {{ __('Edit') }}</a><x-delete-button :action="route('clients.destroy', $client)"/>@endif
    </x-slot:actions>
</x-page-header>
<div class="grid lg:grid-cols-3 gap-4">
    <section class="card card-pad h-fit">
        <div class="flex items-center gap-3 mb-3">
            @if ($client->photo)<img src="{{ public_upload_url($client->photo) }}" class="size-16 rounded-full object-cover" alt="">@else<span class="grid place-items-center size-16 rounded-full bg-secondary/15 text-secondary font-bold text-2xl">{{ mb_substr($client->name, 0, 1) }}</span>@endif
            <div><p class="font-heading text-lg font-bold">{{ $client->name }}</p><p class="text-muted">{{ num($client->mobile) }}</p></div>
        </div>
        <div class="flex gap-2 flex-wrap mb-3">
            <a href="tel:{{ $client->mobile }}" class="btn-outline btn-sm"><x-icon name="phone" class="size-4"/> {{ __('Call') }}</a>
            @if ($wa = \App\Services\Messaging\MessageService::waLink($client->whatsappNumber(), ''))<a href="{{ $wa }}" target="_blank" class="btn-wa btn-sm"><x-icon name="whatsapp" class="size-4"/> WhatsApp</a>@endif
        </div>
        <dl class="text-sm space-y-2">
            @if ($client->nid)<div><dt class="text-muted">{{ __('NID') }}</dt><dd>{{ num($client->nid) }}</dd></div>@endif
            @if ($client->email)<div><dt class="text-muted">{{ __('Email') }}</dt><dd>{{ $client->email }}</dd></div>@endif
            @if ($client->address)<div><dt class="text-muted">{{ __('Address') }}</dt><dd class="whitespace-pre-line">{{ $client->address }}</dd></div>@endif
            @if ($client->notes)<div><dt class="text-muted">{{ __('Notes') }}</dt><dd class="whitespace-pre-line">{{ $client->notes }}</dd></div>@endif
        </dl>
        <div class="flex flex-wrap gap-1.5 mt-3">
            <span class="{{ $client->sms_enabled ? 'badge-green' : 'badge-gray' }}">SMS {{ $client->sms_enabled ? __('on') : __('off') }}</span>
            <span class="{{ $client->whatsapp_enabled ? 'badge-green' : 'badge-gray' }}">WhatsApp {{ $client->whatsapp_enabled ? __('on') : __('off') }}</span>
            <span class="{{ $client->portal_enabled ? 'badge-green' : 'badge-gray' }}">{{ __('Portal') }} {{ $client->portal_enabled ? __('on') : __('off') }}</span>
        </div>
        @if ($u->hasPerm('accounts.view'))
        <div class="grid grid-cols-3 gap-2 mt-4 text-center">
            <div class="rounded-xl bg-surface-2 p-2"><p class="text-xs text-muted">{{ __('Fee') }}</p><p class="font-bold text-sm">{{ money($fee) }}</p></div>
            <div class="rounded-xl bg-surface-2 p-2"><p class="text-xs text-muted">{{ __('Paid') }}</p><p class="font-bold text-sm text-emerald-700 dark:text-emerald-400">{{ money($paid) }}</p></div>
            <div class="rounded-xl bg-surface-2 p-2"><p class="text-xs text-muted">{{ __('Due') }}</p><p class="font-bold text-sm text-red-700 dark:text-red-400">{{ money(max(0, $fee - $paid)) }}</p></div>
        </div>
        @endif
    </section>
    <div class="lg:col-span-2 space-y-4">
        <section class="card card-pad">
            <div class="flex items-center justify-between mb-2"><h2 class="card-title">{{ __('Cases') }} ({{ num($client->cases->count()) }})</h2>@if ($u->hasPerm('cases.manage'))<a href="{{ route('cases.create', ['client_id' => $client->id]) }}" class="btn-primary btn-sm"><x-icon name="plus" class="size-4"/> {{ __('New case') }}</a>@endif</div>
            @forelse ($client->cases as $case)
                <a href="{{ route('cases.show', $case) }}" class="flex items-center justify-between gap-2 py-2.5 border-b border-line last:border-0 hover:text-primary">
                    <span class="min-w-0"><span class="block font-semibold">{{ $case->case_no }} <span class="text-xs text-muted font-normal">{{ $case->case_type }}</span></span><span class="block text-sm text-muted truncate">{{ $case->courtLabel() }}</span></span>
                    <span class="text-right shrink-0"><x-case-status :status="$case->status"/>@if ($case->next_hearing_date)<span class="block text-xs text-muted mt-1">{{ bdate($case->next_hearing_date) }}</span>@endif</span>
                </a>
            @empty
                <p class="text-sm text-muted">{{ __('No cases yet.') }}</p>
            @endforelse
        </section>
        @if ($u->hasPerm('accounts.view') && $payments->count())
        <section class="card card-pad">
            <h2 class="card-title mb-2">{{ __('Payments') }}</h2>
            <div class="table-wrap"><table class="tbl"><tbody>
                @foreach ($payments as $p)<tr><td>{{ bdate($p->paid_at) }}</td><td>{{ $p->legalCase?->case_no }}</td><td class="text-right font-semibold">{{ money($p->amount) }}</td><td class="text-right"><a href="{{ route('payments.receipt', $p) }}" target="_blank" class="link text-sm">{{ $p->receipt_no }}</a></td></tr>@endforeach
            </tbody></table></div>
        </section>
        @endif
        @if ($documents->count())
        <section class="card card-pad">
            <h2 class="card-title mb-2">{{ __('Documents') }}</h2>
            <div class="grid sm:grid-cols-2 gap-3">@foreach ($documents as $doc) @include('app.documents.card', ['document' => $doc]) @endforeach</div>
        </section>
        @endif
        <section class="card card-pad">
            <h2 class="card-title mb-2">{{ __('Messages') }}</h2>
            @forelse ($messages as $m) @include('app.messages.row', ['m' => $m]) @empty <p class="text-sm text-muted">{{ __('No messages yet.') }}</p> @endforelse
            @if ($u->hasPerm('messages.send'))
            <form method="POST" action="{{ route('messages.send') }}" class="grid gap-2 mt-3 sm:grid-cols-[1fr_auto_auto] items-end">@csrf
                <input type="hidden" name="client_id" value="{{ $client->id }}">
                <textarea name="message" rows="2" class="input" placeholder="{{ __('Write a message…') }}" required maxlength="1000"></textarea>
                <select name="channel" class="input"><option value="sms">SMS</option><option value="whatsapp">WhatsApp</option></select>
                <button class="btn-primary"><x-icon name="send" class="size-4"/></button>
            </form>
            @endif
        </section>
    </div>
</div>
@endsection
