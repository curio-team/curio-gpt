<?php

use App\Models\AgentConfig;
use App\Models\UsageGrant;
use App\Models\UsageLimit;
use App\Models\User;
use Illuminate\Support\Carbon;

beforeEach(function () {
    config(['usage.period' => 'day', 'usage.default_token_limit' => 1000]);

    $this->teacher = User::factory()->teacher()->create(['name' => 'Mila de Vries']);
    $this->student = User::factory()->student()->create(['name' => 'Noor Bakker']);
    $this->agentConfig = AgentConfig::factory()->create(['allowed_models' => ['gpt-4o', 'gpt-4o-mini']]);

    $this->actingAs($this->teacher);
});

test('the limits page lists the models students can chat with', function () {
    AgentConfig::factory()->create(['allowed_models' => null]);
    UsageLimit::factory()->create(['model' => 'o3', 'tokens' => 4000]);
    UsageLimit::factory()->create(['model' => 'gpt-4o-mini', 'tokens' => 20_000]);

    $this->get(route('teacher.usage.limits.index'))
        ->assertSuccessful()
        ->assertSeeInOrder(['gpt-4o', 'gpt-4o-mini', 'o3'])
        ->assertSee('value="20000"', false)
        ->assertSee('value="4000"', false)
        ->assertSee('placeholder="1,000"', false);
});

test('a teacher can set, change and remove the limit of a model', function () {
    UsageLimit::factory()->create(['model' => 'gpt-4o', 'tokens' => 4000]);
    UsageLimit::factory()->create(['model' => 'o3', 'tokens' => 4000]);

    $this->put(route('teacher.usage.limits.update'), ['limits' => [
        ['model' => 'gpt-4o', 'tokens' => '8000'],
        ['model' => 'gpt-4o-mini', 'tokens' => '50000'],
        ['model' => 'o3', 'tokens' => ''],
    ]])->assertRedirect(route('teacher.usage.limits.index'));

    expect(UsageLimit::pluck('tokens', 'model')->all())->toBe(['gpt-4o' => 8000, 'gpt-4o-mini' => 50_000])
        ->and(UsageLimit::where('model', 'gpt-4o-mini')->value('updated_by'))->toBe($this->teacher->id);
});

test('a limit must be a whole number of tokens', function (string $tokens) {
    $this->put(route('teacher.usage.limits.update'), ['limits' => [['model' => 'gpt-4o', 'tokens' => $tokens]]])
        ->assertSessionHasErrors('limits.0.tokens');

    expect(UsageLimit::count())->toBe(0);
})->with(['-1', '1.5', 'veel', '99999999999']);

test('the limits page shows how close each student is to their limit', function () {
    $other = User::factory()->student()->create(['name' => 'Sem Jansen']);
    createUsage($other, 'gpt-4o', 100);
    createUsage($this->student, 'gpt-4o-2024-11-20', 1000);
    createUsage($this->student, 'gpt-4o', 250, ['created_at' => now()->subDays(2)]);
    createUsage($this->teacher, 'gpt-4o', 700);

    $this->get(route('teacher.usage.limits.index'))
        ->assertSuccessful()
        ->assertSeeInOrder(['Noor Bakker', '1,000 / 1,000 tokens', __('app.teacher.usage.limits.limit_reached'), 'Sem Jansen', '100 / 1,000 tokens'])
        ->assertDontSee('700 / 1,000 tokens')
        ->assertDontSee('1,250 / 1,000 tokens');
});

test('a teacher can give a student extra tokens until usage resets', function () {
    Carbon::setTestNow('2026-03-11 10:00:00');
    createUsage($this->student, 'gpt-4o', 1000);

    $this->post(route('teacher.usage.grants.store'), [
        'user_id' => $this->student->id,
        'model' => 'gpt-4o',
        'tokens' => '500',
        'reason' => 'Eindopdracht',
    ])->assertRedirect(route('teacher.usage.limits.index'))->assertSessionHas('success');

    $grant = UsageGrant::sole();

    expect($grant->only(['user_id', 'model', 'tokens', 'reason', 'granted_by']))->toBe([
        'user_id' => $this->student->id,
        'model' => 'gpt-4o',
        'tokens' => 500,
        'reason' => 'Eindopdracht',
        'granted_by' => $this->teacher->id,
    ])->and($grant->expires_at->toDateTimeString())->toBe('2026-03-12 00:00:00');

    $this->get(route('teacher.usage.limits.index'))
        ->assertSee('Noor Bakker')
        ->assertSee('1,000 / 1,500 tokens')
        ->assertSee('Eindopdracht')
        ->assertSee('Mila de Vries');
});

test('extra tokens need an existing student and a positive number of tokens', function (array $input, string $error) {
    $this->post(route('teacher.usage.grants.store'), [
        'user_id' => $this->student->id,
        'model' => 'gpt-4o',
        'tokens' => '500',
        ...$input,
    ])->assertSessionHasErrors($error);

    expect(UsageGrant::count())->toBe(0);
})->with([
    'unknown student' => [['user_id' => 'nobody'], 'user_id'],
    'no tokens' => [['tokens' => '0'], 'tokens'],
    'negative tokens' => [['tokens' => '-500'], 'tokens'],
    'no model' => [['model' => ''], 'model'],
    'long reason' => [['reason' => str_repeat('a', 201)], 'reason'],
]);

test('a teacher can take extra tokens back', function () {
    $grant = UsageGrant::factory()->create(['user_id' => $this->student->id]);

    $this->delete(route('teacher.usage.grants.destroy', $grant))
        ->assertRedirect(route('teacher.usage.limits.index'));

    expect(UsageGrant::count())->toBe(0);
});

test('expired extra tokens are no longer listed', function () {
    UsageGrant::factory()->expired()->create(['user_id' => $this->student->id, 'reason' => 'Vorige week']);
    UsageGrant::factory()->create(['user_id' => $this->student->id, 'reason' => 'Deze week']);

    $this->get(route('teacher.usage.limits.index'))
        ->assertSee('Deze week')
        ->assertDontSee('Vorige week');
});

test('student names and reasons are escaped on the limits page', function () {
    $this->student->update(['name' => '<script>alert(1)</script>']);
    UsageGrant::factory()->create(['user_id' => $this->student->id, 'reason' => '<img src=x onerror=alert(1)>']);

    $this->get(route('teacher.usage.limits.index'))
        ->assertSuccessful()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('<img src=x onerror=alert(1)>', false);
});
