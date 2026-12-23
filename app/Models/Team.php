<?php

namespace App\Models;

use App\Enums\AlertChannelType;
use App\Enums\TeamRole;
use Database\Factories\TeamFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['name'])]
class Team extends Model
{
    /** @use HasFactory<TeamFactory> */
    use HasFactory;

    /**
     * Create a team that the user owns, with email alerts to their own address.
     */
    public static function createFor(User $user): self
    {
        $team = static::create(['name' => Str::limit($user->name, 240, '')."'s team"]);
        $team->users()->attach($user, ['role' => TeamRole::Owner]);
        $team->alertChannels()->create([
            'type' => AlertChannelType::Email,
            'config' => ['email' => $user->email],
            // No extra link: users cannot add monitors before they verify this address.
            'confirmed_at' => now(),
        ]);

        return $team;
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->using(Membership::class)
            ->withPivot('id', 'role')
            ->withTimestamps();
    }

    public function monitors(): HasMany
    {
        return $this->hasMany(Monitor::class);
    }

    public function alertChannels(): HasMany
    {
        return $this->hasMany(AlertChannel::class);
    }

    public function statusPages(): HasMany
    {
        return $this->hasMany(StatusPage::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(TeamInvitation::class);
    }
}
