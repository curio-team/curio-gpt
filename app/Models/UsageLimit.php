<?php

namespace App\Models;

use Database\Factories\UsageLimitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * The number of tokens each student may use per period on one model, replacing the default limit.
 *
 * @property string $model
 * @property int $tokens
 */
#[Fillable(['model', 'tokens', 'updated_by'])]
class UsageLimit extends Model
{
    /** @use HasFactory<UsageLimitFactory> */
    use HasFactory;

    /**
     * The limit of every model that has one.
     *
     * @return array<string, int>
     */
    public static function tokensByModel(): array
    {
        return self::all(['model', 'tokens'])
            ->mapWithKeys(fn (self $limit) => [$limit->model => $limit->tokens])
            ->all();
    }

    /**
     * The attributes that should be cast to native types.
     *
     * @return array{tokens: 'integer'}
     */
    protected function casts(): array
    {
        return [
            'tokens' => 'integer',
        ];
    }
}
