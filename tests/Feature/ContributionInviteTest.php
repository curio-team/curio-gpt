<?php

use App\Models\AgentConfig;
use App\Models\User;

test('every page says who made the app and links to the repository and privacy policy', function (Closure $url, int $status) {
    $this->actingAs(User::factory()->teacher()->create())
        ->get($url())
        ->assertStatus($status)
        ->assertSee(__('app.about.made_by'))
        ->assertSee(__('app.about.contribute_on_github'))
        ->assertSee('href="https://github.com/curio-team/curio-gpt"', false)
        ->assertSee('href="'.route('privacy').'"', false);
})->with([
    'start page' => [fn () => route('home'), 200],
    'chat' => [fn () => route('chat.show', AgentConfig::factory()->create()), 200],
    'teacher area' => [fn () => route('teacher.observations.index'), 200],
    'error page' => [fn () => '/does-not-exist', 404],
]);

test('the start page invites students to report bugs and ideas', function () {
    fakeUserGroups([]);

    $this->actingAs(User::factory()->student()->create())
        ->get(route('home'))
        ->assertSuccessful()
        ->assertSee(__('app.about.invitation'))
        ->assertSee('href="https://github.com/curio-team/curio-gpt/issues"', false);
});
