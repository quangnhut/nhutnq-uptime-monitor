<?php

namespace App\Models;

use Database\Factories\CheckFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['is_success', 'status_code', 'response_ms', 'error', 'checked_at'])]
class Check extends Model
{
    /** @use HasFactory<CheckFactory> */
    use HasFactory;

    public $timestamps = false;

    public function monitor(): BelongsTo
    {
        return $this->belongsTo(Monitor::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_success' => 'boolean',
            'checked_at' => 'datetime',
        ];
    }
}
