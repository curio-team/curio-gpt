<?php

use App\Ai\Agents\CustomAgent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Ai\Messages\AssistantMessage;
use Laravel\Ai\Messages\ToolResultMessage;

test('conversations stored before laravel/ai 1.0 can still be continued', function () {
    $migration = require database_path('migrations/2026_12_30_090000_upgrade_agent_conversations_for_laravel_ai_1.php');
    $migration->down();

    $student = User::factory()->student()->create();
    $toolCall = ['id' => 'call_1', 'name' => 'Lookup', 'arguments' => ['q' => 'x'], 'result_id' => null];

    DB::table('agent_conversations')->insert([
        ['id' => 'conversation-1', 'user_id' => $student->id, 'title' => 'Old chat'],
        ['id' => 'conversation-2', 'user_id' => null, 'title' => 'Chat of a deleted user'],
    ]);

    foreach ([
        ['user', 'Question 1', [], []],
        ['assistant', 'Answer 1 ✓', [], []],
        ['user', 'Question 2', [], []],
        ['assistant', 'Answer 2', [$toolCall], [[...$toolCall, 'result' => 'Found']]],
    ] as $index => [$role, $content, $toolCalls, $toolResults]) {
        DB::table('agent_conversation_messages')->insert([
            'id' => "message-{$index}",
            'conversation_id' => 'conversation-1',
            'user_id' => $student->id,
            'agent' => CustomAgent::class,
            'role' => $role,
            'content' => $content,
            'attachments' => '[]',
            'tool_calls' => json_encode($toolCalls),
            'tool_results' => json_encode($toolResults),
            'usage' => '[]',
            'meta' => '[]',
        ]);
    }

    $migration->up();

    $this->assertDatabaseHas('agent_conversations', [
        'id' => 'conversation-1',
        'participant_type' => $student->getMorphClass(),
        'participant_id' => $student->id,
    ]);
    $this->assertDatabaseHas('agent_conversations', [
        'id' => 'conversation-2',
        'participant_type' => null,
        'participant_id' => null,
    ]);

    $messages = (new CustomAgent)->continue('conversation-1', as: $student)->messages();

    expect(array_map(fn ($message) => $message->content, $messages))
        ->toBe(['Question 1', 'Answer 1 ✓', 'Question 2', '', null, 'Answer 2'])
        ->and($messages[3])->toBeInstanceOf(AssistantMessage::class)
        ->and($messages[3]->toolCalls[0]->name)->toBe('Lookup')
        ->and($messages[4])->toBeInstanceOf(ToolResultMessage::class)
        ->and($messages[4]->toolResults[0]->result)->toBe('Found');
});
