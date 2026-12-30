<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\AgentConfig;
use App\Models\UsageGrant;
use App\Models\UsageLimit;
use App\Models\User;
use App\Services\ModelPricingService;
use App\Services\UsageLimitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class UsageLimitController extends Controller
{
    public function __construct(
        private readonly UsageLimitService $usageLimits,
        private readonly ModelPricingService $pricing,
    ) {}

    public function index(): View
    {
        return view('teacher.usage.limits', [
            'period' => $this->usageLimits->period(),
            'resetsAt' => $this->usageLimits->resetsAt(),
            'defaultLimit' => $this->usageLimits->defaultLimit(),
            'models' => $this->modelLimits(),
            'students' => $this->students(),
            'grants' => UsageGrant::query()->active()->with(['user:id,name', 'grantedBy:id,name'])->latest('id')->get(),
        ]);
    }

    /**
     * Set the limit of each given model. A model without tokens goes back to the default limit.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'limits' => ['present', 'array', 'max:200'],
            'limits.*.model' => ['required', 'string', 'max:100', 'distinct'],
            'limits.*.tokens' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
        ]);

        foreach ($validated['limits'] as $limit) {
            $model = UsageLimitService::baseModel($limit['model']);

            if (($limit['tokens'] ?? null) === null) {
                UsageLimit::where('model', $model)->delete();

                continue;
            }

            UsageLimit::updateOrCreate(
                ['model' => $model],
                ['tokens' => (int) $limit['tokens'], 'updated_by' => $request->user()->id],
            );
        }

        return redirect()
            ->route('teacher.usage.limits.index')
            ->with('success', __('app.teacher.usage.limits.flash.updated'));
    }

    /**
     * Give a student extra tokens on a model until usage resets.
     */
    public function storeGrant(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'string', 'exists:users,id'],
            'model' => ['required', 'string', 'max:100'],
            'tokens' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        $student = User::findOrFail($validated['user_id']);

        $this->usageLimits->grant(
            $student,
            $validated['model'],
            (int) $validated['tokens'],
            $request->user(),
            $validated['reason'] ?? null,
        );

        return redirect()
            ->route('teacher.usage.limits.index')
            ->with('success', __('app.teacher.usage.limits.flash.granted', [
                'tokens' => number_format((int) $validated['tokens']),
                'student' => $student->name,
            ]));
    }

    public function destroyGrant(UsageGrant $grant): RedirectResponse
    {
        $grant->delete();

        return redirect()
            ->route('teacher.usage.limits.index')
            ->with('success', __('app.teacher.usage.limits.flash.revoked'));
    }

    /**
     * Every model students can chat with or that has a limit of its own, with its limit and what that costs at most.
     *
     * @return Collection<int, array{model: string, tokens: int|null, effective_tokens: int|null, max_cost_usd: float|null}>
     */
    private function modelLimits(): Collection
    {
        $limits = UsageLimit::tokensByModel();

        return AgentConfig::all(['id', 'allowed_models'])
            ->toBase()
            ->flatMap(fn (AgentConfig $agentConfig) => $agentConfig->selectableModels())
            ->map(UsageLimitService::baseModel(...))
            ->merge(array_keys($limits))
            ->unique()
            ->sort()
            ->values()
            ->map(function (string $model) use ($limits) {
                $effectiveTokens = $limits[$model] ?? $this->usageLimits->defaultLimit();

                return [
                    'model' => $model,
                    'tokens' => $limits[$model] ?? null,
                    'effective_tokens' => $effectiveTokens,
                    'max_cost_usd' => $effectiveTokens === null ? null : $this->maxCostUsd($model, $effectiveTokens),
                ];
            });
    }

    /**
     * What a student costs when using up the whole limit. Output tokens are the most
     * expensive, so this is priced as if every token was one.
     */
    private function maxCostUsd(string $model, int $tokens): ?float
    {
        return $this->pricing->estimateCostUsd($model, ['output_tokens' => $tokens]);
    }

    /**
     * The students who used tokens or hold a grant this period, those closest to their limit first.
     *
     * @return Collection<int, array{id: string, name: string, allowances: list<array{model: string, used: int, limit: int|null, granted: int, remaining: int|null, percentage: int|null, is_exhausted: bool}>}>
     */
    private function students(): Collection
    {
        $allowances = $this->usageLimits->allowancesOfActiveStudents();
        $names = User::whereIn('id', array_keys($allowances))->pluck('name', 'id');

        return collect($allowances)
            ->map(fn (array $allowances, string|int $userId) => [
                'id' => (string) $userId,
                'name' => (string) ($names[$userId] ?? __('app.common.unknown_student')),
                'allowances' => $allowances,
            ])
            ->sortBy([
                fn (array $a, array $b) => max(array_column($b['allowances'], 'percentage') ?: [0]) <=> max(array_column($a['allowances'], 'percentage') ?: [0]),
                fn (array $a, array $b) => $a['name'] <=> $b['name'],
            ])
            ->values();
    }
}
