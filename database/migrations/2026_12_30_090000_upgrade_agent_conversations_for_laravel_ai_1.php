<?php

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Ai\Migrations\AiMigration;

/**
 * Bring the conversation tables in line with laravel/ai 1.x, keeping all existing chats:
 * - "user_id" becomes the polymorphic "participant_type" and "participant_id".
 * - "tool_calls" and "tool_results" are merged into "steps", and "status" is added.
 */
return new class extends AiMigration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (['agent_conversations', 'agent_conversation_messages'] as $table) {
            // Renaming keeps the existing indexes and the foreign key to the users table.
            $this->schema()->table($table, function (Blueprint $blueprint) {
                $blueprint->renameColumn('user_id', 'participant_id');
            });

            $this->schema()->table($table, function (Blueprint $blueprint) {
                $blueprint->string('participant_type')->nullable();
            });

            $this->query($table)
                ->whereNotNull('participant_id')
                ->update(['participant_type' => (new User)->getMorphClass()]);
        }

        $this->schema()->table('agent_conversation_messages', function (Blueprint $blueprint) {
            $blueprint->longText('steps')->nullable();
            $blueprint->string('status', 25)->default('completed');
        });

        $this->messages()->where('role', '!=', 'assistant')->update(['steps' => '[]']);

        $this->messages()
            ->select('conversation_id')
            ->distinct()
            ->orderBy('conversation_id')
            ->chunk(100, function (Collection $conversations) {
                foreach ($conversations as $conversation) {
                    $this->mergeToolCallsIntoSteps($conversation->conversation_id);
                }
            });

        $this->schema()->table('agent_conversation_messages', function (Blueprint $blueprint) {
            $blueprint->longText('steps')->nullable(false)->change();
        });

        $this->schema()->table('agent_conversation_messages', function (Blueprint $blueprint) {
            $blueprint->dropColumn(['tool_calls', 'tool_results']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->schema()->table('agent_conversation_messages', function (Blueprint $blueprint) {
            $blueprint->text('tool_calls')->nullable();
            $blueprint->text('tool_results')->nullable();
        });

        $this->messages()->update(['tool_calls' => '[]', 'tool_results' => '[]']);

        $this->messages()->where('role', 'assistant')->chunkById(500, function (Collection $messages) {
            foreach ($messages as $message) {
                $calls = collect($this->decode($message->steps))->flatMap(fn (array $step) => $step['tool_calls'] ?? []);

                if ($calls->isEmpty()) {
                    continue;
                }

                $this->messages()->where('id', $message->id)->update([
                    'tool_calls' => $this->encode($calls->map(fn (array $call) => collect($call)->except('result')->all())->all()),
                    'tool_results' => $this->encode($calls->filter(fn (array $call) => array_key_exists('result', $call))->values()->all()),
                ]);
            }
        });

        $this->schema()->table('agent_conversation_messages', function (Blueprint $blueprint) {
            $blueprint->text('tool_calls')->nullable(false)->change();
            $blueprint->text('tool_results')->nullable(false)->change();
        });

        $this->schema()->table('agent_conversation_messages', function (Blueprint $blueprint) {
            $blueprint->dropColumn(['steps', 'status']);
        });

        foreach (['agent_conversations', 'agent_conversation_messages'] as $table) {
            $this->schema()->table($table, function (Blueprint $blueprint) {
                $blueprint->dropColumn('participant_type');
            });

            $this->schema()->table($table, function (Blueprint $blueprint) {
                $blueprint->renameColumn('participant_id', 'user_id');
            });
        }
    }

    /**
     * Rewrite the assistant messages of a conversation as steps, storing each tool result on the call that made it.
     */
    private function mergeToolCallsIntoSteps(string $conversationId): void
    {
        $messages = $this->messages()
            ->where('conversation_id', $conversationId)
            ->where('role', 'assistant')
            ->orderBy('id')
            ->get(['id', 'content', 'tool_calls', 'tool_results']);

        $results = $messages->flatMap(fn (object $message) => $this->decode($message->tool_results))->keyBy('id');

        foreach ($messages as $message) {
            $content = (string) $message->content;

            // The SDK never replays a call without a result, so those are dropped.
            $calls = collect($this->decode($message->tool_calls))
                ->filter(fn (array $call) => $results->has($call['id'] ?? ''))
                ->map(fn (array $call) => [...$call, 'result' => $results[$call['id']]['result'] ?? null])
                ->values()
                ->all();

            $steps = $calls !== [] && $content !== ''
                ? [$this->step('', $calls), $this->step($content)]
                : [$this->step($content, $calls)];

            $this->messages()->where('id', $message->id)->update(['steps' => $this->encode($steps)]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $toolCalls
     * @return array<string, mixed>
     */
    private function step(string $content, array $toolCalls = []): array
    {
        return [
            'content' => $content,
            'tool_calls' => $toolCalls,
            'reasoning' => '',
            'replay_blocks' => [],
            'provider_tool_calls' => [],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function decode(?string $json): array
    {
        return is_array($decoded = json_decode($json ?? '', true)) ? $decoded : [];
    }

    /**
     * @param  array<int, array<string, mixed>>  $value
     */
    private function encode(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function messages(): Builder
    {
        return $this->query('agent_conversation_messages');
    }

    private function query(string $table): Builder
    {
        return DB::connection($this->getConnection())->table($table);
    }

    private function schema(): Illuminate\Database\Schema\Builder
    {
        return Schema::connection($this->getConnection());
    }
};
