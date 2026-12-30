<?php

use App\Ai\Agents\CustomAgent;
use App\Jobs\RunMonitoringAgent;
use App\Models\AgentConfig;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Ai\Exceptions\StreamErrorException;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Messages\UserMessage;

beforeEach(function () {
    fakeUserGroups([1]);
    Queue::fake();

    $this->student = User::factory()->student()->create();
    $this->agentConfig = AgentConfig::factory()->create(['allowed_groups' => [1]]);
});

/**
 * Fake OpenAI's streaming API itself, so the SDK parses the stream like it does in production.
 *
 * @param  array<int, array<string, mixed>>  $events
 */
function fakeOpenAiStream(array $events): void
{
    config(['ai.providers.openai.key' => 'test-key', 'ai.conversations.generate_title' => false]);

    Http::preventStrayRequests();
    Http::fake([
        'api.openai.com/*' => Http::response(
            collect($events)->map(fn (array $event) => 'data: '.json_encode($event)."\n\n")->implode(''),
            headers: ['Content-Type' => 'text/event-stream'],
        ),
    ]);
}

test('a completed turn is stored, linked to the agent and sent to the monitoring agent', function () {
    CustomAgent::fake(['Hello from the fake agent.']);

    $content = $this->actingAs($this->student)
        ->postJson('/api/agent', ['prompt' => 'Hi there', 'agentConfigId' => $this->agentConfig->id])
        ->assertOk()
        ->streamedContent();

    $conversation = DB::table('agent_conversations')->sole();
    expect($conversation->participant_id)->toBe($this->student->id)
        ->and($conversation->agent_config_id)->toBe($this->agentConfig->id)
        ->and($content)->toContain('"conversation_id":"'.$conversation->id.'"');

    $this->getJson("/api/conversations/{$conversation->id}/messages")
        ->assertOk()
        ->assertExactJson([
            ['role' => 'user', 'content' => 'Hi there'],
            ['role' => 'assistant', 'content' => 'Hello from the fake agent.'],
        ]);

    Queue::assertPushed(RunMonitoringAgent::class, fn (RunMonitoringAgent $job) => $job->conversationId === $conversation->id
        && $job->userMessage === 'Hi there');
});

test('usage reported by the provider is priced, including cached tokens and dated model names', function () {
    fakeOpenAiStream([
        ['type' => 'response.created', 'response' => ['id' => 'resp_1', 'model' => 'gpt-6-luna-2026-11-20']],
        ['type' => 'response.output_text.delta', 'item_id' => 'msg_1', 'delta' => 'Hello!'],
        ['type' => 'response.completed', 'response' => [
            'id' => 'resp_1',
            'model' => 'gpt-6-luna-2026-11-20',
            'status' => 'completed',
            'output' => [['type' => 'message', 'id' => 'msg_1', 'content' => [['type' => 'output_text', 'text' => 'Hello!']]]],
            'usage' => [
                'input_tokens' => 1_000_000,
                'input_tokens_details' => ['cached_tokens' => 400_000],
                'output_tokens' => 100_000,
                'output_tokens_details' => ['reasoning_tokens' => 0],
            ],
        ]],
    ]);

    $this->actingAs($this->student)
        ->postJson('/api/agent', ['prompt' => 'Hi', 'agentConfigId' => $this->agentConfig->id])
        ->assertOk()
        ->streamedContent();

    // 600k at $0.10, 400k cached at $0.01 and 100k output at $0.50 per million.
    $costs = $this->actingAs(User::factory()->teacher()->create())
        ->get(route('teacher.usage.index'))
        ->assertOk()
        ->viewData('costsOverall');

    expect($costs)->toHaveCount(1)
        ->and($costs[0]['total_tokens'])->toBe(1_100_000)
        ->and($costs[0]['estimated_cost_usd'])->toBe(0.114);
});

test('a provider error reaches the student as a generic message and does not use up a turn', function () {
    Exceptions::fake();
    fakeOpenAiStream([
        ['type' => 'response.created', 'response' => ['id' => 'resp_1', 'model' => 'gpt-4o-2024-11-20']],
        ['type' => 'response.output_text.delta', 'item_id' => 'msg_1', 'delta' => 'Hel'],
        ['type' => 'error', 'code' => 'server_error', 'message' => 'Failure in organization org-secret'],
    ]);

    $content = $this->actingAs($this->student)
        ->postJson('/api/agent', ['prompt' => 'Hi', 'agentConfigId' => $this->agentConfig->id])
        ->assertOk()
        ->streamedContent();

    expect($content)
        ->toContain(json_encode(['type' => 'error', 'message' => __('app.errors.unexpected_error')]))
        ->toContain('[DONE]')
        ->not->toContain('org-secret')
        ->and(DB::table('agent_conversation_messages')->count())->toBe(0);

    Exceptions::assertReported(StreamErrorException::class);
});

test('documents sent with earlier messages are not repeated in the history', function () {
    $conversationId = createConversation($this->student, $this->agentConfig);
    createConversationMessage($conversationId, $this->student, 'user', 'Question 1', attributes: [
        'attachments' => '[{"type":"provider-document","id":"file-deleted","name":null}]',
    ]);

    $messages = (new CustomAgent)->continue($conversationId, as: $this->student)->messages();

    expect($messages)->toHaveCount(1)
        ->and($messages[0])->toBeInstanceOf(Message::class)->not->toBeInstanceOf(UserMessage::class)
        ->and($messages[0]->content)->toBe('Question 1');
});

test('branching copies the kept messages without counting their tokens again', function () {
    CustomAgent::fake(['Answer 2']);
    $usage = json_encode(['input_tokens' => 10, 'output_tokens' => 5]);

    $conversationId = createConversation($this->student, $this->agentConfig);
    createConversationMessage($conversationId, $this->student, 'user', 'Question 1', '00000000-0000-7000-8000-000000000001');
    createConversationMessage($conversationId, $this->student, 'assistant', 'Answer 1', '00000000-0000-7000-8000-000000000002', ['usage' => $usage]);

    $this->actingAs($this->student)
        ->postJson('/api/agent', [
            'prompt' => 'Question 2',
            'agentConfigId' => $this->agentConfig->id,
            'branchFrom' => ['conversationId' => $conversationId, 'keepMessageCount' => 2],
        ])
        ->assertOk()
        ->streamedContent();

    $branch = DB::table('agent_conversation_messages')->where('conversation_id', '!=', $conversationId)->orderBy('id');

    expect($branch->pluck('content')->all())->toBe(['Question 1', 'Answer 1', 'Question 2', 'Answer 2'])
        ->and(DB::table('agent_conversation_messages')->where('usage', $usage)->count())->toBe(1);
});

test('a failed edit does not leave a duplicate conversation behind', function () {
    fakeOpenAiStream([['type' => 'error', 'code' => 'server_error', 'message' => 'Failure']]);

    $conversationId = createConversation($this->student, $this->agentConfig);
    createConversationMessage($conversationId, $this->student, 'user', 'Question 1');

    $this->actingAs($this->student)
        ->postJson('/api/agent', [
            'prompt' => 'Edited question',
            'agentConfigId' => $this->agentConfig->id,
            'branchFrom' => ['conversationId' => $conversationId, 'keepMessageCount' => 1],
        ])
        ->assertOk()
        ->streamedContent();

    expect(DB::table('agent_conversations')->pluck('id')->all())->toBe([$conversationId])
        ->and(DB::table('agent_conversation_messages')->pluck('content')->all())->toBe(['Question 1']);
});
