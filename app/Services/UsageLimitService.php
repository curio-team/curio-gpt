<?php

namespace App\Services;

use App\Models\UsageGrant;
use App\Models\UsageLimit;
use App\Models\User;
use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * Caps how many tokens a student can spend on each model per period.
 *
 * A student's allowance on a model is the limit of that model plus any extra tokens a teacher
 * granted for the current period. Usage is read from the stored conversation messages, so the
 * numbers always match the teacher's usage overview. Teachers are not limited.
 *
 * @phpstan-type Allowance array{model: string, used: int, limit: int|null, granted: int, remaining: int|null, percentage: int|null, is_exhausted: bool}
 * @phpstan-type Summary array{period: string, resets_at: string, models: list<Allowance>}
 */
class UsageLimitService
{
    public const PERIODS = ['day', 'week', 'month'];

    /**
     * The limits teachers set per model, loaded once per request.
     *
     * @var array<string, int>|null
     */
    private ?array $modelLimits = null;

    public function __construct(private readonly TokenUsageService $usage) {}

    /**
     * How often usage starts again from zero: "day", "week" or "month".
     */
    public function period(): string
    {
        $period = (string) config('usage.period', 'day');

        if (! in_array($period, self::PERIODS, true)) {
            throw new InvalidArgumentException("Unsupported usage limit period [{$period}].");
        }

        return $period;
    }

    public function periodStart(): CarbonInterface
    {
        return now()->startOf($this->period());
    }

    /**
     * The moment every student's usage starts again from zero.
     */
    public function resetsAt(): CarbonInterface
    {
        return $this->periodStart()->add(1, $this->period());
    }

    /**
     * The limit of models that have no limit of their own, or null when those are unlimited.
     */
    public function defaultLimit(): ?int
    {
        /** @var int|string|null $limit Environment values arrive as text, and an empty one means there is no default limit. */
        $limit = config('usage.default_token_limit');

        return is_numeric($limit) ? max(0, (int) $limit) : null;
    }

    /**
     * The tokens a student may use on the model per period before any grants, or null when unlimited.
     */
    public function limitFor(string $model): ?int
    {
        $this->modelLimits ??= UsageLimit::tokensByModel();

        return $this->modelLimits[self::baseModel($model)] ?? $this->defaultLimit();
    }

    public function appliesTo(User $user): bool
    {
        return ! $user->isTeacher();
    }

    /**
     * Whether the user has no tokens left on the model for this period.
     */
    public function isExhausted(User $user, string $model): bool
    {
        return $this->appliesTo($user) && $this->allowances($user, [$model])[0]['is_exhausted'];
    }

    /**
     * What the user has used and has left on each of the given models, in the same order.
     *
     * @param  array<int, string>  $models
     * @return list<Allowance>
     */
    public function allowances(User $user, array $models): array
    {
        $used = $this->usedByBaseModel($this->usage->tokensByModelSince($this->periodStart(), $user->id)[$user->id] ?? []);

        $granted = UsageGrant::query()
            ->active()
            ->where('user_id', $user->id)
            ->get(['model', 'tokens'])
            ->groupBy('model')
            ->map(fn ($grants) => (int) $grants->sum('tokens'));

        return array_map(fn (string $model) => $this->allowance(
            $model,
            $used[self::baseModel($model)] ?? 0,
            $granted[self::baseModel($model)] ?? 0,
        ), array_values($models));
    }

    /**
     * Everything the chat needs to show a student's usage: the allowances and when they reset.
     * Users who are not limited get no models, as there is nothing to show.
     *
     * @param  array<int, string>  $models
     * @return Summary
     */
    public function summary(User $user, array $models): array
    {
        return [
            'period' => $this->period(),
            'resets_at' => $this->resetsAt()->toIso8601String(),
            'models' => $this->appliesTo($user) ? $this->allowances($user, $models) : [],
        ];
    }

    /**
     * The allowances of every student who used tokens or holds a grant this period, keyed by user id.
     *
     * @return array<string, list<Allowance>>
     */
    public function allowancesOfActiveStudents(): array
    {
        $grants = UsageGrant::query()
            ->active()
            ->get(['user_id', 'model', 'tokens'])
            ->groupBy('user_id')
            ->map(fn ($grants) => $grants->groupBy('model')->map(fn ($grants) => (int) $grants->sum('tokens'))->all());

        $usedByUser = array_map($this->usedByBaseModel(...), $this->usage->tokensByModelSince($this->periodStart()));

        $allowances = [];

        foreach (array_unique([...array_keys($usedByUser), ...$grants->keys()->all()]) as $userId) {
            $used = $usedByUser[$userId] ?? [];
            $granted = $grants[$userId] ?? [];
            $models = array_unique([...array_keys($used), ...array_keys($granted)]);
            sort($models);

            $allowances[(string) $userId] = array_map(
                fn (string $model) => $this->allowance($model, $used[$model] ?? 0, $granted[$model] ?? 0),
                $models,
            );
        }

        return $allowances;
    }

    /**
     * Give a student extra tokens on a model, on top of the limit, until usage resets.
     */
    public function grant(User $student, string $model, int $tokens, User $teacher, ?string $reason = null): UsageGrant
    {
        return UsageGrant::create([
            'user_id' => $student->id,
            'model' => self::baseModel($model),
            'tokens' => $tokens,
            'reason' => $reason,
            'granted_by' => $teacher->id,
            'expires_at' => $this->resetsAt(),
        ]);
    }

    /**
     * The name limits and grants are stored under. Providers report usage under a dated
     * version (like "gpt-4o-2024-11-20"), which counts towards the undated model.
     */
    public static function baseModel(string $model): string
    {
        return (string) preg_replace('/-\d{4}-\d{2}-\d{2}$/', '', trim($model));
    }

    /**
     * @return Allowance
     */
    private function allowance(string $model, int $used, int $granted): array
    {
        $baseLimit = $this->limitFor($model);
        $limit = $baseLimit === null ? null : $baseLimit + $granted;

        return [
            'model' => $model,
            'used' => $used,
            'limit' => $limit,
            'granted' => $granted,
            'remaining' => $limit === null ? null : max(0, $limit - $used),
            'percentage' => match (true) {
                $limit === null => null,
                $limit === 0 => 100,
                default => min(100, intdiv($used * 100, $limit)),
            },
            'is_exhausted' => $limit !== null && $used >= $limit,
        ];
    }

    /**
     * Add up usage that providers reported under different versions of the same model.
     *
     * @param  array<string, int>  $tokensByModel
     * @return array<string, int>
     */
    private function usedByBaseModel(array $tokensByModel): array
    {
        $used = [];

        foreach ($tokensByModel as $model => $tokens) {
            $baseModel = self::baseModel((string) $model);
            $used[$baseModel] = ($used[$baseModel] ?? 0) + $tokens;
        }

        return $used;
    }
}
