<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\IncidentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['started_at', 'resolved_at', 'cause'])]
class Incident extends Model
{
    /** @use HasFactory<IncidentFactory> */
    use HasFactory;

    public function monitor(): BelongsTo
    {
        return $this->belongsTo(Monitor::class);
    }

    /**
     * Describe how long the incident lasted, such as "1 hour 5 minutes".
     *
     * @return string|null Null while the incident is open.
     */
    public function duration(): ?string
    {
        if (! $this->resolved_at) {
            return null;
        }

        return $this->started_at->diffForHumans(
            $this->resolved_at,
            ['syntax' => CarbonInterface::DIFF_ABSOLUTE, 'parts' => 2],
        );
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }
}
