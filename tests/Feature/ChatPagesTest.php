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
