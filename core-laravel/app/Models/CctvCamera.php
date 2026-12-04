<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CctvCamera extends Model
{
    /** @use HasFactory<\Database\Factories\CctvCameraFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'location',
        'rtsp_url',
        'is_active',
        'last_seen_at',
    ];

    protected $hidden = [
        'rtsp_url',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }

    public function safetyViolations(): HasMany
    {
        return $this->hasMany(SafetyViolation::class);
    }
}
