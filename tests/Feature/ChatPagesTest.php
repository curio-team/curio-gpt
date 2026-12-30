<?php

use App\Models\AgentConfig;
use App\Models\User;

beforeEach(function () {
    $this->student = User::factory()->student()->create();
    $this->teacher = User::factory()->teacher()->create();
    $this->agentConfig = AgentConfig::factory()->create(['name' => 'Rekenmaatje', 'allowed_groups' => [1]]);
    $this->otherAgentConfig = AgentConfig::factory()->create(['name' => 'Taalhulp', 'allowed_groups' => [2]]);
});

test('students only see the agents of their groups', function (Closure $url) {
    fakeUserGroups([1]);

    $this->actingAs($this->student)
        ->get($url($this))
        ->assertSuccessful()
        ->assertSee('Rekenmaatje')
        ->assertDontSee('Taalhulp');
})->with([
    'start page' => [fn ($test) => route('home')],
    'chat sidebar' => [fn ($test) => route('chat.show', $test->agentConfig)],
]);

test('students cannot open the chat of an agent outside their groups', function () {
    fakeUserGroups([1]);

    $this->actingAs($this->student)
        ->get(route('chat.show', $this->otherAgentConfig))
        ->assertForbidden();
});

test('students cannot open an unavailable agent', function (array $attributes) {
    fakeUserGroups([1]);
    $this->travelTo(now()->setTime(12, 0));
    $this->agentConfig->update($attributes);

    $this->actingAs($this->student)
        ->get(route('home'))
        ->assertSuccessful()
        ->assertDontSee(route('chat.show', $this->agentConfig));

    $this->actingAs($this->student)
        ->get(route('chat.show', $this->agentConfig))
        ->assertForbidden();
})->with([
    'disabled' => [['is_enabled' => false]],
    'before opening hours' => [['available_from' => '13:00:00']],
    'after opening hours' => [['available_until' => '11:00:00']],
]);

test('the start page tells students when their closed agents open again', function () {
    fakeUserGroups([1]);
    $this->travelTo(now()->setTime(12, 0));
    $this->agentConfig->update(['available_from' => '13:00:00', 'available_until' => '15:00:00']);

    $this->actingAs($this->student)
        ->get(route('home'))
        ->assertSuccessful()
        ->assertSee(__('app.home.agents_closed'))
        ->assertSee('Rekenmaatje')
        ->assertSee(__('app.home.open_between', ['from' => '13:00', 'until' => '15:00']))
        ->assertDontSee(route('chat.show', $this->agentConfig))
        ->assertDontSee('Taalhulp');
});

test('the start page does not reveal disabled agents to students', function () {
    fakeUserGroups([1]);
    $this->agentConfig->update(['is_enabled' => false]);

    $this->actingAs($this->student)
        ->get(route('home'))
        ->assertSuccessful()
        ->assertSee(__('app.home.no_agents_shared'))
        ->assertDontSee('Rekenmaatje');
});

test('students can open an agent within its opening hours', function () {
    fakeUserGroups([1]);
    $this->travelTo(now()->setTime(12, 0));
    $this->agentConfig->update(['available_from' => '11:00:00', 'available_until' => '13:00:00']);

    $this->actingAs($this->student)
        ->get(route('chat.show', $this->agentConfig))
        ->assertSuccessful();
});

test('teachers can open an unavailable agent', function () {
    $this->agentConfig->update(['is_enabled' => false]);

    $this->actingAs($this->teacher)
        ->get(route('chat.show', $this->agentConfig))
        ->assertSuccessful();
});

test('teachers can switch between all agents in the chat', function () {
    $this->actingAs($this->teacher)
        ->get(route('chat.show', $this->agentConfig))
        ->assertSuccessful()
        ->assertSee(route('chat.show', $this->otherAgentConfig))
        ->assertSee(route('teacher.agents.index'));
});

test('the chat only links to the teacher area for teachers', function () {
    fakeUserGroups([1]);

    $this->actingAs($this->student)
        ->get(route('chat.show', $this->agentConfig))
        ->assertSuccessful()
        ->assertDontSee(route('teacher.agents.index'));
});

test('the chat hides the conversation list when history is disabled', function () {
    $this->agentConfig->update(['history_is_disabled' => true]);

    $this->actingAs($this->teacher)
        ->get(route('chat.show', $this->agentConfig))
        ->assertSuccessful()
        ->assertDontSee('id="conversations-list"', false)
        ->assertSee(__('app.chat.history_disabled'));
});

test('the models of an assistant are listed in the order the teacher chose', function () {
    $agentConfig = AgentConfig::factory()->create(['allowed_models' => ['gpt-6.2-sol', 'gpt-6-luna']]);

    $this->actingAs(User::factory()->teacher()->create())
        ->get(route('chat.show', $agentConfig))
        ->assertSuccessful()
        ->assertSeeInOrder(['<option value="gpt-6.2-sol">', '<option value="gpt-6-luna">'], false);
});
