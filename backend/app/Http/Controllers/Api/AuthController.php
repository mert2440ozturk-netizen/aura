<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        // her yeni kayıt olan kullanıcı varsayılan olarak 'calisan' rolüne sahip olsun" mantığını güvenli bir şekilde kurar
        $employeeRole = Role::firstOrCreate([
            'name' => 'calisan',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'], // Hash işlemi görünmez bir şekilde user.php modelinde yaptım.
            'role_id' => $employeeRole->id,
        ]);

        $token = $user->createToken('auth_token')->plainTextToken; // token oluşturma

        return response()->json([ // daha önce User modelinde tanımladığımız belongsTo ilişkilerini (eager loading ile) yükler.
            'message' => 'kullanıcı başarıyla oluşturuldu.',
            'user' => $user->load('role', 'department'),
            'token' => $token,
        ], 201); // "201 = yeni bir kaynak başarıyla oluşturuldu" anlamına gelir.

    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $validated['email'])->first(); // bu e-postaya sahip kullanıcıyı arar. Bulamazsa null döner.
        if (! $user || ! Hash::check($validated['password'], $user->password)) { // kullanıcının girdiği düz metin şifreyi, veritabanındaki hash'lenmiş şifreyle karşılaştırır.
            throw ValidationException::withMessages([
                'email' => ['e-posta adresi veya parola hatalı'],
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'giriş başarılı',
            'user' => $user->load('role', 'department'),
            'token' => $token,
        ]); // login'de yeni bir kaynak "oluşturulmadığı" için 201 yerine 200 kullanılması doğru. Burada durum kodu belirtilmemiş, yani varsayılan olan 200 OK dönüyor
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'çıkış başarılı',
        ]);
    }
}
