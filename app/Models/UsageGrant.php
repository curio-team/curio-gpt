<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\UsageGrantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Extra tokens a teacher gave one student on one model, on top of the limit, until it expires.
 *
 * @property string $user_id
 * @property string $model
 * @property int $tokens
 * @property string|null $reason
 * @property CarbonImmutable $expires_at
 */
#[Fillable(['user_id', 'model', 'tokens', 'reason', 'granted_by', 'expires_at'])]
class UsageGrant extends Model
{
    /** @use HasFactory<UsageGrantFactory> */
    use HasFactory;

    /**
     * The attributes that should be cast to native types.
     *
     * @return array{tokens: 'integer', expires_at: 'immutable_datetime'}
     */
    protected function casts(): array
    {
        return [
            'tokens' => 'integer',
            'expires_at' => 'immutable_datetime',
        ];
    }

    /**
     * Only the grants that still add to a student's limit.
     *
     * @param  Builder<UsageGrant>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('expires_at', '>', now());
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }
}
