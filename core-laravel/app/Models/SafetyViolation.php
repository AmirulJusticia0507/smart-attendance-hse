<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SafetyViolation extends Model
{
    /** @use HasFactory<\Database\Factories\SafetyViolationFactory> */
    use HasFactory;

    protected $fillable = [
        'cctv_camera_id',
        'track_id',
        'violation_type',
        'confidence',
        'detected_at',
        'evidence_path',
        'status',
        'metadata',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'confidence' => 'float',
            'detected_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function camera(): BelongsTo
    {
        return $this->belongsTo(CctvCamera::class, 'cctv_camera_id');
    }
}
