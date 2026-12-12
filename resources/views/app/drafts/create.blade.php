@extends('layouts.app', ['title' => __('New draft')])
@section('content')
<x-page-header :title="__('New draft')" :back="route('drafts.index')"/>
<form method="POST" action="{{ route('drafts.store') }}" class="card card-pad mx-auto max-w-2xl space-y-4">
    @csrf
    <div>
        <label class="label">{{ __('Template') }} <span class="text-red-600">*</span></label>
        <div class="grid gap-2 sm:grid-cols-2">
            @foreach ($templates as $t)
                <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-line p-3 has-[:checked]:border-primary has-[:checked]:bg-primary-soft">
                    <input type="radio" name="draft_template_id" value="{{ $t->id }}" @checked((int) old('draft_template_id', request('template')) === $t->id || ($loop->first && ! request('template') && ! old('draft_template_id'))) required>
                    <span>{{ $t->name }} @unless ($t->chamber_id)<span class="badge badge-gray">{{ __('Built-in') }}</span>@endunless</span>
                </label>
            @endforeach
        </div>
        @error('draft_template_id')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <x-case-select :case="$case" :label="__('Fill from case (optional)')"/>
    <button class="btn-primary w-full">{{ __('Make draft') }}</button>
</form>
@endsection
