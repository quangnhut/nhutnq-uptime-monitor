<?php

namespace App\Models;

use App\Enums\AlertChannelType;
use Database\Factories\AlertChannelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Notifications\Notifiable;

#[Fillable(['type', 'config'])]
#[Hidden(['config'])]
class AlertChannel extends Model
{
    /** @use HasFactory<AlertChannelFactory> */
    use HasFactory, Notifiable;

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Describe where alerts go, without any secrets.
     */
    public function destination(): string
    {
        return match ($this->type) {
            AlertChannelType::Email => $this->config['email'],
            AlertChannelType::Telegram => "Chat {$this->config['chat_id']}",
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
        ];
    }
}
