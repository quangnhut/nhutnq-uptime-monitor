<?php

namespace App\Models;

use Database\Factories\TeamInvitationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Notifications\Notifiable;

#[Fillable(['email'])]
class TeamInvitation extends Model
{
    /** @use HasFactory<TeamInvitationFactory> */
    use HasFactory, Notifiable;

    /**
     * How long an invitation link works.
     */
    public const DAYS_TO_ACCEPT = 7;

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Determine whether the link in the invitation no longer works.
     */
    public function isExpired(): bool
    {
        return $this->created_at->addDays(self::DAYS_TO_ACCEPT)->isPast();
    }
}
