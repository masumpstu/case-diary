<div class="card card-pad flex flex-col {{ ($highlight ?? false) ? 'ring-2 ring-primary' : '' }}">
    <p class="font-heading text-lg font-bold">{{ app()->getLocale() === 'en' && $plan->name_en ? $plan->name_en : $plan->name }}</p>
    <p class="mt-1"><span class="stat-num">{{ $plan->price > 0 ? money($plan->price) : __('Free') }}</span>
        <span class="text-muted text-sm">/ {{ $plan->type === 'yearly' ? __('year') : ($plan->type === 'trial' ? __(':days days', ['days' => num($plan->duration_days)]) : __('month')) }}</span></p>
    <ul class="text-sm mt-3 space-y-1.5 flex-1">
        <li class="flex gap-2"><x-icon name="check" class="size-4 text-primary mt-1"/> {{ $plan->max_cases ? __(':n cases', ['n' => num($plan->max_cases)]) : __('Unlimited cases') }}</li>
        <li class="flex gap-2"><x-icon name="check" class="size-4 text-primary mt-1"/> {{ $plan->max_storage_mb ? __(':n MB document storage', ['n' => num($plan->max_storage_mb)]) : __('Unlimited storage') }}</li>
        <li class="flex gap-2"><x-icon name="check" class="size-4 text-primary mt-1"/> {{ $plan->max_users ? __(':n team members', ['n' => num($plan->max_users)]) : __('Unlimited team members') }}</li>
        <li class="flex gap-2"><x-icon name="check" class="size-4 text-primary mt-1"/> {{ __(':n SMS included', ['n' => num($plan->sms_credits)]) }}</li>
        @if ($plan->description)<li class="text-muted pt-1">{{ $plan->description }}</li>@endif
    </ul>
    {{ $slot ?? '' }}
</div>
