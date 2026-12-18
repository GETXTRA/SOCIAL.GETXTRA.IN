<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(): View
    {
        return view('admin.plans.index', ['plans' => Plan::withCount('workspaces')->orderBy('sort_order')->get()]);
    }

    public function create(): View
    {
        return view('admin.plans.form', ['plan' => new Plan(['currency' => 'INR', 'is_active' => true, 'limits' => [], 'features' => []])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $plan = $this->save($request, new Plan);
        Audit::log('admin.plan_created', $plan, workspaceId: null);

        return redirect()->route('admin.plans.index')->with('status', __('Plan created.'));
    }

    public function edit(Plan $plan): View
    {
        return view('admin.plans.form', ['plan' => $plan]);
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $this->save($request, $plan);
        Audit::log('admin.plan_updated', $plan, workspaceId: null);

        return redirect()->route('admin.plans.index')->with('status', __('Plan saved.'));
    }

    public function destroy(Plan $plan): RedirectResponse
    {
        if ($plan->workspaces()->exists()) {
            return back()->withErrors(['plan' => __('This plan has workspaces on it. Deactivate it instead.')]);
        }

        $plan->delete();
        Audit::log('admin.plan_deleted', null, ['plan' => $plan->slug], workspaceId: null);

        return back()->with('status', __('Plan deleted.'));
    }

    private function save(Request $request, Plan $plan): Plan
    {
        $features = array_keys(config('socialxtra.plan_features'));
        $limitKeys = array_keys(config('socialxtra.plan_limits'));

        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'alpha_dash', 'max:100', Rule::unique('plans')->ignore($plan->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'price_monthly' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'price_yearly' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'currency' => ['required', Rule::in(['INR', 'USD', 'EUR', 'GBP'])],
            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:1000'],
            'features' => ['nullable', 'array'],
            'features.*' => [Rule::in($features)],
        ];
        foreach ($limitKeys as $key) {
            $rules["limits.$key"] = ['required', 'integer', 'min:-1'];
        }

        $data = $request->validate($rules);

        return DB::transaction(function () use ($request, $plan, $data, $limitKeys) {
            $plan->fill([
                'name' => $data['name'],
                'slug' => $data['slug'],
                'description' => $data['description'] ?? null,
                'price_monthly' => (int) round($data['price_monthly'] * 100),
                'price_yearly' => (int) round($data['price_yearly'] * 100),
                'currency' => $data['currency'],
                'trial_days' => $data['trial_days'],
                'sort_order' => $data['sort_order'],
                'features' => array_values($data['features'] ?? []),
                'limits' => collect($limitKeys)->mapWithKeys(fn ($k) => [$k => (int) $data['limits'][$k]])->all(),
                'is_active' => $request->boolean('is_active'),
                'is_featured' => $request->boolean('is_featured'),
                'is_default' => $request->boolean('is_default'),
            ])->save();

            if ($plan->is_default) {
                Plan::whereKeyNot($plan->id)->update(['is_default' => false]);
            }

            return $plan;
        });
    }
}
