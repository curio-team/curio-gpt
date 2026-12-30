<?php

return [
    // Define per-model pricing in USD per 1M tokens.
    // Keys can be exact model names or prefix patterns ending with '*'.
    // Standard tier, short context, from https://developers.openai.com/api/docs/pricing
    // as of 2026-12-30. Long context (>272K), cache write and other tiers are not modelled.
    // Models that are shut down or have a shutdown date are left out, so their usage is unpriced.

    'models' => [
        // GPT-6 series
        'gpt-6.3-astra' => [
            'input_per_million' => 8.00,
            'output_per_million' => 40.00,
            'cached_input_per_million' => 0.40,
        ],
        'gpt-6.2-astra' => [
            'input_per_million' => 8.00,
            'output_per_million' => 40.00,
            'cached_input_per_million' => 0.40,
        ],
        'gpt-6.2-sol' => [
            'input_per_million' => 2.00,
            'output_per_million' => 10.00,
            'cached_input_per_million' => 0.10,
        ],
        'gpt-6.1-sol' => [
            'input_per_million' => 2.00,
            'output_per_million' => 10.00,
            'cached_input_per_million' => 0.10,
        ],
        'gpt-6.1-terra' => [
            'input_per_million' => 1.00,
            'output_per_million' => 5.00,
            'cached_input_per_million' => 0.05,
        ],
        'gpt-6-astra' => [
            'input_per_million' => 10.00,
            'output_per_million' => 50.00,
            'cached_input_per_million' => 1.00,
        ],
        'gpt-6-sol' => [
            'input_per_million' => 2.00,
            'output_per_million' => 10.00,
            'cached_input_per_million' => 0.20,
        ],
        'gpt-6-luna' => [
            'input_per_million' => 0.10,
            'output_per_million' => 0.50,
            'cached_input_per_million' => 0.01,
        ],

        // GPT-5.6 and GPT-5.5 series
        'gpt-5.6-sol' => [
            'input_per_million' => 5.00,
            'output_per_million' => 30.00,
            'cached_input_per_million' => 0.50,
        ],
        'gpt-5.6-terra' => [
            'input_per_million' => 2.00,
            'output_per_million' => 12.00,
            'cached_input_per_million' => 0.20,
        ],
        'gpt-5.6-luna' => [
            'input_per_million' => 0.20,
            'output_per_million' => 1.20,
            'cached_input_per_million' => 0.02,
        ],
        'gpt-5.5' => [
            'input_per_million' => 5.00,
            'output_per_million' => 30.00,
            'cached_input_per_million' => 0.50,
        ],
        'gpt-5.5-pro' => [
            'input_per_million' => 30.00,
            'output_per_million' => 180.00,
        ],

        // Chat, Codex and search
        'chat-latest' => [
            'input_per_million' => 5.00,
            'output_per_million' => 30.00,
            'cached_input_per_million' => 0.50,
        ],
        'gpt-5-search-api' => [
            'input_per_million' => 1.25,
            'output_per_million' => 10.00,
            'cached_input_per_million' => 0.125,
        ],

        // Domain-specific models (some require trusted access)
        'gpt-6.2-cyber' => [
            'input_per_million' => 40.00,
            'output_per_million' => 200.00,
            'cached_input_per_million' => 2.00,
        ],
        'gpt-6-cyber' => [
            'input_per_million' => 20.00,
            'output_per_million' => 100.00,
            'cached_input_per_million' => 2.00,
        ],
        'gpt-5.6-cyber' => [
            'input_per_million' => 12.50,
            'output_per_million' => 75.00,
            'cached_input_per_million' => 1.25,
        ],
        'gpt-6-rosalind' => [
            'input_per_million' => 10.00,
            'output_per_million' => 50.00,
            'cached_input_per_million' => 1.00,
        ],
        'gpt-rosalind-research' => [
            'input_per_million' => 5.00,
            'output_per_million' => 25.00,
            'cached_input_per_million' => 0.50,
        ],
        'gpt-rosalind-discovery' => [
            'input_per_million' => 5.00,
            'output_per_million' => 25.00,
            'cached_input_per_million' => 0.50,
        ],
        'gpt-6.3-astra-law' => [
            'input_per_million' => 8.00,
            'output_per_million' => 40.00,
            'cached_input_per_million' => 0.40,
        ],
        'gpt-6.2-astra-law' => [
            'input_per_million' => 8.00,
            'output_per_million' => 40.00,
            'cached_input_per_million' => 0.40,
        ],
        'gpt-6-astra-law' => [
            'input_per_million' => 10.00,
            'output_per_million' => 50.00,
            'cached_input_per_million' => 1.00,
        ],
        'gpt-6.3-astra-healthcare' => [
            'input_per_million' => 8.00,
            'output_per_million' => 40.00,
            'cached_input_per_million' => 0.40,
        ],
        'gpt-6.2-astra-healthcare' => [
            'input_per_million' => 8.00,
            'output_per_million' => 40.00,
            'cached_input_per_million' => 0.40,
        ],
        'gpt-6.2-sol-healthcare' => [
            'input_per_million' => 2.00,
            'output_per_million' => 10.00,
            'cached_input_per_million' => 0.10,
        ],
        'gpt-6.1-sol-healthcare' => [
            'input_per_million' => 2.00,
            'output_per_million' => 10.00,
            'cached_input_per_million' => 0.10,
        ],
        'gpt-6.1-terra-healthcare' => [
            'input_per_million' => 1.00,
            'output_per_million' => 5.00,
            'cached_input_per_million' => 0.05,
        ],
        'gpt-6-astra-healthcare' => [
            'input_per_million' => 10.00,
            'output_per_million' => 50.00,
            'cached_input_per_million' => 1.00,
        ],
        'gpt-6-luna-healthcare' => [
            'input_per_million' => 0.10,
            'output_per_million' => 0.50,
            'cached_input_per_million' => 0.01,
        ],

        // GPT-5.4 series
        'gpt-5.4' => [
            'input_per_million' => 2.50,
            'output_per_million' => 15.00,
            'cached_input_per_million' => 0.25,
        ],
        'gpt-5.4-mini' => [
            'input_per_million' => 0.75,
            'output_per_million' => 4.50,
            'cached_input_per_million' => 0.075,
        ],
        'gpt-5.4-pro' => [
            'input_per_million' => 30.00,
            'output_per_million' => 180.00,
        ],

        // GPT-5.2 series
        'gpt-5.2' => [
            'input_per_million' => 1.75,
            'output_per_million' => 14.00,
            'cached_input_per_million' => 0.175,
        ],
        'gpt-5.2-pro' => [
            'input_per_million' => 21.00,
            'output_per_million' => 168.00,
        ],
    ],
];
