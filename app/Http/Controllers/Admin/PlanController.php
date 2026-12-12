<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PlanController extends Controller
{
    public function index()
    {
        return view('admin.plans.index', ['plans' => Plan::withCount('chambers')->orderBy('sort')->get()]);
    }

    public function create()
    {
        return view('admin.plans.form', ['plan' => new Plan(['type' => 'monthly', 'duration_days' => 30, 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $plan = Plan::create($this->validated($request));
        $this->syncTrial($plan);

        return redirect()->route('admin.plans.index')->with('success', __('Package saved.'));
    }

    public function edit(Plan $plan)
    {
        return view('admin.plans.form', compact('plan'));
    }

    public function update(Request $request, Plan $plan)
    {
        $plan->update($this->validated($request));
        $this->syncTrial($plan);

        return redirect()->route('admin.plans.index')->with('success', __('Package saved.'));
    }

    public function destroy(Plan $plan)
    {
        if ($plan->chambers()->exists()) {
            return back()->with('error', __('This package is in use. Deactivate it instead.'));
        }
        $plan->delete();

        return back()->with('success', __('Deleted.'));
    }

    protected function syncTrial(Plan $plan): void
    {
        if ($plan->is_default_trial) {
            Plan::where('id', '!=', $plan->id)->update(['is_default_trial' => false]);
        }
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'name_en' => ['nullable', 'string', 'max:100'],
            'type' => ['required', Rule::in(['trial', 'monthly', 'yearly'])],
            'price' => ['required', 'numeric', 'min:0'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:3700'],
            'max_cases' => ['nullable', 'integer', 'min:1'],
            'max_storage_mb' => ['nullable', 'integer', 'min:1'],
            'max_users' => ['nullable', 'integer', 'min:1'],
            'sms_credits' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort' => ['nullable', 'integer'],
        ]);

        return $data + ['is_active' => $request->boolean('is_active'), 'is_default_trial' => $request->boolean('is_default_trial'), 'sort' => $data['sort'] ?? 0];
    }
}
