<?php

namespace App\Models;

use App\Enums\AlertChannelType;
use Database\Factories\AlertChannelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Notifications\Notifiable;

#[Fillable(['type', 'config', 'confirmed_at'])]
#[Hidden(['config'])]
class AlertChannel extends Model
{
    /** @use HasFactory<AlertChannelFactory> */
    use HasFactory, Notifiable;

    /**
     * How long a confirmation link works.
     */
    public const DAYS_TO_CONFIRM = 3;

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Only channels whose owner agreed to receive alerts.
     */
    #[Scope]
    protected function confirmed(Builder $query): void
    {
        $query->whereNotNull('confirmed_at');
    }

    /**
     * Describe where alerts go, without any secrets.
     */
    public function destination(): string
    {
        return match ($this->type) {
            AlertChannelType::Email => $this->config['email'],
            AlertChannelType::Telegram => "Chat {$this->config['chat_id']}",
            // The rest of the URL is often a secret.
            AlertChannelType::Webhook => parse_url($this->config['webhook_url'], PHP_URL_HOST),
        };
    }

    /**
     * Get the address that email alerts are sent to.
     */
    public function routeNotificationForMail(): ?string
    {
        return $this->config['email'] ?? null;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AlertChannelType::class,
            'config' => 'encrypted:array',
            'confirmed_at' => 'datetime',
        ];
    }
}
