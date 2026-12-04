<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Exceptions\VisionServiceException;
use App\Http\Controllers\Controller;
use App\Http\Requests\EnrollFaceRequest;
use App\Http\Resources\FaceEmbeddingResource;
use App\Models\Employee;
use App\Models\EmployeeFaceEmbedding;
use App\Services\VisionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class FaceEnrollmentController extends Controller
{
    public function store(
        EnrollFaceRequest $request,
        Employee $employee,
        VisionService $visionService,
    ): FaceEmbeddingResource|JsonResponse {
        $image = $request->file('image');

        if ($image === null) {
            abort(Response::HTTP_UNPROCESSABLE_ENTITY, 'File wajah wajib diunggah.');
        }

        try {
            $result = $visionService->enroll(
                (string) $image->get(),
                $image->getClientOriginalName(),
            );

            $embedding = $result['embedding'] ?? null;
            if (! is_array($embedding) || count($embedding) !== 512 || ! array_is_list($embedding)) {
                throw new VisionServiceException('Vision API mengembalikan embedding yang tidak valid.');
            }

            foreach ($embedding as $value) {
                if (! is_numeric($value) || ! is_finite((float) $value)) {
                    throw new VisionServiceException('Vision API mengembalikan embedding yang tidak valid.');
                }
            }
        } catch (VisionServiceException $exception) {
            report($exception);

            return response()->json([
                'message' => 'Layanan enrollment wajah sedang tidak tersedia. Coba lagi nanti.',
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        $faceEmbedding = DB::transaction(function () use ($employee, $embedding, $result): EmployeeFaceEmbedding {
            EmployeeFaceEmbedding::query()
                ->where('employee_id', $employee->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            return EmployeeFaceEmbedding::query()->create([
                'employee_id' => $employee->id,
                'embedding' => json_encode($embedding, JSON_THROW_ON_ERROR),
                'model_version' => (string) ($result['model_version'] ?? 'unknown'),
                'quality_score' => isset($result['quality_score'])
                    ? (float) $result['quality_score']
                    : null,
                'is_active' => true,
            ]);
        });

        return (new FaceEmbeddingResource($faceEmbedding))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
