<?php

use App\Models\AgentConfig;
use App\Models\AgentObservation;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    Carbon::setTestNow('2026-06-15 12:00:00');

    $this->teacher = User::factory()->teacher()->create();
    $this->student = User::factory()->student()->create();
    $this->agentConfig = AgentConfig::factory()->create();

    $this->actingAs($this->teacher);
});

/**
 * Insert a message that was sent the given number of days ago.
 */
function createMessageOfDaysAgo(string $conversationId, User $user, string $content, int $days): void
{
    $sentAt = now()->subDays($days)->subMinute();

    createConversationMessage($conversationId, $user, 'user', $content, attributes: ['created_at' => $sentAt, 'updated_at' => $sentAt]);
}

/**
 * @return list<string>
 */
function remainingMessages(): array
{
    return DB::table('agent_conversation_messages')->orderBy('created_at')->pluck('content')->all();
}

test('the chats page offers to wipe messages older than 30 days', function () {
    $this->get(route('teacher.chats.index'))
        ->assertSuccessful()
        ->assertSee(__('app.teacher.chats.wipe.heading'))
        ->assertSee('name="days"', false)
        ->assertSee('value="30"', false);
});

test('wiping deletes messages older than 30 days by default', function () {
    $conversationId = createConversation($this->student, $this->agentConfig);
    createMessageOfDaysAgo($conversationId, $this->student, 'Old', 30);
    createMessageOfDaysAgo($conversationId, $this->student, 'Recent', 29);

    $this->delete(route('teacher.chats.wipe'))
        ->assertRedirect(route('teacher.chats.index'))
        ->assertSessionHas('success');

    expect(remainingMessages())->toBe(['Recent'])
        ->and(DB::table('agent_conversations')->where('id', $conversationId)->exists())->toBeTrue();
});

test('wiping deletes messages older than the given number of days', function () {
    $conversationId = createConversation($this->student, $this->agentConfig);
    createMessageOfDaysAgo($conversationId, $this->student, 'Old', 7);
    createMessageOfDaysAgo($conversationId, $this->student, 'Recent', 6);

    $this->delete(route('teacher.chats.wipe'), ['days' => '7'])->assertSessionHas('success');

    expect(remainingMessages())->toBe(['Recent']);
});

test('wiping removes conversations left without messages', function () {
    $old = now()->subDays(40);
    $wiped = createConversation($this->student, $this->agentConfig, ['created_at' => $old, 'updated_at' => $old]);
    createMessageOfDaysAgo($wiped, $this->student, 'Old', 40);
    $justStarted = createConversation($this->student, $this->agentConfig);

    $wipedObservation = AgentObservation::forceCreate(['agent_config_id' => $this->agentConfig->id, 'conversation_id' => $wiped, 'content' => 'Stuck']);
    $keptObservation = AgentObservation::forceCreate(['agent_config_id' => $this->agentConfig->id, 'conversation_id' => $justStarted, 'content' => 'Smart']);

    $this->delete(route('teacher.chats.wipe'))->assertSessionHas('success');

    expect(DB::table('agent_conversations')->pluck('id')->all())->toBe([$justStarted])
        ->and($wipedObservation->refresh()->conversation_id)->toBeNull()
        ->and($keptObservation->refresh()->conversation_id)->toBe($justStarted);
});

test('the number of days must be a whole number of at least one day', function (string $days) {
    $conversationId = createConversation($this->student, $this->agentConfig);
    createMessageOfDaysAgo($conversationId, $this->student, 'Old', 400);

    $this->delete(route('teacher.chats.wipe'), ['days' => $days])->assertSessionHasErrors('days');

    expect(remainingMessages())->toBe(['Old']);
})->with(['0', '-5', '1.5', 'alles', '99999']);
