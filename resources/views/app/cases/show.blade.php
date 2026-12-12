@extends('layouts.app', ['title' => $case->case_no])
@section('content')
@php
    $u = auth()->user();
    $paid = $case->payments->sum('amount');
    $due = max(0, (float) $case->agreed_fee - $paid);
    $tab = request('tab', 'overview');
@endphp
<x-page-header :title="$case->case_no" :subtitle="trim(($case->case_type ?? '').' · '.$case->courtLabel(), ' ·')" :back="route('cases.index')">
    <x-slot:actions>
        <x-case-status :status="$case->status"/>
        @if ($u->hasPerm('cases.manage'))<a href="{{ route('cases.edit', $case) }}" class="btn-outline btn-sm"><x-icon name="edit" class="size-4"/> {{ __('Edit') }}</a>@endif
        @if ($u->hasPerm('cases.delete'))<x-delete-button :action="route('cases.destroy', $case)"/>@endif
    </x-slot:actions>
</x-page-header>

<div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
    <div class="card card-pad"><p class="text-xs text-muted">{{ __('Next date') }}</p><p class="font-heading font-bold text-lg">{{ $case->next_hearing_date ? bdate($case->next_hearing_date) : '—' }}</p></div>
    <div class="card card-pad"><p class="text-xs text-muted">{{ __('Hearings') }}</p><p class="font-heading font-bold text-lg">{{ num($case->hearings->count()) }}</p></div>
    @if ($u->hasPerm('accounts.view'))
    <div class="card card-pad"><p class="text-xs text-muted">{{ __('Paid') }}</p><p class="font-heading font-bold text-lg text-emerald-700 dark:text-emerald-400">{{ money($paid) }}</p></div>
    <div class="card card-pad"><p class="text-xs text-muted">{{ __('Due') }}</p><p class="font-heading font-bold text-lg {{ $due > 0 ? 'text-red-700 dark:text-red-400' : '' }}">{{ money($due) }}</p></div>
    @endif
</div>

<div x-data="{ tab: '{{ $tab }}' }">
    <div class="tabs mb-4">
        @foreach (['overview' => __('Overview'), 'hearings' => __('Hearings'), 'timeline' => __('Timeline'), 'documents' => __('Documents'), 'accounts' => __('Fees'), 'messages' => __('Messages'), 'drafts' => __('Drafts')] as $key => $label)
            @if (($key !== 'accounts' || $u->hasPerm('accounts.view')) && ($key !== 'documents' || $u->hasPerm('documents.view')))
                <button type="button" @click="tab='{{ $key }}'" class="tab" :class="tab==='{{ $key }}' && 'tab-active'">{{ $label }}</button>
            @endif
        @endforeach
    </div>

    {{-- Overview --}}
    <div x-show="tab==='overview'" class="grid lg:grid-cols-3 gap-4">
        <section class="card card-pad lg:col-span-2">
            <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
                <div><dt class="text-muted">{{ __('Court') }}</dt><dd class="font-semibold">{{ $case->courtLabel() ?: '—' }}</dd></div>
                <div><dt class="text-muted">{{ __('Section / law') }}</dt><dd class="font-semibold">{{ $case->section_law ?: '—' }}</dd></div>
                <div><dt class="text-muted">{{ __('First party') }}</dt><dd class="font-semibold">{{ $case->first_party ?: '—' }}</dd></div>
                <div><dt class="text-muted">{{ __('Second party') }}</dt><dd class="font-semibold">{{ $case->second_party ?: '—' }}</dd></div>
                <div><dt class="text-muted">{{ __('Client is the') }}</dt><dd class="font-semibold">{{ $case->sideLabel() ?: '—' }}</dd></div>
                <div><dt class="text-muted">{{ __('Filing date') }}</dt><dd class="font-semibold">{{ $case->filing_date ? bdate($case->filing_date) : '—' }}</dd></div>
                <div><dt class="text-muted">{{ __('Opposite lawyer') }}</dt><dd class="font-semibold">{{ $case->opposite_lawyer ?: '—' }} @if ($case->opposite_lawyer_phone)<a href="tel:{{ $case->opposite_lawyer_phone }}" class="link">{{ num($case->opposite_lawyer_phone) }}</a>@endif</dd></div>
                <div><dt class="text-muted">{{ __('Assigned to') }}</dt><dd class="font-semibold">{{ $case->assignee?->name ?: '—' }}</dd></div>
                @if ($case->description)<div class="sm:col-span-2"><dt class="text-muted">{{ __('Case summary') }}</dt><dd class="whitespace-pre-line">{{ $case->description }}</dd></div>@endif
                @if ($case->notes)<div class="sm:col-span-2"><dt class="text-muted">{{ __('Private notes') }}</dt><dd class="whitespace-pre-line">{{ $case->notes }}</dd></div>@endif
            </dl>
        </section>
        <section class="card card-pad h-fit">
            <h2 class="card-title mb-2">{{ __('Client') }}</h2>
            @if ($client = $case->client)
                <a href="{{ route('clients.show', $client) }}" class="flex items-center gap-3 mb-3">
                    @if ($client->photo)<img src="{{ public_upload_url($client->photo) }}" class="size-12 rounded-full object-cover" alt="">@else<span class="grid place-items-center size-12 rounded-full bg-secondary/15 text-secondary font-bold text-lg">{{ mb_substr($client->name, 0, 1) }}</span>@endif
                    <span><span class="block font-semibold">{{ $client->name }}</span><span class="block text-sm text-muted">{{ num($client->mobile) }}</span></span>
                </a>
                <div class="flex gap-2 flex-wrap">
                    <a href="tel:{{ $client->mobile }}" class="btn-outline btn-sm"><x-icon name="phone" class="size-4"/> {{ __('Call') }}</a>
                    @if ($wa = \App\Services\Messaging\MessageService::waLink($client->whatsappNumber(), ''))<a href="{{ $wa }}" target="_blank" class="btn-wa btn-sm"><x-icon name="whatsapp" class="size-4"/> WhatsApp</a>@endif
                </div>
            @else
                <p class="text-sm text-muted">{{ __('No client linked.') }}</p>
            @endif
        </section>
    </div>

    {{-- Hearings --}}
    <div x-show="tab==='hearings'" x-cloak>
        <div class="flex justify-end mb-2">@if ($u->hasPerm('hearings.manage'))<a href="{{ route('hearings.create', ['case_id' => $case->id]) }}" class="btn-primary btn-sm"><x-icon name="plus" class="size-4"/> {{ __('Add hearing') }}</a>@endif</div>
        <div class="card card-pad">
            @forelse ($case->hearings->sortByDesc('hearing_date') as $hearing)
                @php $hearing->setRelation('legalCase', $case); @endphp
                <div class="relative">
                    @include('partials.hearing-row')
                    @if ($u->hasPerm('hearings.manage'))<a href="{{ route('hearings.edit', $hearing) }}" class="absolute right-0 bottom-2 text-xs link no-print">{{ __('Edit') }}</a>@endif
                </div>
            @empty
                <x-empty icon="gavel" :text="__('No hearings yet.')"/>
            @endforelse
        </div>
    </div>

    {{-- Timeline --}}
    <div x-show="tab==='timeline'" x-cloak class="grid lg:grid-cols-3 gap-4">
        <section class="card card-pad lg:col-span-2">
            <ol class="relative border-l-2 border-line ml-2">
                @forelse ($case->events->sortByDesc(fn ($e) => ($e->event_date?->format('Ymd') ?? '').$e->id) as $event)
                    <li class="ml-5 pb-5">
                        <span class="absolute -left-[9px] mt-1.5 size-4 rounded-full border-2 border-surface {{ ['hearing' => 'bg-sky-500', 'result' => 'bg-emerald-500', 'status' => 'bg-violet-500', 'document' => 'bg-amber-500', 'payment' => 'bg-secondary'][$event->type] ?? 'bg-primary' }}"></span>
                        <p class="text-xs text-muted">{{ $event->event_date ? bdate($event->event_date) : bdate($event->created_at) }} @if ($event->user) · {{ $event->user->name }}@endif</p>
                        <p class="font-semibold">{{ $event->title }}</p>
                        @if ($event->body)<p class="text-sm whitespace-pre-line text-muted">{{ $event->body }}</p>@endif
                    </li>
                @empty
                    <li class="ml-5 text-muted text-sm">{{ __('No timeline entries yet.') }}</li>
                @endforelse
            </ol>
        </section>
        @if ($u->hasPerm('cases.manage'))
        <form method="POST" action="{{ route('cases.notes.store', $case) }}" class="card card-pad grid gap-3 h-fit">@csrf
            <h2 class="card-title">{{ __('Add to timeline') }}</h2>
            <x-field name="title" :label="__('Title')" required/>
            <x-field name="body" type="textarea" :label="__('Details')"/>
            <x-field name="event_date" type="date" :label="__('Date')" :value="today()"/>
            <button class="btn-primary">{{ __('Add') }}</button>
        </form>
        @endif
    </div>

    {{-- Documents --}}
    @if ($u->hasPerm('documents.view'))
    <div x-show="tab==='documents'" x-cloak>
        @if ($u->hasPerm('documents.manage'))
        <div class="flex gap-2 justify-end mb-2">
            <a href="{{ route('documents.scan', ['case_id' => $case->id]) }}" class="btn-primary btn-sm"><x-icon name="camera" class="size-4"/> {{ __('Scan') }}</a>
            <a href="{{ route('documents.index', ['case_id' => $case->id]) }}" class="btn-outline btn-sm"><x-icon name="upload" class="size-4"/> {{ __('Upload') }}</a>
        </div>
        @endif
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @forelse ($case->documents as $doc)
                @include('app.documents.card', ['document' => $doc])
            @empty
                <div class="card sm:col-span-2 lg:col-span-3"><x-empty icon="folder" :text="__('No documents for this case.')"/></div>
            @endforelse
        </div>
    </div>
    @endif

    {{-- Accounts --}}
    @if ($u->hasPerm('accounts.view'))
    <div x-show="tab==='accounts'" x-cloak class="grid lg:grid-cols-3 gap-4">
        <section class="card card-pad lg:col-span-2">
            <div class="flex items-center justify-between mb-2"><h2 class="card-title">{{ __('Payments') }}</h2><span class="text-sm">{{ __('Agreed fee') }}: <b>{{ money($case->agreed_fee) }}</b></span></div>
            <div class="table-wrap"><table class="tbl">
                <thead><tr><th>{{ __('Receipt') }}</th><th>{{ __('Date') }}</th><th>{{ __('Method') }}</th><th class="text-right">{{ __('Amount') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($case->payments->sortByDesc('paid_at') as $p)
                    <tr><td>{{ $p->receipt_no }}</td><td>{{ bdate($p->paid_at) }}</td><td>{{ __(\App\Models\Payment::METHODS[$p->method] ?? $p->method) }}</td><td class="text-right font-semibold">{{ money($p->amount) }}</td>
                        <td class="text-right whitespace-nowrap"><a href="{{ route('payments.receipt', $p) }}" target="_blank" class="btn-ghost btn-sm"><x-icon name="printer" class="size-4"/></a>@if ($u->hasPerm('accounts.manage'))<x-delete-button :action="route('payments.destroy', $p)"/>@endif</td></tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-6">{{ __('No payments yet.') }}</td></tr>
                @endforelse
                </tbody>
            </table></div>
            @if ($case->expenses->count())
                <h3 class="font-semibold mt-5 mb-1">{{ __('Expenses') }}</h3>
                <ul class="text-sm divide-y divide-line">@foreach ($case->expenses as $e)<li class="flex justify-between py-1.5"><span>{{ bdate($e->spent_at) }} · {{ __(\App\Models\Expense::CATEGORIES[$e->category] ?? $e->category) }} @if ($e->note)<span class="text-muted">— {{ $e->note }}</span>@endif</span><span>{{ money($e->amount) }}</span></li>@endforeach</ul>
            @endif
        </section>
        @if ($u->hasPerm('accounts.manage'))
        <form method="POST" action="{{ route('payments.store') }}" class="card card-pad grid gap-3 h-fit">@csrf
            <h2 class="card-title">{{ __('Receive payment') }}</h2>
            <input type="hidden" name="legal_case_id" value="{{ $case->id }}">
            <x-field name="amount" type="number" step="0.01" min="1" :label="__('Amount (৳)')" :value="$due ?: null" required/>
            <x-field name="method" type="select" :label="__('Method')" :options="collect(\App\Models\Payment::METHODS)->map(fn ($l) => __($l))->all()" value="cash"/>
            <x-field name="paid_at" type="date" :label="__('Date')" :value="today()" required/>
            <x-field name="note" :label="__('Note')"/>
            <button class="btn-primary">{{ __('Save & create receipt') }}</button>
        </form>
        @endif
    </div>
    @endif

    {{-- Messages --}}
    <div x-show="tab==='messages'" x-cloak class="grid lg:grid-cols-3 gap-4">
        <section class="card card-pad lg:col-span-2">
            <h2 class="card-title mb-2">{{ __('Message log') }}</h2>
            @forelse ($messages as $m)
                @include('app.messages.row', ['m' => $m])
            @empty
                <p class="text-sm text-muted">{{ __('No messages yet.') }}</p>
            @endforelse
        </section>
        @if ($case->client && $u->hasPerm('messages.send'))
        <form method="POST" action="{{ route('messages.send') }}" class="card card-pad grid gap-3 h-fit" x-data="{ msg: '' }">@csrf
            <h2 class="card-title">{{ __('Message the client') }}</h2>
            <input type="hidden" name="client_id" value="{{ $case->client_id }}">
            <input type="hidden" name="legal_case_id" value="{{ $case->id }}">
            <x-field name="channel" type="select" :label="__('Send by')" :options="['sms' => 'SMS', 'whatsapp' => 'WhatsApp']" value="sms"/>
            <div><label class="label">{{ __('Message') }}</label><textarea name="message" x-model="msg" rows="4" class="input" required maxlength="1000"></textarea><p class="hint"><span x-text="window.cdNum(msg.length)"></span> {{ __('characters') }} · <span x-text="window.cdNum(window.smsSegments(msg))"></span> SMS</p></div>
            <button class="btn-primary"><x-icon name="send" class="size-4"/> {{ __('Send') }}</button>
        </form>
        @endif
    </div>

    {{-- Drafts --}}
    <div x-show="tab==='drafts'" x-cloak class="grid lg:grid-cols-3 gap-4">
        <section class="card card-pad lg:col-span-2">
            <h2 class="card-title mb-2">{{ __('Drafts for this case') }}</h2>
            @forelse ($drafts as $d)
                <div class="flex items-center justify-between py-2 border-b border-line last:border-0"><a href="{{ route('drafts.edit', $d) }}" class="font-semibold hover:text-primary">{{ $d->title }}</a><span class="flex gap-1"><a href="{{ route('drafts.print', $d) }}" target="_blank" class="btn-ghost btn-sm"><x-icon name="printer" class="size-4"/></a><a href="{{ route('drafts.pdf', $d) }}" class="btn-ghost btn-sm">PDF</a></span></div>
            @empty
                <p class="text-sm text-muted">{{ __('No drafts yet.') }}</p>
            @endforelse
        </section>
        @if ($u->hasPerm('drafts.manage'))
        <form method="POST" action="{{ route('drafts.store') }}" class="card card-pad grid gap-3 h-fit">@csrf
            <h2 class="card-title">{{ __('Make a draft') }}</h2>
            <input type="hidden" name="legal_case_id" value="{{ $case->id }}">
            <x-field name="draft_template_id" type="select" :label="__('Template')" :options="$templates->pluck('name', 'id')->all()" required/>
            <button class="btn-primary">{{ __('Fill in from this case') }}</button>
        </form>
        @endif
    </div>
</div>
@endsection
