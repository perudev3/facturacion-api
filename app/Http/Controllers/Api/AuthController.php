<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create($data);

        return $this->ok([
            'user' => $user->only('id', 'name', 'email'),
            'token' => $user->createToken('panel', ['panel'])->plainTextToken,
        ], 'Usuario registrado.', 201);
    }

    public function index()
    {
        return $this->ok(User::query()->with('plan')->select('id', 'name', 'email', 'plan_id', 'plan_starts_at', 'plan_ends_at', 'created_at')->latest()->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
        ]);

        abort_unless(Plan::whereKey($data['plan_id'])->where('active', true)->exists(), 422, 'El plan seleccionado no está activo.');

        $user = User::create($data);

        return $this->ok($user->only('id', 'name', 'email', 'plan_id', 'created_at'), 'Usuario del panel creado correctamente.', 201);
    }

    public function updatePanelUser(Request $request, User $user)
    {
        abort_if(strtolower((string) $user->email) === 'peru.dev3@gmail.com', 403, 'La cuenta superadministradora no se puede modificar desde este módulo.');

        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->password = $data['password'];
        $user->save();
        $user->tokens()->delete();

        return $this->ok($user->only('id', 'name', 'email'), 'Contraseña actualizada. Se cerraron las sesiones anteriores del usuario.');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => 'Credenciales incorrectas.']);
        }

        return $this->ok([
            'user' => $user->only('id', 'name', 'email'),
            'token' => $user->createToken($data['device'] ?? 'panel', ['panel'])->plainTextToken,
        ], 'Sesión iniciada.');
    }

    public function me(Request $request)
    {
        return $this->ok($request->user()->only('id', 'name', 'email'));
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return $this->ok(null, 'Sesión cerrada.');
    }
}
