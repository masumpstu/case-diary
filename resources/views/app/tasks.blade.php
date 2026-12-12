@extends('layouts.app', ['title' => __('Tasks')])
@section('content')
@php $u = auth()->user(); $canManage = $u->hasPerm('tasks.manage'); @endphp
<x-page-header :title="__('Tasks')" :subtitle="__('Work for you and your team')"/>
<div class="grid gap-4 lg:grid-cols-3">
    <div class="space-y-3 lg:col-span-2">
        <div class="flex flex-wrap gap-2">
            @foreach (['open' => __('Open'), 'mine' => __('Mine'), 'done' => __('Done'), 'all' => __('All')] as $k => $label)
                <a href="?filter={{ $k }}" class="chip {{ $filter === $k ? 'chip-active' : '' }}">{{ $label }}</a>
            @endforeach
        </div>
        @forelse ($tasks as $task)
            <div class="card flex items-start gap-3 p-3" x-data="{ edit: false }">
                <form method="POST" action="{{ route('tasks.toggle', $task) }}">@csrf
                    <button class="mt-0.5 grid size-6 place-items-center rounded-full border-2 {{ $task->is_done ? 'border-green-600 bg-green-600 text-white' : 'border-line' }}" aria-label="{{ __('Mark done') }}">@if ($task->is_done)<x-icon name="check" class="size-4"/>@endif</button>
                </form>
                <div class="min-w-0 flex-1">
                    <div class="font-semibold {{ $task->is_done ? 'text-muted line-through' : '' }}">{{ $task->title }}</div>
                    @if ($task->description)<div class="text-sm text-muted whitespace-pre-line">{{ $task->description }}</div>@endif
                    <div class="mt-1 flex flex-wrap items-center gap-1.5 text-xs">
                        @if ($task->due_date)<span class="badge {{ ! $task->is_done && $task->due_date->isPast() && ! $task->due_date->isToday() ? 'badge-red' : 'badge-gray' }}"><x-icon name="clock" class="size-3"/> {{ bdate($task->due_date) }}</span>@endif
                        @if ($task->priority === 'high')<span class="badge badge-red">{{ __('High') }}</span>@elseif ($task->priority === 'low')<span class="badge badge-gray">{{ __('Low') }}</span>@endif
                        @if ($task->assignee)<span class="badge badge-blue">{{ $task->assignee->name }}</span>@endif
                        @if ($task->legalCase)<a href="{{ route('cases.show', $task->legalCase) }}" class="badge badge-purple">{{ $task->legalCase->case_no }}</a>@endif
                    </div>
                    @if ($canManage)
                    <form x-show="edit" x-cloak method="POST" action="{{ route('tasks.update', $task) }}" class="mt-3 grid gap-2 sm:grid-cols-2">
                        @csrf @method('PUT')
                        <input name="title" value="{{ $task->title }}" class="input sm:col-span-2" required>
                        <textarea name="description" class="input sm:col-span-2" rows="2">{{ $task->description }}</textarea>
                        <input type="date" name="due_date" value="{{ $task->due_date?->toDateString() }}" class="input">
                        <select name="priority" class="input">@foreach (['low' => __('Low'), 'normal' => __('Normal'), 'high' => __('High')] as $k => $l)<option value="{{ $k }}" @selected($task->priority === $k)>{{ $l }}</option>@endforeach</select>
                        <select name="assigned_to" class="input sm:col-span-2"><option value="">{{ __('Not assigned') }}</option>@foreach ($team as $m)<option value="{{ $m->id }}" @selected($task->assigned_to === $m->id)>{{ $m->name }}</option>@endforeach</select>
                        <input type="hidden" name="legal_case_id" value="{{ $task->legal_case_id }}">
                        <button class="btn-primary btn-sm">{{ __('Save') }}</button>
                    </form>
                    @endif
                </div>
                @if ($canManage)
                <div class="flex shrink-0 gap-1">
                    <button type="button" class="btn-ghost btn-sm" @click="edit = !edit" aria-label="{{ __('Edit') }}"><x-icon name="edit" class="size-4"/></button>
                    <x-delete-button :action="route('tasks.destroy', $task)"/>
                </div>
                @endif
            </div>
        @empty
            <div class="card"><x-empty icon="check-circle" :text="__('No tasks here.')"/></div>
        @endforelse
        {{ $tasks->links() }}
    </div>
    @if ($canManage)
    <form method="POST" action="{{ route('tasks.store') }}" class="card card-pad h-fit space-y-3">
        @csrf
        <h2 class="card-title">{{ __('New task') }}</h2>
        <x-field name="title" :label="__('Task')" required/>
        <x-field name="description" type="textarea" :label="__('Details')" rows="3"/>
        <x-field name="due_date" type="date" :label="__('Due date')"/>
        <x-field name="priority" type="select" :label="__('Priority')" :options="['low' => __('Low'), 'normal' => __('Normal'), 'high' => __('High')]" value="normal"/>
        <x-field name="assigned_to" type="select" :label="__('Assign to')" :options="$team->pluck('name', 'id')->all()" :empty="__('Not assigned')"/>
        <x-case-select :label="__('Case (optional)')"/>
        <button class="btn-primary w-full">{{ __('Add task') }}</button>
    </form>
    @endif
</div>
@endsection
