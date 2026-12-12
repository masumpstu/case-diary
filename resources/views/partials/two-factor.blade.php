        <div class="card card-pad space-y-3">
            <h2 class="card-title flex items-center gap-2"><x-icon name="shield" class="size-5"/> {{ __('Two-factor login') }}</h2>
            @if ($user->hasTwoFactor())
                <p class="text-sm"><span class="badge badge-green">{{ __('On') }}</span> {{ __('You will be asked for a code from your authenticator app when you log in.') }}</p>
                @if (session('recovery_codes'))
                    <div class="rounded-xl bg-amber-50 p-3 text-sm text-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                        <p class="font-semibold">{{ __('Keep these recovery codes somewhere safe. Each works once if you lose your phone.') }}</p>
                        <div class="mt-2 grid grid-cols-2 gap-1 font-mono">@foreach (session('recovery_codes') as $code)<span>{{ $code }}</span>@endforeach</div>
                    </div>
                @endif
                <form method="POST" action="{{ route($prefix.'profile.2fa.disable') }}" class="flex flex-wrap items-end gap-2">
                    @csrf @method('DELETE')
                    <div class="flex-1"><x-field name="password" type="password" :label="__('Password to turn off')" required autocomplete="current-password"/></div>
                    <button class="btn-danger">{{ __('Turn off') }}</button>
                </form>
            @elseif ($qr)
                <p class="text-sm">{{ __('Scan this code with Google Authenticator or a similar app, then type the 6-digit code.') }}</p>
                <div class="w-fit rounded-xl bg-white p-2">{!! $qr !!}</div>
                <p class="break-all font-mono text-xs text-muted">{{ $user->two_factor_secret }}</p>
                <form method="POST" action="{{ route($prefix.'profile.2fa.confirm') }}" class="flex flex-wrap items-end gap-2">
                    @csrf
                    <div class="flex-1"><x-field name="code" :label="__('Code')" inputmode="numeric" autocomplete="one-time-code" required/></div>
                    <button class="btn-primary">{{ __('Confirm') }}</button>
                </form>
            @else
                <p class="text-sm">{{ __('Add a second step to your login using an authenticator app on your phone.') }}</p>
                <form method="POST" action="{{ route($prefix.'profile.2fa.enable') }}">@csrf<button class="btn-outline">{{ __('Turn on') }}</button></form>
            @endif
        </div>
