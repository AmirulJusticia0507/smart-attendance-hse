<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Exceptions\VisionServiceException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFaceEnrollmentRequest;
use App\Models\Employee;
use App\Services\VisionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class FaceEnrollmentController extends Controller
{
    public function create(Employee $employee): View
    {
        $employee->load(['faceEmbeddings' => fn ($query) => $query->latest('id')]);

        return view('admin.employees.face', compact('employee'));
    }

    public function store(
        StoreFaceEnrollmentRequest $request,
        Employee $employee,
        VisionService $vision,
    ): RedirectResponse {
        $photo = $request->file('photo');

        try {
            $result = $vision->enroll(
                (string) $photo->get(),
                $photo->getClientOriginalName(),
            );
        } catch (VisionServiceException $exception) {
            return back()->withErrors(['photo' => $exception->getMessage()]);
        }

        DB::transaction(function () use ($employee, $result): void {
            $employee->faceEmbeddings()
                ->where('is_active', true)
                ->update(['is_active' => false]);

            $employee->faceEmbeddings()->create([
                'embedding' => $result['embedding'],
                'model_version' => $result['model_version'] ?? 'insightface',
                'quality_score' => $result['quality_score'] ?? null,
                'is_active' => true,
            ]);
        });

        return redirect()
            ->route('admin.employees.index')
            ->with('status', "Wajah {$employee->full_name} berhasil didaftarkan.");
    }
}
