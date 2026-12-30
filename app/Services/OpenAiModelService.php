<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class OpenAiModelService
{
    /**
     * Commonly used models, which are listed first and used when the API request fails.
     */
    public const RECOMMENDED_MODELS = [
        'gpt-6-luna',
        'gpt-6.1-terra',
        'gpt-6.2-sol',
    ];

    /**
     * Models that share the prefix of chat models, but work with images, speech or moderation instead.
     */
    private const NOT_FOR_CHAT = '/-(image|audio|realtime|live|transcribe|whisper|tts|moderation|instruct)(-|$)/';

    /**
     * Fetch a list of available OpenAI model IDs suitable for chat.
     * Falls back to a curated list if the API request fails.
     *
     * @return array<int, string>
     */
    public function listChatModels(): array
    {
        $url = rtrim(config('ai.providers.openai.url', 'https://api.openai.com/v1'), '/');
        /** @var string|null $key */
        $key = config('ai.providers.openai.key');

        if (filled($key)) {
            try {
                $response = Http::baseUrl($url)
                    ->withToken($key)
                    ->timeout(15)
                    ->acceptJson()
                    ->get('models');

                if ($response->ok()) {
                    $ids = collect($response->json('data', []))
                        ->pluck('id')
                        ->filter(fn ($id) => is_string($id))
                        // Rough filter to interactive chat-capable models
                        ->filter(fn (string $id) => str_starts_with($id, 'gpt-') || str_starts_with($id, 'o'))
                        ->reject(fn (string $id) => preg_match(self::NOT_FOR_CHAT, $id) === 1)
                        ->unique()
                        ->values()
                        ->all();

                    if (! empty($ids)) {
                        // Prefer commonly used models near the top if present
                        $priority = self::RECOMMENDED_MODELS;
                        usort($ids, function ($a, $b) use ($priority) {
                            $pa = array_search($a, $priority, true);
                            $pb = array_search($b, $priority, true);
                            if ($pa === false && $pb === false) {
                                return strcmp($a, $b);
                            }
                            if ($pa === false) {
                                return 1;
                            }
                            if ($pb === false) {
                                return -1;
                            }

                            return $pa <=> $pb;
                        });

                        return $ids;
                    }
                }
            } catch (\Throwable $e) {
                // Swallow and fall back below
            }
        }

        // Fallback curated list
        return self::RECOMMENDED_MODELS;
    }
}
