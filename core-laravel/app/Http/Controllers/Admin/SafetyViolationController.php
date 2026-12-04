<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CctvCamera;
use App\Models\SafetyViolation;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SafetyViolationController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $violations = $this->filteredQuery($filters)
            ->with('camera')
            ->paginate(25)
            ->withQueryString();

        $cameras = CctvCamera::query()->orderBy('name')->get(['id', 'name', 'location']);

        return view('admin.safety-violations.index', [
            'violations' => $violations,
            'cameras' => $cameras,
            'filters' => $filters,
            'stats' => [
                'today' => SafetyViolation::query()->whereDate('detected_at', today())->count(),
                'open' => SafetyViolation::query()->where('status', 'open')->count(),
                'cameras' => CctvCamera::query()->where('is_active', true)->count(),
            ],
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $filters = $this->validatedFilters($request);

        $violations = $this->filteredQuery($filters)
            ->with('camera')
            ->limit(50)
            ->get();

        return response()->json([
            'data' => $violations
                ->map(fn (SafetyViolation $violation): array => $this->toArray($violation))
                ->all(),
            'generated_at' => now()->toIso8601String(),
        ]);
    }

    /**
     * @return array{camera_id?: int|null, date_from?: string|null, date_to?: string|null, status?: string|null}
     */
    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'camera_id' => ['nullable', 'integer', 'exists:cctv_cameras,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'status' => ['nullable', 'in:'.implode(',', SafetyViolation::STATUSES)],
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<SafetyViolation>
     */
    private function filteredQuery(array $filters): Builder
    {
        return SafetyViolation::query()
            ->when($filters['camera_id'] ?? null, fn (Builder $query, int|string $cameraId): Builder => $query->where('cctv_camera_id', $cameraId))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('detected_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('detected_at', '<=', $date))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->latest('detected_at');
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(SafetyViolation $violation): array
    {
        return [
            'id' => $violation->id,
            'camera_id' => $violation->cctv_camera_id,
            'violation_type' => $violation->violation_type,
            'confidence' => $violation->confidence,
            'status' => $violation->status,
            'track_id' => $violation->track_id,
            'detected_at' => $violation->detected_at?->toIso8601String(),
            'detected_at_label' => $violation->detected_at?->format('d M Y H:i'),
            'camera' => $violation->camera?->name,
            'location' => $violation->camera?->location,
            'evidence_url' => $this->evidenceUrl($violation->evidence_path),
        ];
    }

    private function evidenceUrl(?string $path): ?string
    {
        if ($path === null) {
            return null;
        }

        $disk = Storage::disk((string) config('filesystems.default', 's3'));

        try {
            return $disk->temporaryUrl($path, now()->addMinutes(30));
        } catch (Throwable) {
            try {
                return $disk->url($path);
            } catch (Throwable) {
                return null;
            }
        }
    }
}
