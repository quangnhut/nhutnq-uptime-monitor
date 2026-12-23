<?php

namespace App\Models;

use App\Enums\MonitorStatus;
use Database\Factories\MonitorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'name',
    'url',
    'interval_seconds',
    'timeout_seconds',
    'expected_status',
    'keyword',
    'is_active',
    'status',
    'consecutive_failures',
    'next_check_at',
    'certificate_expires_at',
    'certificate_alerted_at',
])]
class Monitor extends Model
{
    /** @use HasFactory<MonitorFactory> */
    use HasFactory;

    /**
     * Mirrors the database defaults, so new instances have them before a refresh.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'interval_seconds' => 60,
        'timeout_seconds' => 10,
        'expected_status' => 200,
        'is_active' => true,
        'status' => 'pending',
        'consecutive_failures' => 0,
    ];

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function checks(): HasMany
    {
        return $this->hasMany(Check::class);
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }

    public function maintenanceWindows(): HasMany
    {
        return $this->hasMany(MaintenanceWindow::class);
    }

    public function openIncident(): HasOne
    {
        return $this->hasOne(Incident::class)->whereNull('resolved_at');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'status' => MonitorStatus::class,
            'next_check_at' => 'datetime',
            'certificate_expires_at' => 'datetime',
            'certificate_alerted_at' => 'datetime',
        ];
    }
}
