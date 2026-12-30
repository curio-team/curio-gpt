<?php

use App\Models\AgentConfig;
use App\Models\User;
use App\Services\SdApiService;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $sdApiService = Mockery::mock(SdApiService::class)->makePartial();
    $sdApiService->shouldReceive('getGroups')->andReturn([]);
    $this->app->instance(SdApiService::class, $sdApiService);

    $this->actingAs(User::factory()->teacher()->create());
});

dataset('pages listing agents', [
    'start page' => 'home',
    'teacher list' => 'teacher.agents.index',
]);

test('an agent with an image shows it', function (string $route) {
    AgentConfig::factory()->create(['name' => 'Rekenmaatje', 'image_path' => 'agent-images/rekenmaatje.png']);

    $this->get(route($route))
        ->assertSuccessful()
        ->assertSee('Rekenmaatje')
        ->assertSee('<img src="'.Storage::disk('public')->url('agent-images/rekenmaatje.png').'"', false);
})->with('pages listing agents');

test('an agent without an image renders no image', function (string $route) {
    AgentConfig::factory()->create(['name' => 'Rekenmaatje', 'image_path' => null]);

    $this->get(route($route))
        ->assertSuccessful()
        ->assertSee('Rekenmaatje')
        ->assertDontSee('<img', false);
})->with('pages listing agents');
