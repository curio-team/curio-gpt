<?php

namespace App\Http\Controllers\Api;

use App\Ai\Agents\CustomAgent;
use App\Http\Controllers\Controller;
use App\Jobs\RunMonitoringAgent;
use App\Models\AgentConfig;
use App\Models\User;
use App\Services\SdApiService;
use App\Services\UsageLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Ai\Files\Document as AiDocument;
use Laravel\Ai\Streaming\Events\Error as StreamError;
use Throwable;

class CustomAgentController extends Controller
{
    public function __construct(
        private readonly SdApiService $sdApiService,
        private readonly UsageLimitService $usageLimits,
    ) {}

    public function agents(Request $request): JsonResponse
    {
        if ($request->user()->isTeacher()) {
            $agents = AgentConfig::orderBy('name')
                ->get(['id', 'name', 'description', 'image_path'])
                ->map(fn (AgentConfig $agent) => [
                    'id' => $agent->id,
                    'name' => $agent->name,
                    'description' => $agent->description,
                    'image_url' => $agent->image_url,
                ]);

            return response()->json($agents);
        }

        $userGroupIds = $this->sdApiService->getPersonalGroupIds();

        $agents = AgentConfig::orderBy('name')
            ->get(['id', 'name', 'description', 'image_path', 'allowed_groups', 'is_enabled', 'available_from', 'available_until'])
            ->filter(fn (AgentConfig $agent) => $agent->isCurrentlyAvailable() && $agent->isAllowedForGroups($userGroupIds))
            ->values()
            ->map(fn (AgentConfig $agent) => [
                'id' => $agent->id,
                'name' => $agent->name,
                'description' => $agent->description,
                'image_url' => $agent->image_url,
            ]);

        return response()->json($agents);
    }

    public function handle(Request $request)
    {
        $validated = $request->validate([
            'prompt' => ['required', 'string', 'max:50000'],
            'agentConfigId' => ['required', 'string', 'size:36'],
            'conversationId' => ['nullable', 'string', 'size:36'],
            'model' => ['nullable', 'string', 'max:100'],
            'branchFrom' => ['nullable', 'array'],
            'branchFrom.conversationId' => ['required_with:branchFrom', 'string', 'size:36'],
            'branchFrom.keepMessageCount' => ['required_with:branchFrom', 'integer', 'min:0'],
        ]);

        $agentConfig = AgentConfig::findOrFail($validated['agentConfigId']);

        if (! $request->user()->isTeacher()) {
            if (! $agentConfig->isCurrentlyAvailable()) {
                abort(403);
            }

            if (! $agentConfig->isAllowedForGroups($this->sdApiService->getPersonalGroupIds())) {
                abort(403);
            }
        }

        $sourceConversationId = $validated['branchFrom']['conversationId'] ?? $validated['conversationId'] ?? null;

        if ($sourceConversationId !== null) {
            $this->ensureConversationIsAccessible($request->user(), $sourceConversationId, $agentConfig);
        }

        $selectedModel = $agentConfig->resolveModel($validated['model'] ?? null);

        if ($this->usageLimits->isExhausted($request->user(), $selectedModel)) {
            return response()->json([
                'type' => 'usage_limit',
                'message' => __('app.chat.usage.limit_reached', ['model' => $selectedModel]),
                'usage' => $this->usageLimits->summary($request->user(), $agentConfig->selectableModels()),
            ], 429);
        }

        $agent = (new CustomAgent($agentConfig->instructions))
            ->forUser($request->user());

        // Enforce turn limit: count existing user messages in the conversation.
        $existingUserTurns = 0;
        if (isset($validated['branchFrom'])) {
            $existingUserTurns = DB::table('agent_conversation_messages')
                ->where('conversation_id', $validated['branchFrom']['conversationId'])
                ->orderBy('id')
                ->limit($validated['branchFrom']['keepMessageCount'])
                ->pluck('role')
                ->filter(fn (string $role) => $role === 'user')
                ->count();
        } elseif ($validated['conversationId'] ?? null) {
            $existingUserTurns = DB::table('agent_conversation_messages')
                ->where('conversation_id', $validated['conversationId'])
                ->where('role', 'user')
                ->count();
        }

        if ($existingUserTurns >= $agentConfig->turn_limit) {
            return response()->json(['type' => 'turn_limit', 'message' => 'Turn limit reached.'], 429);
        }

        $branchedConversationId = null;

        if (isset($validated['branchFrom'])) {
            $branchedConversationId = $this->branchConversation(
                $request->user(),
                $validated['branchFrom']['conversationId'],
                (int) $validated['branchFrom']['keepMessageCount'],
                $agentConfig->id,
            );

            $agent->continue($branchedConversationId, as: $request->user());
        } elseif ($validated['conversationId'] ?? null) {
            $agent->continue($validated['conversationId'], as: $request->user());
        }

        $agentConfigId = $agentConfig->id;

        $attachments = collect($agentConfig->attachments ?? [])
            ->pluck('provider_file_id')
            ->filter()
            ->map(fn (string $id) => AiDocument::fromId($id))
            ->values()
            ->all();

        $stream = $agent->stream(
            $validated['prompt'],
            model: $selectedModel,
            attachments: $attachments,
        );

        $user = $request->user();
        $userId = $user->id;
        $userPrompt = $validated['prompt'];
        $selectableModels = $agentConfig->selectableModels();

        return response()->stream(function () use ($stream, $agentConfigId, $user, $userId, $userPrompt, $branchedConversationId, $selectableModels) {
            // Usage is stored when the response completes. Closing the page early must not make a response free.
            ignore_user_abort(true);

            $conversationId = null;

            $stream->then(function ($response) use (&$conversationId, $agentConfigId, $userId, $userPrompt) {
                $conversationId = $response->conversationId;

                DB::table('agent_conversations')
                    ->where('id', $conversationId)
                    ->whereNull('agent_config_id')
                    ->update(['agent_config_id' => $agentConfigId]);

                // Kick off monitoring agent after response so we have conversation id recorded.
                RunMonitoringAgent::dispatch(
                    agentConfigId: $agentConfigId,
                    userId: $userId,
                    conversationId: $conversationId,
                    userMessage: $userPrompt,
                )->afterResponse();
            });

            try {
                foreach ($stream as $event) {
                    // The SDK throws right after this event. Its message can hold provider account details, so it is only logged.
                    if ($event instanceof StreamError) {
                        continue;
                    }

                    yield 'data: '.((string) $event)."\n\n";
                }
            } catch (Throwable $exception) {
                report($exception);

                // Without a new turn the branch is just a duplicate of the source conversation.
                if ($branchedConversationId !== null && $conversationId === null) {
                    DB::table('agent_conversation_messages')->where('conversation_id', $branchedConversationId)->delete();
                    DB::table('agent_conversations')->where('id', $branchedConversationId)->delete();
                }

                yield 'data: '.json_encode([
                    'type' => 'error',
                    'message' => __('app.errors.unexpected_error'),
                ])."\n\n";
            }

            if ($conversationId) {
                yield 'data: '.json_encode([
                    'type' => 'conversation_id',
                    'conversation_id' => $conversationId,
                ])."\n\n";
            }

            if ($this->usageLimits->appliesTo($user)) {
                yield 'data: '.json_encode([
                    'type' => 'usage',
                    'usage' => $this->usageLimits->summary($user, $selectableModels),
                ])."\n\n";
            }

            yield "data: [DONE]\n\n";
        }, headers: ['Content-Type' => 'text/event-stream']);
    }

    /**
     * Abort unless the user owns the conversation and it belongs to the given agent.
     * Students additionally cannot continue conversations whose history was revoked.
     */
    private function ensureConversationIsAccessible(User $user, string $conversationId, AgentConfig $agentConfig): void
    {
        $conversationQuery = DB::table('agent_conversations')
            ->where('id', $conversationId)
            ->where('participant_id', $user->id);

        if (! $user->isTeacher()) {
            $conversationQuery->whereNull('revoked_at');
        }

        $conversation = $conversationQuery->first();

        abort_if(is_null($conversation), 404);

        // The agent config is only linked once the first response completes, so an unlinked conversation is accepted.
        if ($conversation->agent_config_id !== null && $conversation->agent_config_id !== $agentConfig->id) {
            abort(403);
        }
    }

    /**
     * Create a new conversation branched from an existing one, copying the
     * first $keepMessageCount messages. Returns the new conversation ID.
     */
    private function branchConversation(User $user, string $sourceConversationId, int $keepMessageCount, string $agentConfigId): string
    {
        $sourceConversation = DB::table('agent_conversations')
            ->where('id', $sourceConversationId)
            ->where('participant_id', $user->id)
            ->first();

        abort_if(is_null($sourceConversation), 403);

        $messages = DB::table('agent_conversation_messages')
            ->where('conversation_id', $sourceConversationId)
            ->orderBy('id')
            ->limit($keepMessageCount)
            ->get();

        $newConversationId = (string) Str::uuid7();

        DB::table('agent_conversations')->insert([
            'id' => $newConversationId,
            'participant_type' => $user->getMorphClass(),
            'participant_id' => $user->id,
            'agent_config_id' => $agentConfigId,
            'title' => $sourceConversation->title,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($messages as $message) {
            DB::table('agent_conversation_messages')->insert([
                'id' => (string) Str::uuid7(),
                'conversation_id' => $newConversationId,
                'participant_type' => $message->participant_type,
                'participant_id' => $message->participant_id,
                'agent' => $message->agent,
                'role' => $message->role,
                'content' => $message->content,
                'attachments' => $message->attachments,
                'steps' => $message->steps,
                // The tokens were spent in the source conversation, copying them would count them twice.
                'usage' => '[]',
                'meta' => $message->meta,
                'status' => $message->status,
                'created_at' => $message->created_at,
                'updated_at' => $message->updated_at,
            ]);
        }

        return $newConversationId;
    }
}
