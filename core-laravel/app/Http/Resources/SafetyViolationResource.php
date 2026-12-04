<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\SafetyViolation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SafetyViolation */
class SafetyViolationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'camera_id' => $this->cctv_camera_id,
            'track_id' => $this->track_id,
            'violation_type' => $this->violation_type,
            'confidence' => $this->confidence,
            'detected_at' => $this->detected_at?->toIso8601String(),
            'evidence_path' => $this->evidence_path,
            'status' => $this->status,
        ];
    }
}
