<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    /**
     * Bütün departmanları listele.
     */
    public function index(): JsonResponse
    {
        $departments = Department::withCount('users')->get();

        return response()->json($departments);
    }

    /**
     * Yeni departman oluştur.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                'unique:departments,name',
            ],
        ]);

        $department = Department::create($validated);

        return response()->json([
            'message' => 'Departman başarıyla oluşturuldu.',
            'department' => $department,
        ], 201);
    }

    /**
     * Belirli bir departmanı göster.
     */
    public function show(Department $department): JsonResponse
    {
        return response()->json(
            $department->load('users')
        );
    }

    /**
     * Departmanı güncelle.
     */
    public function update(
        Request $request,
        Department $department
    ): JsonResponse {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('departments', 'name')
                    ->ignore($department->id),
            ],
        ]);

        $department->update($validated);

        return response()->json([
            'message' => 'Departman başarıyla güncellendi.',
            'department' => $department->fresh(),
        ]);
    }

    /**
     * Departmanı sil.
     */
    public function destroy(Department $department): JsonResponse
    {
        $department->delete();

        return response()->json([
            'message' => 'Departman başarıyla silindi.',
        ]);
    }
}
