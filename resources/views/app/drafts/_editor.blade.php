{{-- Rich text editor. expects $name, $value --}}
<div x-data="richEditor(@js($value ?? ''))" class="rounded-card border border-line bg-surface">
    <div class="no-print sticky top-14 z-10 flex flex-wrap gap-1 border-b border-line bg-surface-2 p-1.5">
        @foreach ([['bold', 'B', 'font-bold'], ['italic', 'I', 'italic'], ['underline', 'U', 'underline']] as [$cmd, $txt, $cls])
            <button type="button" class="btn-ghost btn-sm {{ $cls }}" @mousedown.prevent @click="exec('{{ $cmd }}')">{{ $txt }}</button>
        @endforeach
        <button type="button" class="btn-ghost btn-sm" @mousedown.prevent @click="exec('formatBlock', 'h2')">H</button>
        <button type="button" class="btn-ghost btn-sm" @mousedown.prevent @click="exec('formatBlock', 'p')">¶</button>
        <button type="button" class="btn-ghost btn-sm" @mousedown.prevent @click="exec('insertOrderedList')">1.</button>
        <button type="button" class="btn-ghost btn-sm" @mousedown.prevent @click="exec('insertUnorderedList')">•</button>
        <button type="button" class="btn-ghost btn-sm" @mousedown.prevent @click="exec('justifyLeft')">⟸</button>
        <button type="button" class="btn-ghost btn-sm" @mousedown.prevent @click="exec('justifyCenter')">⇔</button>
        <button type="button" class="btn-ghost btn-sm" @mousedown.prevent @click="exec('justifyRight')">⟹</button>
        <button type="button" class="btn-ghost btn-sm" @mousedown.prevent @click="exec('justifyFull')">☰</button>
        <button type="button" class="btn-ghost btn-sm" @mousedown.prevent @click="exec('undo')">↶</button>
        <button type="button" class="btn-ghost btn-sm" @mousedown.prevent @click="exec('redo')">↷</button>
    </div>
    <div x-ref="area" contenteditable="true" class="prose-draft min-h-[60vh] p-4 outline-none sm:p-8" @input="sync()" @blur="sync()"></div>
    <textarea name="{{ $name }}" x-ref="input" class="hidden"></textarea>
</div>
