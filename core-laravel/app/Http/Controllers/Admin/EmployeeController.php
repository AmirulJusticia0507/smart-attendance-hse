<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Contracts\View\View;

class EmployeeController extends Controller
{
    public function index(): View
    {
        $employees = Employee::query()
            ->withCount([
                'faceEmbeddings as active_face_embeddings_count' => fn ($query) => $query->where('is_active', true),
            ])
            ->latest()
            ->paginate(20);

        return view('admin.employees.index', compact('employees'));
    }
}
