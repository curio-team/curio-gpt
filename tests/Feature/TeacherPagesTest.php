<?php

use App\Models\AgentConfig;
use App\Models\AgentObservation;
use App\Models\User;
use App\Services\OpenAiModelService;
use App\Services\SdApiService;

beforeEach(function () {
    $this->teacher = User::factory()->teacher()->create();
    $this->student = User::factory()->student()->create(['name' => 'Noor Bakker']);
    $this->agentConfig = AgentConfig::factory()->create(['name' => 'Rekenmaatje', 'allowed_groups' => [1]]);

    $sdApiService = Mockery::mock(SdApiService::class)->makePartial();
    $sdApiService->shouldReceive('getGroups')->andReturn([['id' => 1, 'name' => 'SD 1A']]);
    $this->app->instance(SdApiService::class, $sdApiService);

    $this->mock(OpenAiModelService::class)->shouldReceive('listChatModels')->andReturn(['gpt-4o']);

    $this->actingAs($this->teacher);
});

/**
 * @param  array<string, mixed>  $attributes
 */
function createObservation(User $user, AgentConfig $agentConfig, array $attributes = []): AgentObservation
{
    $observation = new AgentObservation;
    $observation->forceFill([
        'agent_config_id' => $agentConfig->id,
        'user_id' => $user->id,
        'category' => 'Slimme vraag',
        'content' => 'Vraagt waarom je een wachtwoord hasht.',
        ...$attributes,
    ])->save();

    return $observation;
}

test('teacher pages render without any data', function (string $route) {
    $this->get(route($route))->assertSuccessful();
})->with([
    'teacher.agents.index',
    'teacher.agents.create',
    'teacher.chats.index',
    'teacher.observations.index',
    'teacher.usage.index',
    'teacher.usage.limits.index',
]);

test('the agent form shows the stored settings', function () {
    $this->agentConfig->update([
        'attachments' => [['id' => 'abc', 'name' => 'lesbrief.pdf', 'mime' => 'application/pdf', 'size' => 2048]],
    ]);

    $this->get(route('teacher.agents.edit', $this->agentConfig))
        ->assertSuccessful()
        ->assertSee('value="Rekenmaatje"', false)
        ->assertSee('SD 1A')
        ->assertSee('lesbrief.pdf')
        ->assertSee('id="agent-attachment-delete-abc"', false);
});

test('the agent form opens on the tab in the url', function (string $route, mixed $requestedTab, string $openTab) {
    $this->get(route($route, ['agent' => $this->agentConfig, 'tab' => $requestedTab]))
        ->assertSuccessful()
        ->assertSee("x-data=\"urlTabs('{$openTab}')\"", false);
})->with([
    'known tab' => ['teacher.agents.edit', 'monitoring', 'monitoring'],
    'attachments' => ['teacher.agents.edit', 'attachments', 'attachments'],
    'attachments of a new agent' => ['teacher.agents.create', 'attachments', 'general'],
    'unknown tab' => ['teacher.agents.edit', 'unknown', 'general'],
    'not a string' => ['teacher.agents.edit', ['monitoring'], 'general'],
    'no tab' => ['teacher.agents.edit', null, 'general'],
]);

test('the agent form opens on the tab with a validation error', function (string $field, string $tab) {
    $this->from(route('teacher.agents.edit', ['agent' => $this->agentConfig, 'tab' => 'advanced']))
        ->followingRedirects()
        ->put(route('teacher.agents.update', $this->agentConfig), [
            'name' => 'Rekenmaatje',
            'instructions' => 'Help met rekenen.',
            'is_enabled' => '1',
            'history_is_disabled' => '0',
            'turn_limit' => '25',
            'monitoring_is_enabled' => '1',
            $field => str_repeat('9', 60000),
        ])
        ->assertSuccessful()
        ->assertSee("x-data=\"urlTabs('{$tab}')\"", false)
        ->assertSee("id=\"{$field}-error\"", false);
})->with([
    'general' => ['name', 'general'],
    'access' => ['turn_limit', 'access'],
    'monitoring' => ['monitoring_model', 'monitoring'],
]);

test('the agent form lists the classes of this school year before other groups', function () {
    $this->travelTo('2026-12-30');

    $class = ['type' => 'class', 'date_start' => '2026-08-01', 'date_end' => '2027-07-31'];
    $sdApiService = Mockery::mock(SdApiService::class)->makePartial();
    $sdApiService->shouldReceive('getGroups')->andReturn(collect([
        ['id' => 1, 'name' => 'docenten', 'type' => 'group', 'date_start' => '2017-08-01', 'date_end' => '2100-07-31'],
        ['id' => 2, 'name' => 'SD 1A', 'type' => 'class', 'date_start' => '2024-08-01', 'date_end' => '2025-07-31'],
        ['id' => 3, 'name' => 'SD 1A', 'type' => 'class', 'date_start' => '2025-08-01', 'date_end' => '2026-07-31'],
        ['id' => 4, 'name' => 'SD 10A', ...$class],
        ['id' => 5, 'name' => 'SD 2A', ...$class],
        ['id' => 6, 'name' => 'SD 1A', 'type' => 'class', 'date_start' => '2027-08-01', 'date_end' => '2028-07-31'],
    ]));
    $this->app->instance(SdApiService::class, $sdApiService);

    $groups = $this->get(route('teacher.agents.edit', $this->agentConfig))
        ->assertSuccessful()
        ->viewData('groups');

    expect($groups)->toBe([
        ['id' => '5', 'name' => 'SD 2A', 'section' => 'current', 'years' => '2026–2027'],
        ['id' => '4', 'name' => 'SD 10A', 'section' => 'current', 'years' => '2026–2027'],
        ['id' => '1', 'name' => 'docenten', 'section' => 'general', 'years' => null],
        ['id' => '6', 'name' => 'SD 1A', 'section' => 'upcoming', 'years' => '2027–2028'],
        ['id' => '3', 'name' => 'SD 1A', 'section' => 'past', 'years' => '2025–2026'],
        ['id' => '2', 'name' => 'SD 1A', 'section' => 'past', 'years' => '2024–2025'],
    ]);
});

test('the agent form says so when there are no groups', function () {
    $sdApiService = Mockery::mock(SdApiService::class)->makePartial();
    $sdApiService->shouldReceive('getGroups')->andReturn(collect());
    $this->app->instance(SdApiService::class, $sdApiService);

    $this->get(route('teacher.agents.create'))
        ->assertSuccessful()
        ->assertSee(__('app.teacher.agents.form.no_groups_available'));
});

test('the agent form lists models by group, cheapest first', function () {
    $this->mock(OpenAiModelService::class)->shouldReceive('listChatModels')
        ->andReturn(['gpt-4o', 'gpt-6.2-sol-2026-11-12', 'gpt-6-cyber', 'gpt-6-astra', 'gpt-5.6-luna', 'gpt-6.2-sol', 'gpt-6-luna']);

    $models = $this->get(route('teacher.agents.edit', $this->agentConfig))
        ->assertSuccessful()
        ->viewData('models');

    expect(array_column($models, 'group', 'id'))->toBe([
        'gpt-6-luna' => 'recommended',
        'gpt-6.2-sol' => 'recommended',
        'gpt-5.6-luna' => 'general',
        'gpt-6-astra' => 'general',
        'gpt-6-cyber' => 'specialised',
        'gpt-6.2-sol-2026-11-12' => 'versions',
        'gpt-4o' => 'unpriced',
    ])
        ->and($models[0]['relative_cost'])->toEqualWithDelta(1, 0.001)
        ->and($models[1]['relative_cost'])->toEqualWithDelta(20, 0.001)
        ->and($models[6]['relative_cost'])->toBeNull();
});

test('removing every model from an agent goes back to the system default', function () {
    $this->agentConfig->update(['allowed_models' => ['gpt-6.2-sol']]);

    $this->put(route('teacher.agents.update', $this->agentConfig), [
        'name' => 'Rekenmaatje',
        'instructions' => 'Help met rekenen.',
        'is_enabled' => '1',
        'history_is_disabled' => '0',
        'turn_limit' => '25',
        'monitoring_is_enabled' => '0',
        'allowed_models' => '',
    ])->assertSessionHasNoErrors();

    expect($this->agentConfig->refresh()->selectableModels())->toBe([AgentConfig::DEFAULT_MODEL]);
});

test('unticking every group of an agent removes student access', function () {
    expect($this->agentConfig->isAllowedForGroups([1]))->toBeTrue();

    // The browser only sends this field without a selection if the form contains it.
    $this->get(route('teacher.agents.edit', $this->agentConfig))
        ->assertSuccessful()
        ->assertSee('<input type="hidden" name="allowed_groups" value="">', false);

    $this->put(route('teacher.agents.update', $this->agentConfig), [
        'name' => 'Rekenmaatje',
        'instructions' => 'Help met rekenen.',
        'is_enabled' => '1',
        'history_is_disabled' => '0',
        'turn_limit' => '25',
        'monitoring_is_enabled' => '0',
        'allowed_groups' => '',
    ])->assertSessionHasNoErrors();

    expect($this->agentConfig->refresh()->allowed_groups)->toBeEmpty()
        ->and($this->agentConfig->isAllowedForGroups([1]))->toBeFalse();
});

test('the agent form keeps every group unticked after a validation error', function () {
    $this->from(route('teacher.agents.edit', $this->agentConfig))
        ->followingRedirects()
        ->put(route('teacher.agents.update', $this->agentConfig), [
            'name' => '',
            'instructions' => 'Help met rekenen.',
            'is_enabled' => '1',
            'history_is_disabled' => '0',
            'turn_limit' => '25',
            'monitoring_is_enabled' => '0',
            'allowed_groups' => '',
        ])
        ->assertSuccessful()
        ->assertViewIs('teacher.agents.edit')
        ->assertSee('SD 1A')
        ->assertSee('x-data="picker([], ', false);
});

test('chats can be found by student, agent, title and message', function (string $search) {
    $conversationId = createConversation($this->student, $this->agentConfig, ['title' => 'Btw uitrekenen']);
    createConversationMessage($conversationId, $this->student, 'user', 'Hoe reken ik procenten uit?');

    $otherStudent = User::factory()->student()->create(['name' => 'Daan Visser']);
    $otherConversationId = createConversation($otherStudent, null, ['title' => 'Iets anders']);

    $this->get(route('teacher.chats.index', ['q' => $search]))
        ->assertSuccessful()
        ->assertSee(route('teacher.chats.show', $conversationId))
        ->assertDontSee(route('teacher.chats.show', $otherConversationId));
})->with(['bakker', 'rekenmaat', 'btw', 'procenten']);

test('search results mark the search term without rendering html from students', function () {
    $conversationId = createConversation($this->student, $this->agentConfig, ['title' => 'Vraag over HTML']);
    createConversationMessage($conversationId, $this->student, 'user', 'Wat doet <script>alert(1)</script> hier?');

    $this->get(route('teacher.chats.index', ['q' => '<script>']))
        ->assertSuccessful()
        ->assertSee('&lt;script&gt;</mark>alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert(1)', false);
});

test('a search without results says so', function () {
    createConversation($this->student, $this->agentConfig);

    $this->get(route('teacher.chats.index', ['q' => 'bestaat niet']))
        ->assertSuccessful()
        ->assertSee(__('app.teacher.chats.no_chats_found'));
});

test('a chat transcript shows both sides of the conversation', function () {
    $conversationId = createConversation($this->student, $this->agentConfig);
    createConversationMessage($conversationId, $this->student, 'user', 'Wat is 21% van 80?', id: '1');
    createConversationMessage($conversationId, $this->student, 'assistant', 'Dat is **16,80**.', id: '2');

    $this->get(route('teacher.chats.show', $conversationId))
        ->assertSuccessful()
        ->assertSeeInOrder(['Noor Bakker', 'Wat is 21% van 80?', 'Dat is **16,80**.']);
});

test('the observation list opens on the most recent observation', function () {
    createObservation($this->student, $this->agentConfig, ['created_at' => now()->subHour()]);
    $latest = createObservation($this->student, $this->agentConfig);

    $this->get(route('teacher.observations.index'))
        ->assertSuccessful()
        ->assertViewHas('selectedId', $latest->id);
});

test('an observation opens on the page of the list that contains it', function () {
    $oldest = createObservation($this->student, $this->agentConfig, ['created_at' => now()->subDay()]);

    // Observations of the same moment make sure the order does not depend on the time alone.
    foreach (range(1, 30) as $ignored) {
        createObservation($this->student, $this->agentConfig, ['created_at' => now()->startOfHour()]);
    }

    $this->get(route('teacher.observations.show', $oldest->id))
        ->assertSuccessful()
        ->assertViewHas('selectedId', $oldest->id)
        ->assertViewHas('observations', fn ($observations) => $observations->currentPage() === 2
            && $observations->contains('id', $oldest->id));
});

test('an unknown observation is not found', function () {
    $this->get(route('teacher.observations.show', 'unknown'))->assertNotFound();
});
