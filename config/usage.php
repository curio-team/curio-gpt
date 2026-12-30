<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Limit Period
    |--------------------------------------------------------------------------
    |
    | How often a student's token usage starts again from zero: every "day",
    | "week" (on Monday) or "month". Extra tokens granted by a teacher are
    | valid until the end of the period in which they were granted.
    |
    */

    'period' => env('USAGE_LIMIT_PERIOD', 'day'),

    /*
    |--------------------------------------------------------------------------
    | Default Token Limit
    |--------------------------------------------------------------------------
    |
    | The number of tokens (input and output together) each student may use
    | per period on each model. Teachers can set a different limit for a
    | model on the usage limits page. Leave empty for no default limit.
    |
    */

    'default_token_limit' => env('USAGE_DEFAULT_TOKEN_LIMIT', 250_000),

];
