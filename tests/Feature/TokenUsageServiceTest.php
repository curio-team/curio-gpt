<?php

use App\Models\User;
use App\Services\TokenUsageService;

test('usage stored before and after laravel/ai 1.0 is counted the same way', function (array $usage) {
    $student = User::factory()->student()->create();
    $conversationId = createConversation($student, null);
    createConversationMessage($conversationId, $student, 'assistant', 'Answer', attributes: [
        'usage' => json_encode($usage),
        'meta' => json_encode(['provider' => 'openai', 'model' => 'gpt-4o']),
    ]);

    expect((new TokenUsageService)->usageByUser($student->id)['by_model']->all())->toBe([[
        'model' => 'gpt-4o',
        'input_tokens' => 1000,
        'cached_input_tokens' => 400,
        'output_tokens' => 50,
        'total_tokens' => 1050,
    ]]);
})->with([
    'before 1.0, cached tokens excluded' => [[
        'prompt_tokens' => 600,
        'completion_tokens' => 50,
        'cache_write_input_tokens' => 0,
        'cache_read_input_tokens' => 400,
        'reasoning_tokens' => 20,
    ]],
    'since 1.0, cached tokens included' => [[
        'input_tokens' => 1000,
        'output_tokens' => 50,
        'cache_read_input_tokens' => 400,
        'cache_write_input_tokens' => null,
        'reasoning_tokens' => 20,
    ]],
]);
