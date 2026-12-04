<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Internal;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSafetyViolationRequest;
use App\Http\Resources\SafetyViolationResource;
use App\Jobs\SendSafetyViolationAlert;
use App\Models\CctvCamera;
use App\Models\SafetyViolation;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class SafetyViolationController extends Controller
{
    public function store(StoreSafetyViolationRequest $request): JsonResponse
    {
        $validated = $request->safe()->except('evidence');

        $camera = CctvCamera::query()->findOrFail($validated['camera_id']);

        $disk = (string) config('filesystems.default', 's3');
        $evidencePath = $request->file('evidence')->store(
            'safety-violations/'.now()->format('Y/m/d'),
            $disk,
        );

        if (! is_string($evidencePath) || $evidencePath === '') {
            return response()->json([
                'message' => 'Bukti pelanggaran tidak berhasil disimpan.',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        try {
            $violation = DB::transaction(function () use ($camera, $validated, $evidencePath): SafetyViolation {
                $violation = SafetyViolation::query()->create([
                    'cctv_camera_id' => $camera->id,
                    'track_id' => $validated['track_id'] ?? null,
                    'violation_type' => $validated['violation_type'],
                    'confidence' => $validated['confidence'],
                    'detected_at' => $validated['detected_at'],
                    'evidence_path' => $evidencePath,
                    'status' => 'open',
                    'metadata' => [
                        'camera_name' => $camera->name,
                        'camera_location' => $camera->location,
                    ],
                ]);

                $camera->forceFill(['last_seen_at' => now()])->save();

                return $violation;
            });
        } catch (Throwable $exception) {
            Storage::disk($disk)->delete($evidencePath);

            throw $exception;
        }

        SendSafetyViolationAlert::dispatch($violation->id);

        return (new SafetyViolationResource($violation))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
