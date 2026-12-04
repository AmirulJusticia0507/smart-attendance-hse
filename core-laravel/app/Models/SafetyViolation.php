<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\SafetyViolationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SafetyViolation extends Model
{
    /** @use HasFactory<SafetyViolationFactory> */
    use HasFactory;

    /**
     * Jenis pelanggaran APD yang dihasilkan model deteksi.
     *
     * @var list<string>
     */
    public const VIOLATION_TYPES = ['no-helmet', 'no-vest'];

    /**
     * Status tindak lanjut pelanggaran.
     *
     * @var list<string>
     */
    public const STATUSES = ['open', 'acknowledged', 'resolved'];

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
