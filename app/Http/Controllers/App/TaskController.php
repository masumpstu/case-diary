<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\User;
use App\Notifications\SimpleNotice;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('filter', 'open');
        $tasks = Task::with('assignee', 'creator', 'legalCase')
            ->when($filter === 'open', fn ($q) => $q->where('is_done', false))
            ->when($filter === 'done', fn ($q) => $q->where('is_done', true))
            ->when($filter === 'mine', fn ($q) => $q->where('assigned_to', $request->user()->id)->where('is_done', false))
            ->orderBy('is_done')->orderByRaw('due_date is null')->orderBy('due_date')->latest('id')
            ->paginate(30)->withQueryString();
        $team = User::where('chamber_id', Tenant::id())->where('is_active', true)->orderBy('name')->get();

        return view('app.tasks', compact('tasks', 'team', 'filter'));
    }

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:3000'],
            'due_date' => ['nullable', 'date'],
            'priority' => ['nullable', Rule::in(['low', 'normal', 'high'])],
            'assigned_to' => ['nullable', Rule::exists('users', 'id')->where('chamber_id', Tenant::id())],
            'legal_case_id' => ['nullable', Rule::exists('legal_cases', 'id')->where('chamber_id', Tenant::id())],
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $task = Task::create($data + ['created_by' => $request->user()->id, 'priority' => $data['priority'] ?? 'normal']);
        if ($task->assigned_to && $task->assigned_to !== $request->user()->id) {
            $task->assignee->notify(new SimpleNotice(__('New task assigned'), $task->title, route('tasks.index', ['filter' => 'mine']), true));
        }

        return back()->with('success', __('Task saved.'));
    }

    public function update(Request $request, Task $task)
    {
        abort_unless($request->user()->hasPerm('tasks.manage') || $task->assigned_to === $request->user()->id, 403);
        $task->update($request->validate($this->rules()));

        return back()->with('success', __('Task updated.'));
    }

    public function toggle(Request $request, Task $task)
    {
        abort_unless($request->user()->hasPerm('tasks.manage') || $task->assigned_to === $request->user()->id, 403);
        $task->update(['is_done' => ! $task->is_done, 'done_at' => $task->is_done ? null : now()]);

        return back();
    }

    public function destroy(Task $task)
    {
        $task->delete();

        return back()->with('success', __('Deleted.'));
    }
}
