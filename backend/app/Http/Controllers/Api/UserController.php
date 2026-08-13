<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', User::class);

        $query = User::with(['role', 'department']);

        if ($request->user()->role?->name !== 'admin') {
            $query->where(
                'department_id',
                $request->user()->department_id
            );
        }

        return response()->json($query->get());
    }

    /**
     * Yeni kullanıcı oluştur.
     */
    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', User::class);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email',
            ],
            'password' => [
                'required',
                'string',
                'min:8',
            ],
            'role_id' => [
                'nullable',
                'exists:roles,id',
            ],
            'department_id' => [
                'nullable',
                'exists:departments,id',
            ],
        ]);

        $user = User::create($validated);

        return response()->json([
            'message' => 'Kullanıcı başarıyla oluşturuldu.',
            'user' => $user->load(['role', 'department']),
        ], 201);
    }

    /**
     * Belirli bir kullanıcıyı göster.
     */
    public function show(User $user): JsonResponse
    {
        Gate::authorize('view', $user);

        return response()->json(
            $user->load(['role', 'department'])
        );
    }

    /**
     * Belirli bir kullanıcıyı güncelle.
     */
    public function update(
        Request $request,
        User $user
    ): JsonResponse {
        Gate::authorize('update', $user);

        $rules = [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => [
                'sometimes',
                'required',
                'string',
                'min:8',
            ],
        ];

        /*
         * Rol ve departman değiştirme yetkisi yalnızca
         * sistem yöneticisine aittir.
         */
        if ($request->user()->role?->name === 'admin') {
            $rules['role_id'] = [
                'sometimes',
                'nullable',
                'exists:roles,id',
            ];

            $rules['department_id'] = [
                'sometimes',
                'nullable',
                'exists:departments,id',
            ];
        } else {
            /*
             * Kurum yöneticisinin rol veya departman
             * değiştirmeye çalışması doğrulama hatası üretir.
             */
            $rules['role_id'] = ['prohibited'];
            $rules['department_id'] = ['prohibited'];
        }

        $validated = $request->validate($rules);

        $user->update($validated);

        return response()->json([
            'message' => 'Kullanıcı başarıyla güncellendi.',
            'user' => $user
                ->fresh()
                ->load(['role', 'department']),
        ]);
    }

    /**
     * Belirli bir kullanıcıyı sil.
     */
    public function destroy(User $user): JsonResponse
    {
        Gate::authorize('delete', $user);

        $user->tokens()->delete();
        $user->delete();

        return response()->json([
            'message' => 'Kullanıcı başarıyla silindi.',
        ]);
    }
}
