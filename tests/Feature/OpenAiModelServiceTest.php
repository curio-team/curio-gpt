<?php

use App\Services\OpenAiModelService;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['ai.providers.openai.key' => 'test-key']);
});

/**
 * @param  list<string>  $ids
 */
function fakeOpenAiModels(array $ids): void
{
    Http::fake(['*/models' => Http::response(['data' => array_map(fn (string $id) => ['id' => $id], $ids)])]);
}

test('only models that can chat are listed, recommended ones first', function () {
    fakeOpenAiModels(['whisper-1', 'gpt-5.4', 'gpt-6-luna-healthcare', 'gpt-6.2-sol', 'gpt-6-luna']);

    expect(app(OpenAiModelService::class)->listChatModels())
        ->toBe(['gpt-6-luna', 'gpt-6.2-sol', 'gpt-5.4', 'gpt-6-luna-healthcare']);
});

test('models for images, speech and moderation are left out', function (string $id) {
    fakeOpenAiModels(['gpt-6-luna', $id]);

    expect(app(OpenAiModelService::class)->listChatModels())->toBe(['gpt-6-luna']);
})->with([
    'gpt-image-2.6-sunburst',
    'gpt-image-2',
    'gpt-live-1.2',
    'gpt-live-transcribe',
    'gpt-realtime',
    'gpt-realtime-2.1-mini',
    'gpt-realtime-translate',
    'gpt-realtime-whisper',
    'gpt-audio-1.5',
    'gpt-transcribe',
    'gpt-4o-mini-transcribe',
    'gpt-4o-transcribe-diarize',
    'gpt-4o-mini-tts',
    'omni-moderation-latest',
]);

test('the recommended models are listed when OpenAI cannot be reached', function () {
    Http::fake(['*/models' => Http::response(status: 500)]);

    expect(app(OpenAiModelService::class)->listChatModels())->toBe(OpenAiModelService::RECOMMENDED_MODELS);
});
