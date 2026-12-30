<?php

use App\Models\AgentConfig;

test('saved agents are switched away from models that shut down', function () {
    $outdated = AgentConfig::factory()->create([
        'allowed_models' => ['gpt-4o', 'gpt-5.4', 'o3-mini', 'gpt-4.1-2025-04-14'],
        'monitoring_model' => 'gpt-4o-mini',
    ]);
    $current = AgentConfig::factory()->create([
        'allowed_models' => ['gpt-5.4-mini', 'gpt-5.2', 'gpt-5-search-api'],
        'monitoring_model' => null,
    ]);

    (require database_path('migrations/2026_12_30_130340_switch_shut_down_agent_models_to_gpt_6_luna.php'))->up();

    expect($outdated->refresh()->allowed_models)->toBe(['gpt-6-luna', 'gpt-5.4'])
        ->and($outdated->monitoring_model)->toBe('gpt-6-luna')
        ->and($current->refresh()->allowed_models)->toBe(['gpt-5.4-mini', 'gpt-5.2', 'gpt-5-search-api'])
        ->and($current->monitoring_model)->toBeNull();
});
