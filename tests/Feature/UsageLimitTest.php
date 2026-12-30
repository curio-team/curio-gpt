<?php

use App\Ai\Agents\CustomAgent;
use App\Models\AgentConfig;
use App\Models\UsageGrant;
use App\Models\UsageLimit;
use App\Models\User;
use App\Services\UsageLimitService;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Laravel\Ai\Prompts\AgentPrompt;

beforeEach(function () {
    CustomAgent::fake(['Hello from the fake agent.']);
    fakeUserGroups([1]);
    config(['usage.period' => 'day', 'usage.default_token_limit' => 1000]);

    $this->student = User::factory()->student()->create();
    $this->agentConfig = AgentConfig::factory()->create([
        'allowed_groups' => [1],
        'allowed_models' => ['gpt-4o', 'gpt-4o-mini'],
    ]);
});

/**
 * Prompt the agent as the given user, on the given model.
 */
function promptAgent(User $user, AgentConfig $agentConfig, string $model = 'gpt-4o'): TestResponse
{
    return test()->actingAs($user)->postJson('/api/agent', [
        'prompt' => 'Hello',
        'agentConfigId' => $agentConfig->id,
        'model' => $model,
    ]);
}

/**
 * The usage summary the chat received at the end of a streamed response.
 *
 * @return array<string, mixed>|null
 */
function streamedUsage(TestResponse $response): ?array
{
    return collect(explode("\n\n", $response->streamedContent()))
        ->map(fn (string $event) => json_decode(Str::after($event, 'data: '), true))
        ->firstWhere('type', 'usage')['usage'] ?? null;
}

test('a student with tokens left can prompt the agent', function () {
    createUsage($this->student, 'gpt-4o', 999);

    promptAgent($this->student, $this->agentConfig)->assertSuccessful()->streamedContent();

    CustomAgent::assertPrompted(fn (AgentPrompt $prompt) => $prompt->prompt === 'Hello');
});

test('a student who used all tokens for a model cannot prompt it', function () {
    createUsage($this->student, 'gpt-4o', 1000);

    promptAgent($this->student, $this->agentConfig)
        ->assertTooManyRequests()
        ->assertHeaderMissing('Retry-After')
        ->assertJsonPath('type', 'usage_limit')
        ->assertJsonPath('usage.models.0', [
            'model' => 'gpt-4o',
            'used' => 1000,
            'limit' => 1000,
            'granted' => 0,
            'remaining' => 0,
            'percentage' => 100,
            'is_exhausted' => true,
        ]);

    CustomAgent::assertNeverPrompted();
});

test('the limit counts per model', function () {
    createUsage($this->student, 'gpt-4o', 5000);

    promptAgent($this->student, $this->agentConfig, 'gpt-4o-mini')->assertSuccessful()->streamedContent();

    CustomAgent::assertPrompted(fn (AgentPrompt $prompt) => $prompt->model === 'gpt-4o-mini');
});

test('the limit counts per student', function () {
    createUsage(User::factory()->student()->create(), 'gpt-4o', 5000);

    promptAgent($this->student, $this->agentConfig)->assertSuccessful();
});

test('usage reported under a dated model version counts towards the model', function () {
    createUsage($this->student, 'gpt-4o-2024-11-20', 600);
    createUsage($this->student, 'gpt-4o-2024-08-06', 400);

    promptAgent($this->student, $this->agentConfig)->assertTooManyRequests();
    promptAgent($this->student, $this->agentConfig, 'gpt-4o-mini')->assertSuccessful();
});

test('a model that is not allowed cannot be used to get around the limit', function () {
    createUsage($this->student, 'gpt-4o', 1000);

    // An unknown model falls back to the first allowed model, which is used up.
    promptAgent($this->student, $this->agentConfig, 'gpt-5-pro')->assertTooManyRequests();
});

test('usage starts again from zero each period', function (string $period, string $now, string $usedAt, bool $isLimited) {
    config(['usage.period' => $period]);
    Carbon::setTestNow($now);

    createUsage($this->student, 'gpt-4o', 1000, ['created_at' => $usedAt]);

    $response = promptAgent($this->student, $this->agentConfig);

    $isLimited ? $response->assertTooManyRequests() : $response->assertSuccessful();
})->with([
    'day, used today' => ['day', '2026-03-11 10:00:00', '2026-03-11 00:00:00', true],
    'day, used yesterday' => ['day', '2026-03-11 10:00:00', '2026-03-10 23:59:59', false],
    'week, used on Monday' => ['week', '2026-03-11 10:00:00', '2026-03-09 00:00:00', true],
    'week, used last Sunday' => ['week', '2026-03-11 10:00:00', '2026-03-08 23:59:59', false],
    'month, used on the first' => ['month', '2026-03-11 10:00:00', '2026-03-01 00:00:00', true],
    'month, used last month' => ['month', '2026-03-11 10:00:00', '2026-02-28 23:59:59', false],
]);

test('a limit set for a model replaces the default limit', function () {
    UsageLimit::factory()->create(['model' => 'gpt-4o', 'tokens' => 5000]);
    createUsage($this->student, 'gpt-4o', 1000);
    createUsage($this->student, 'gpt-4o-mini', 1000);

    promptAgent($this->student, $this->agentConfig)->assertSuccessful();
    promptAgent($this->student, $this->agentConfig, 'gpt-4o-mini')->assertTooManyRequests();
});

test('a model limited to zero tokens cannot be used by students', function () {
    UsageLimit::factory()->create(['model' => 'gpt-4o', 'tokens' => 0]);

    promptAgent($this->student, $this->agentConfig)->assertTooManyRequests();

    CustomAgent::assertNeverPrompted();
});

test('without a default limit only models with their own limit are limited', function () {
    config(['usage.default_token_limit' => null]);
    UsageLimit::factory()->create(['model' => 'gpt-4o', 'tokens' => 1000]);
    createUsage($this->student, 'gpt-4o', 1000);
    createUsage($this->student, 'gpt-4o-mini', 9_000_000);

    promptAgent($this->student, $this->agentConfig)->assertTooManyRequests();
    promptAgent($this->student, $this->agentConfig, 'gpt-4o-mini')->assertSuccessful();
});

test('extra tokens from a teacher let a student continue', function () {
    createUsage($this->student, 'gpt-4o', 1000);
    UsageGrant::factory()->create(['user_id' => $this->student->id, 'model' => 'gpt-4o', 'tokens' => 500]);

    $response = promptAgent($this->student, $this->agentConfig)->assertSuccessful();

    expect(streamedUsage($response)['models'][0])->toMatchArray([
        'used' => 1000,
        'limit' => 1500,
        'granted' => 500,
        'remaining' => 500,
        'percentage' => 66,
        'is_exhausted' => false,
    ]);
});

test('extra tokens do not help once they are used up, expired, for another model or for another student', function (array $grant) {
    createUsage($this->student, 'gpt-4o', 1500);
    UsageGrant::factory()->create(['user_id' => $this->student->id, 'model' => 'gpt-4o', 'tokens' => 500, ...$grant]);

    promptAgent($this->student, $this->agentConfig)->assertTooManyRequests();
})->with([
    'used up' => [fn () => []],
    'expired' => [fn () => ['tokens' => 5000, 'expires_at' => now()->subMinute()]],
    'another model' => [fn () => ['tokens' => 5000, 'model' => 'gpt-4o-mini']],
    'another student' => [fn () => ['tokens' => 5000, 'user_id' => User::factory()->student()->create()->id]],
]);

test('extra tokens are valid until usage resets', function () {
    Carbon::setTestNow('2026-03-11 10:00:00');
    $teacher = User::factory()->teacher()->create();

    $grant = app(UsageLimitService::class)->grant($this->student, 'gpt-4o-2024-11-20', 500, $teacher, 'Eindopdracht');

    expect($grant->expires_at->toDateTimeString())->toBe('2026-03-12 00:00:00')
        ->and($grant->model)->toBe('gpt-4o')
        ->and($grant->granted_by)->toBe($teacher->id);

    createUsage($this->student, 'gpt-4o', 1200);
    promptAgent($this->student, $this->agentConfig)->assertSuccessful();

    Carbon::setTestNow('2026-03-12 00:00:01');
    createUsage($this->student, 'gpt-4o', 1200);
    promptAgent($this->student, $this->agentConfig)->assertTooManyRequests();
});

test('teachers are not limited', function () {
    $teacher = User::factory()->teacher()->create();
    createUsage($teacher, 'gpt-4o', 50_000);

    $response = promptAgent($teacher, $this->agentConfig)->assertSuccessful();

    expect(streamedUsage($response))->toBeNull();
    CustomAgent::assertPrompted(fn (AgentPrompt $prompt) => $prompt->prompt === 'Hello');
});

test('a response ends with what the student has left on each model of the agent', function () {
    Carbon::setTestNow('2026-03-11 10:00:00');
    createUsage($this->student, 'gpt-4o', 250);

    $usage = streamedUsage(promptAgent($this->student, $this->agentConfig)->assertSuccessful());

    expect($usage['period'])->toBe('day')
        ->and(Carbon::parse($usage['resets_at'])->equalTo('2026-03-12 00:00:00'))->toBeTrue()
        ->and(array_column($usage['models'], 'model'))->toBe(['gpt-4o', 'gpt-4o-mini'])
        ->and($usage['models'][0]['used'])->toBeGreaterThanOrEqual(250)
        ->and($usage['models'][1]['used'])->toBe(0);
});

test('a student can look up their usage', function () {
    createUsage($this->student, 'gpt-4o', 250);
    createUsage(User::factory()->student()->create(), 'gpt-4o', 700);

    $this->actingAs($this->student)
        ->getJson('/api/usage?'.http_build_query(['models' => ['gpt-4o', 'o3']]))
        ->assertSuccessful()
        ->assertJsonPath('period', 'day')
        ->assertJsonPath('models.0', [
            'model' => 'gpt-4o',
            'used' => 250,
            'limit' => 1000,
            'granted' => 0,
            'remaining' => 750,
            'percentage' => 25,
            'is_exhausted' => false,
        ])
        ->assertJsonPath('models.1.used', 0);
});

test('a teacher has no usage to look up', function () {
    $this->actingAs(User::factory()->teacher()->create())
        ->getJson('/api/usage?'.http_build_query(['models' => ['gpt-4o']]))
        ->assertSuccessful()
        ->assertJsonPath('models', []);
});

test('guests cannot look up usage', function () {
    $this->getJson('/api/usage?'.http_build_query(['models' => ['gpt-4o']]))->assertUnauthorized();
});

test('the chat page starts with the usage of the student', function () {
    createUsage($this->student, 'gpt-4o', 250);

    $this->actingAs($this->student)
        ->get(route('chat.show', $this->agentConfig))
        ->assertSuccessful()
        ->assertSee('id="usage-meter"', false)
        ->assertSee('&quot;used&quot;:250', false)
        ->assertSee('&quot;limit&quot;:1000', false);
});

test('an agent without a choice of model is limited on the default model', function () {
    $agentConfig = AgentConfig::factory()->create(['allowed_groups' => [1], 'allowed_models' => null]);
    createUsage($this->student, AgentConfig::DEFAULT_MODEL, 1000);

    $this->actingAs($this->student)
        ->postJson('/api/agent', ['prompt' => 'Hello', 'agentConfigId' => $agentConfig->id])
        ->assertTooManyRequests()
        ->assertJsonPath('usage.models.0.model', AgentConfig::DEFAULT_MODEL);
});

test('an unsupported period is refused instead of silently not limiting', function () {
    config(['usage.period' => 'year']);

    app(UsageLimitService::class)->period();
})->throws(InvalidArgumentException::class);
