<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    /**
     * Bütün rolleri listele.
     */
    public function index(): JsonResponse
    {
        $roles = Role::withCount('users')->get();

        return response()->json($roles);
    }

    /**
     * Yeni rol oluştur.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                'unique:roles,name',
            ],
        ]);

        $role = Role::create($validated);

        return response()->json([
            'message' => 'Rol başarıyla oluşturuldu.',
            'role' => $role,
        ], 201);
    }

    /**
     * Belirli bir rolü göster.
     */
    public function show(Role $role): JsonResponse
    {
        return response()->json(
            $role->load('users')
        );
    }

    /**
     * Rolü güncelle.
     */
    public function update(
        Request $request,
        Role $role
    ): JsonResponse {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('roles', 'name')
                    ->ignore($role->id),
            ],
        ]);

        $role->update($validated);

        return response()->json([
            'message' => 'Rol başarıyla güncellendi.',
            'role' => $role->fresh(),
        ]);
    }

    /**
     * Rolü sil.
     */
    public function destroy(Role $role): JsonResponse
    {
        $role->delete();

        return response()->json([
            'message' => 'Rol başarıyla silindi.',
        ]);
    }
}
