<?php

namespace App\Ai\Agents;

use Laravel\Ai\Concerns\RemembersConversations;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Messages\UserMessage;
use Laravel\Ai\Promptable;
use Stringable;

class CustomAgent implements Agent, Conversational, HasTools
{
    use Promptable;
    use RemembersConversations {
        messages as private rememberedMessages;
    }

    public function __construct(
        private string $agentInstructions = 'You are a helpful assistant.',
    ) {}

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return $this->agentInstructions;
    }

    /**
     * Get the conversation so far, without attachments.
     *
     * The agent's documents are sent along with every prompt. Repeating them for each earlier
     * message multiplies the token usage, and breaks the chat once a document is deleted.
     *
     * @return Message[]
     */
    public function messages(): iterable
    {
        return collect($this->rememberedMessages())
            ->map(fn (Message $message): Message => $message instanceof UserMessage
                ? new Message('user', $message->content)
                : $message)
            ->all();
    }

    /**
     * Get the tools available to the agent.
     *
     * @return list<Tool>
     */
    public function tools(): iterable
    {
        return [];
    }
}
