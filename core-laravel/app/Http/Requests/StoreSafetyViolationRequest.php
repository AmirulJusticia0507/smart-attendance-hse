<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\SafetyViolation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSafetyViolationRequest extends FormRequest
{
    /**
     * Autentikasi ditangani middleware `internal.token`, bukan user session.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'camera_id' => ['required', 'integer', Rule::exists('cctv_cameras', 'id')],
            'track_id' => ['nullable', 'string', 'max:64'],
            'violation_type' => ['required', 'string', Rule::in(SafetyViolation::VIOLATION_TYPES)],
            'confidence' => ['required', 'numeric', 'between:0,1'],
            'detected_at' => ['required', 'date'],
            'evidence' => ['required', 'image', 'mimes:jpeg,jpg,png', 'max:5120'],
        ];
    }
}
