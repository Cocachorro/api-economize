<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Transacao;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoriaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $usuarioId = $request->user()->id_usuario;
        $query = Categoria::query()
            ->where(function ($q) use ($usuarioId) {
                $q->where('id_usuario', $usuarioId)
                    ->orWhereNull('id_usuario');
            });
        if ($request->filled('tipo')) {
            $query->where('tipo', $request->query('tipo'));
        }
        $categorias = $query
            ->orderBy('tipo')
            ->orderBy('nome')
            ->get();

        return response()->json($categorias);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $usuarioId = $request->user()->id_usuario;
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:60'],
            'tipo' => ['required', 'in:entrada,saida'],
            'icone' => ['nullable', 'string', 'max:50'],
            'cor' => ['nullable', 'string', 'max:20'],
        ]);

        $jaExiste = Categoria::query()
            ->where('nome', $dados['nome'])
            ->where(function ($q) use ($usuarioId) {
                $q->where('id_usuario', $usuarioId)
                    ->orWhereNull('id_usuario');
            })
            ->exists();

        if ($jaExiste) {
            return response()->json([
                'mensagem' => 'Este nome de categoria já existe.',
            ], 409);
        }

        $categoria = Categoria::create([
            'nome' => $dados['nome'],
            'tipo' => $dados['tipo'],
            'icone' => $dados['icone'] ?? 'pricetag-outline',
            'cor' => $dados['cor'] ?? '#6C757D',
            'id_usuario' => $usuarioId,
        ]);

        return response()->json([
            'mensagem' => 'Categoria criada com sucesso',
            'categoria' => $categoria,
        ], 201);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $usuarioId = $request->user()->id_usuario;
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:60'],
            'tipo' => ['required', 'in:entrada,saida'],
            'icone' => ['nullable', 'string', 'max:50'],
            'cor' => ['nullable', 'string', 'max:20'],
        ]);
        $categoria = Categoria::query()
            ->where('id_categoria', $id)
            ->where('id_usuario', $usuarioId)
            ->first();

        if (! $categoria) {
            return response()->json([
                'mensagem' => 'Categoria inexistente ou padrão do sistema.',
            ], 404);
        }

        $duplicada = Categoria::query()
            ->where('nome', $dados['nome'])
            ->where('id_categoria', '!=', $id)
            ->where(function ($q) use ($usuarioId) {
                $q->where('id_usuario', $usuarioId)
                    ->orWhereNull('id_usuario');
            })
            ->exists();
        if ($duplicada) {
            return response()->json([
                'mensagem' => 'Já existe uma categoria com este nome.',
            ], 409);
        }

        $categoria->update([
            'nome' => $dados['nome'],
            'tipo' => $dados['tipo'],
            'icone' => $dados['icone'] ?? $categoria->icone,
            'cor' => $dados['cor'] ?? $categoria->cor,
        ]);

        return response()->json([
            'mensagem' => 'Categoria atualizada com sucesso!',
            'categoria' => $categoria,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $usuarioId = $request->user()->id_usuario;
        $categoria = Categoria::query()
            ->where('id_categoria', $id)
            ->where('id_usuario', $usuarioId)
            ->first();

        if (! $categoria) {
            return response()->json([
                'mensagem' => 'Categoria não encontrada.',
            ], 404);
        }

        $emUso = Transacao::where('id_categoria', $categoria->id_categoria)->exists();

        if ($emUso) {
            return response()->json([
                'mensagem' => 'Não é possível excluir uma categoria que já possui transações vinculadas.',
            ], 409);
        }

        $categoria->delete();

        return response()->json([
            'mensagem' => 'Categoria excluída com sucesso.',
        ]);
    }
}
