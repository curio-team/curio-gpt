<?php

namespace App\Models;

use Database\Factories\AgentConfigFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @property-read string|null $image_url
 */
#[Fillable(['name', 'description', 'instructions', 'created_by', 'allowed_groups', 'allowed_models', 'image_path', 'is_enabled', 'history_is_disabled', 'turn_limit', 'available_from', 'available_until', 'monitoring_is_enabled', 'monitoring_instructions', 'monitoring_model', 'attachments'])]
class AgentConfig extends Model
{
    /** @use HasFactory<AgentConfigFactory> */
    use HasFactory;

    /**
     * The model used when the teacher has not restricted the available models.
     */
    public const DEFAULT_MODEL = 'gpt-6-luna';

    /**
     * The "type" of the primary key ID.
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * The attributes that should be cast to native types.
     *
     * @return array{
     *     allowed_groups: 'array',
     *     allowed_models: 'array',
     *     attachments: 'array',
     *     is_enabled: 'boolean',
     *     history_is_disabled: 'boolean',
     *     turn_limit: 'integer',
     *     monitoring_is_enabled: 'boolean'
     * }
     */
    protected function casts(): array
    {
        return [
            'allowed_groups' => 'array',
            'allowed_models' => 'array',
            'attachments' => 'array',
            'is_enabled' => 'boolean',
            'history_is_disabled' => 'boolean',
            'turn_limit' => 'integer',
            'monitoring_is_enabled' => 'boolean',
        ];
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (AgentConfig $model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid7();
            }
        });
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(function () {
            if ($this->image_path) {
                /** @var FilesystemAdapter $disk */
                $disk = Storage::disk('public');

                return $disk->url($this->image_path);
            }

            return null;
        });
    }

    public function isCurrentlyAvailable(): bool
    {
        if (! $this->is_enabled) {
            return false;
        }

        if ($this->available_from === null && $this->available_until === null) {
            return true;
        }

        $now = now()->format('H:i:s');

        if ($this->available_from !== null && $this->available_until !== null) {
            return $now >= $this->available_from && $now <= $this->available_until;
        }

        if ($this->available_from !== null) {
            return $now >= $this->available_from;
        }

        return $now <= $this->available_until;
    }

    /**
     * Describes the daily opening hours for students, or null when the agent is open all day.
     */
    public function openingHoursLabel(): ?string
    {
        $from = $this->available_from === null ? null : substr($this->available_from, 0, 5);
        $until = $this->available_until === null ? null : substr($this->available_until, 0, 5);

        return match (true) {
            $from !== null && $until !== null => __('app.home.open_between', ['from' => $from, 'until' => $until]),
            $from !== null => __('app.home.open_from', ['from' => $from]),
            $until !== null => __('app.home.open_until', ['until' => $until]),
            default => null,
        };
    }

    /**
     * Returns whether a member of the given groups may use this agent.
     *
     * @param  array<int, int|string>  $groupIds
     */
    public function isAllowedForGroups(array $groupIds): bool
    {
        if (empty($this->allowed_groups)) {
            return false;
        }

        return count(array_intersect($this->allowed_groups, $groupIds)) > 0;
    }

    /**
     * Returns the requested model if the teacher allowed it, otherwise the default model.
     */
    public function resolveModel(?string $requestedModel): string
    {
        $allowedModels = $this->allowed_models ?? [];

        if ($requestedModel !== null && in_array($requestedModel, $allowedModels, true)) {
            return $requestedModel;
        }

        return $allowedModels[0] ?? self::DEFAULT_MODEL;
    }

    /**
     * The models a student can chat with on this agent, starting with the one that is selected at first.
     *
     * @return list<string>
     */
    public function selectableModels(): array
    {
        return array_values($this->allowed_models ?? []) ?: [self::DEFAULT_MODEL];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
