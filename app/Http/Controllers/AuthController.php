<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:usuarios,email'],
            'senha' => ['required', 'string', 'min:6'],
        ]);
        $usuario = User::create($dados);
        $token = $usuario->createToken('economize-app')->plainTextToken;

        return response()->json([
            'mensagem' => 'Usuário cadastrado com sucesso!',
            'usuario' => $usuario,
            'token' => $token,
        ], 201);
    }

    public function login(Request $request)
    {
        $dados = $request->validate([
            'email' => ['required', 'email'],
            'senha' => ['required', 'string'],
        ]);

        $usuario = User::where('email', $dados['email'])->first();
        if (! $usuario || ! Hash::check($dados['senha'], $usuario->senha)) {
            return response()->json([
                'mensagem' => 'E-mail ou senha inválidos',
            ], 401);
        }
        $token = $usuario->createToken('economize-app')->plainTextToken;

        return response()->json([
            'mensagem' => 'Login realizado com sucesso!',
            'usuario' => $usuario,
            'token' => $token,
        ], 200);
    }

    public function me(Request $request)
    {
        return response()->json($request->user());
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'mensagem' => 'Logout realizado com sucesso!',
        ]);
    }
}
