@extends('layouts.guest')
@section('nav')
    <a href="{{ route('login') }}" class="btn-outline btn-sm">{{ __('Log in') }}</a>
@endsection
@section('content')
<section class="relative overflow-hidden">
    @if ($site['header_image'])<div class="absolute inset-0 opacity-15" style="background:url('{{ public_upload_url($site['header_image']) }}') center/cover"></div>@endif
    <div class="relative max-w-6xl mx-auto px-4 py-12 md:py-20 grid md:grid-cols-2 gap-10 items-center">
        <div>
            <span class="badge-amber mb-3">{{ __('Made for Bangladeshi lawyers') }}</span>
            <h1 class="font-heading text-3xl md:text-5xl font-bold leading-snug">{{ $site['tagline'] }}</h1>
            <p class="text-muted mt-4 text-lg">{{ __('Cases, hearings, clients, documents and fees in one place. Clients get SMS and WhatsApp reminders before every hearing.') }}</p>
            <div class="flex flex-wrap gap-3 mt-6">
                @if (setting('site.registration_open', true))<a href="{{ route('register') }}" class="btn-primary text-lg px-6">{{ __('Start free trial') }}</a>@endif
                <a href="{{ route('login') }}" class="btn-outline text-lg px-6">{{ __('Log in') }}</a>
                <a href="{{ route('portal.login') }}" class="btn-ghost">{{ __('Client portal') }}</a>
            </div>
        </div>
        <div class="card p-5 rotate-1">
            <p class="text-sm text-muted">{{ __("Today's hearings") }}</p>
            @foreach ([['দেওয়ানী ১২৩/২০২৬', 'যুগ্ম জেলা জজ ১ম আদালত, ঢাকা', 'সাক্ষ্য'], ['সি.আর ৪৫৬/২০২৬', 'চীফ জুডিসিয়াল ম্যাজিস্ট্রেট আদালত, ঢাকা', 'হাজিরা'], ['ফৌজদারী আপিল ৭৮/২০২৫', 'মহানগর দায়রা জজ আদালত, ঢাকা', 'শুনানি']] as [$no, $court, $purpose])
                <div class="flex items-start gap-3 py-3 border-b border-line last:border-0">
                    <span class="grid place-items-center size-10 rounded-xl bg-primary/10 text-primary"><x-icon name="gavel"/></span>
                    <div><p class="font-semibold">{{ $no }}</p><p class="text-sm text-muted">{{ $court }} · {{ $purpose }}</p></div>
                </div>
            @endforeach
            <div class="mt-3 rounded-xl bg-[#25D366]/10 text-sm p-3"><x-icon name="whatsapp" class="size-4 inline text-[#25D366]"/> {{ __('Reminder sent to the client 3 days and 1 day before') }}</div>
        </div>
    </div>
</section>
<section class="max-w-6xl mx-auto px-4 py-10">
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach ([
            ['gavel', __('Hearing diary'), __('Today, tomorrow and pending updates. Saving a result creates the next date automatically.')],
            ['message', __('SMS & WhatsApp reminders'), __('Bangla templates sent automatically before each hearing and after each result.')],
            ['camera', __('Scan documents'), __('Use the phone camera, crop, enhance, combine into PDF and search with Bangla OCR.')],
            ['building', __('Every court in Bangladesh'), __('Search by Bangla or English, or browse by division and district.')],
            ['money', __('Fees & receipts'), __('Agreed fees, payments, dues and printable receipts.')],
            ['file', __('Draft templates'), __('Okalatnama, hazira and time petitions filled in from case data.')],
            ['users', __('Team & client portal'), __('Juniors, munshi and accountant with their own access. Clients see their cases with an OTP.')],
            ['shield', __('Safe and private'), __('Two-step login, private document links and daily backups.')],
        ] as [$icon, $title, $text])
            <div class="card card-pad"><span class="grid place-items-center size-11 rounded-xl bg-secondary/10 text-secondary mb-3"><x-icon :name="$icon"/></span><p class="font-heading font-bold">{{ $title }}</p><p class="text-sm text-muted mt-1">{{ $text }}</p></div>
        @endforeach
    </div>
</section>
@if ($plans->count())
<section class="max-w-6xl mx-auto px-4 py-10">
    <h2 class="page-title text-center mb-6">{{ __('Packages') }}</h2>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach ($plans as $plan)
            @component('partials.plan-card', ['plan' => $plan, 'highlight' => $plan->type === 'yearly'])
                @if (setting('site.registration_open', true))<a href="{{ route('register') }}" class="btn-primary mt-4">{{ __('Get started') }}</a>@endif
            @endcomponent
        @endforeach
    </div>
</section>
@endif
@endsection
