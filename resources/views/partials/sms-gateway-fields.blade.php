{{-- expects $gw (array of saved values) and $presets --}}
<div x-data="{ presets: @js($presets), provider: @js($gw['provider'] ?? 'custom'), method: @js($gw['method'] ?? 'GET'), url: @js($gw['url'] ?? ''), params: @js($gw['params'] ?? ''), success: @js($gw['success_keyword'] ?? ''),
        pick() { const p = this.presets[this.provider]; if (!p) return; this.method = p.method; this.url = p.url; this.params = p.params; this.success = p.success_keyword || ''; } }" class="grid gap-3 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label class="label">{{ __('SMS company') }}</label>
        <select name="provider" class="input" x-model="provider" @change="pick()">
            <option value="custom">{{ __('Other (custom HTTP API)') }}</option>
            @foreach ($presets as $key => $p)<option value="{{ $key }}">{{ $p['label'] }}</option>@endforeach
        </select>
        <p class="hint">{{ __('Choosing a company fills the address and fields for you. You only need your API key and sender ID.') }}</p>
    </div>
    <div>
        <label class="label">{{ __('API key / token') }}</label>
        <input type="password" name="api_key" class="input" autocomplete="new-password" placeholder="{{ ! empty($gw['api_key']) ? __('Saved. Leave blank to keep it.') : '' }}">
    </div>
    <div>
        <label class="label">{{ __('Sender ID / masking') }}</label>
        <input name="sender_id" class="input" value="{{ $gw['sender_id'] ?? '' }}">
    </div>
    <details class="sm:col-span-2 rounded-xl border border-line p-3" @if (($gw['provider'] ?? 'custom') === 'custom') open @endif>
        <summary class="cursor-pointer font-semibold">{{ __('Advanced (API address and fields)') }}</summary>
        <div class="mt-3 grid gap-3 sm:grid-cols-3">
            <div><label class="label">{{ __('Method') }}</label>
                <select name="method" class="input" x-model="method"><option value="GET">GET</option><option value="POST">POST (form)</option><option value="POST_JSON">POST (JSON)</option></select></div>
            <div class="sm:col-span-2"><label class="label">{{ __('API URL') }}</label><input name="url" class="input" x-model="url" placeholder="https://"></div>
            <div class="sm:col-span-2"><label class="label">{{ __('Fields (one per line, name=value)') }}</label><textarea name="params" class="input font-mono text-sm" rows="5" x-model="params"></textarea>
                <p class="hint">{{ __('Use {api_key}, {sender_id}, {number}, {message}, {uid} where the values should go.') }}</p></div>
            <div><label class="label">{{ __('Headers (one per line)') }}</label><textarea name="headers" class="input font-mono text-sm" rows="5" placeholder="Authorization: Bearer {api_key}">{{ $gw['headers'] ?? '' }}</textarea></div>
            <div class="sm:col-span-3"><label class="label">{{ __('Success text in reply') }}</label><input name="success_keyword" class="input" x-model="success"><p class="hint">{{ __('If the gateway reply contains this text, the SMS is marked sent.') }}</p></div>
        </div>
    </details>
</div>
