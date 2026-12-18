<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlatformPlanController extends Controller
{
    /**
     * Display all reusable plan templates.
     */
    public function index(): View
    {
        $plans = SubscriptionPlan::withCount('subscriptions')->orderBy('price')->get();

        return view('platform.plans.index', compact('plans'));
    }

    /**
     * Show form to create a new plan template.
     */
    public function create(): View
    {
        return view('platform.plans.create');
    }

    /**
     * Store a newly created plan template.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:100', 'alpha_dash', 'unique:subscription_plans,slug'],
            'description' => ['nullable', 'string', 'max:500'],
            'duration_type' => ['required', 'string', 'in:months,years,lifetime'],
            'duration_value' => ['nullable', 'required_unless:duration_type,lifetime', 'integer', 'min:1'],
            'price' => ['required', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'max:10'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        $validated['duration_value'] = $validated['duration_type'] === 'lifetime' ? null : (int) $validated['duration_value'];
        $validated['currency'] = $validated['currency'] ?? 'BDT';
        $validated['is_active'] = ! empty($validated['is_active']);

        $plan = SubscriptionPlan::create($validated);

        return redirect()->route('platform.plans.index')
            ->with('success', "Plan template \"{$plan->name}\" created successfully.");
    }

    /**
     * Show edit form for plan template.
     */
    public function edit(SubscriptionPlan $plan): View
    {
        return view('platform.plans.edit', compact('plan'));
    }

    /**
     * Update an existing plan template.
     */
    public function update(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('subscription_plans', 'slug')->ignore($plan->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'duration_type' => ['required', 'string', 'in:months,years,lifetime'],
            'duration_value' => ['nullable', 'required_unless:duration_type,lifetime', 'integer', 'min:1'],
            'price' => ['required', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'max:10'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['duration_value'] = $validated['duration_type'] === 'lifetime' ? null : (int) $validated['duration_value'];
        $validated['currency'] = $validated['currency'] ?? 'BDT';
        $validated['is_active'] = ! empty($validated['is_active']);

        $plan->update($validated);

        return redirect()->route('platform.plans.index')
            ->with('success', "Plan template \"{$plan->name}\" updated successfully.");
    }

    /**
     * Remove or deactivate a plan template.
     */
    public function destroy(SubscriptionPlan $plan): RedirectResponse
    {
        if ($plan->subscriptions()->exists()) {
            $plan->update(['is_active' => false]);

            return redirect()->route('platform.plans.index')
                ->with('info', 'Plan template has existing subscriptions; marked as inactive instead of deleting.');
        }

        $plan->delete();

        return redirect()->route('platform.plans.index')
            ->with('success', 'Plan template deleted successfully.');
    }
}
