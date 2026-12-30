<?php

use Illuminate\Support\Facades\App;

test('guests can read the privacy policy in every language', function (string $locale) {
    App::setLocale($locale);

    $this->get(route('privacy'))
        ->assertSuccessful()
        ->assertSee(trans('privacy.title', locale: $locale))
        ->assertSee('OpenAI')
        ->assertSee('href="https://www.curio.nl/privacy"', false)
        ->assertSee('href="mailto:privacy@curio.nl"', false);
})->with(['nl', 'en']);
