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
