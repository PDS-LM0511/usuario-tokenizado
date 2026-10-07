<?php

namespace App\Http\Controllers;

use App\Models\Token;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function index(): JsonResponse
    {
        $users = User::query()->get();

        return response()->json([
            'success' => true,
            'message' => 'Usuarios obtenidos correctamente',
            'data' => $users,
        ]);
    }

    public function create(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Usuario creado correctamente',
            'data' => $user,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::query()->where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Credenciales incorrectas',
                'data' => null,
            ], 401);
        }

        Token::query()->where('user_id', $user->id)->delete();

        $token = hash('sha256', Str::random(64));
        Token::create([
            'user_id' => $user->id,
            'token' => $token,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Login correcto',
            'data' => $token,
        ]);
    }

    public function updateName(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'size:64'],
            'name' => ['required', 'string', 'max:255'],
        ]);

        $tokenRecord = Token::query()->where('token', $data['token'])->first();

        if (! $tokenRecord) {
            return response()->json([
                'success' => false,
                'message' => 'Token inválido o expirado',
                'data' => null,
            ], 401);
        }

        $user = $tokenRecord->user;
        $user->name = $data['name'];
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Nombre actualizado correctamente',
            'data' => $user,
        ]);
    }
}
