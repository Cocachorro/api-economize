<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Transacao;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransacaoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $usuarioId = $request->user()->id_usuario;
        $dados = $request->validate([
            'ano' => ['nullable', 'integer', 'between:1900,2200'],
            'mes' => ['nullable', 'integer', 'between:1,12'],
            'id_categoria' => ['nullable', 'integer'],
            'tipo' => ['nullable', 'in:entrada,saida'],
        ]);
        $query = Transacao::with('categoria')->where('id_usuario', $usuarioId);
        if ($request->filled('ano')) {
            $query->whereYear('data_transacao', $dados['ano']);
        }
        if ($request->filled('mes')) {
            $query->whereMonth('data_transacao', $dados['mes']);
        }
        if ($request->filled('id_categoria')) {
            $query->where('id_categoria', $dados['id_categoria']);
        }
        if ($request->filled('tipo')) {
            $query->where('tipo', $dados['tipo']);
        }

        $transacoes = $query->orderByDesc('data_transacao')->orderByDesc('id_transacao')->get();

        return response()->json([
            'mensagem' => 'Busca de transações feita com sucesso!',
            'transacoes' => $transacoes,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $usuarioId = $request->user()->id_usuario;
        $dados = $request->validate([
            'id_categoria' => ['required', 'integer'],
            'descricao' => ['required', 'string', 'max:150'],
            'valor' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'tipo' => ['required', 'string', 'in:entrada,saida'],
            'data_transacao' => ['required', 'date_format:Y-m-d'],
        ]);
        $categoria = Categoria::query()
            ->where('id_categoria', $dados['id_categoria'])
            ->where(function ($q) use ($usuarioId) {
                $q->where('id_usuario', $usuarioId)
                    ->orWhereNull('id_usuario');
            })
            ->first();

        if (! $categoria) {
            return response()->json([
                'mensagem' => 'Categoria inválida.',
            ], 404);
        }
        if ($categoria->tipo !== $dados['tipo']) {
            return response()->json([
                'mensagem' => 'Tipo da categoria inválido.',
            ], 400);
        }
        $transacao = Transacao::create([
            'id_usuario' => $usuarioId,
            'id_categoria' => $dados['id_categoria'],
            'descricao' => $dados['descricao'],
            'valor' => $dados['valor'],
            'tipo' => $dados['tipo'],
            'data_transacao' => $dados['data_transacao'],
        ]);

        $transacao->load('categoria');

        return response()->json([
            'mensagem' => 'Transação criada com sucesso!',
            'transacao' => $transacao,
        ], 201);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $usuarioId = $request->user()->id_usuario;
        $dados = $request->validate([
            'id_categoria' => ['required', 'integer'],
            'descricao' => ['required', 'string', 'max:150'],
            'valor' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'tipo' => ['required', 'string', 'in:entrada,saida'],
            'data_transacao' => ['required', 'date_format:Y-m-d'],
        ]);
        $transacao = Transacao::query()
            ->where('id_transacao', $id)
            ->where('id_usuario', $usuarioId)
            ->first();
        if (! $transacao) {
            return response()->json([
                'mensagem' => 'Transação não encontrada.',
            ], 404);
        }
        $categoria = Categoria::query()
            ->where('id_categoria', $dados['id_categoria'])
            ->where(function ($q) use ($usuarioId) {
                $q->where('id_usuario', $usuarioId)
                    ->orWhereNull('id_usuario');
            })
            ->first();

        if (! $categoria) {
            return response()->json([
                'mensagem' => 'Categoria inválida.',
            ], 404);
        }
        if ($categoria->tipo !== $dados['tipo']) {
            return response()->json([
                'mensagem' => 'Tipo da categoria inválido.',
            ], 400);
        }
        $transacao->update([
            'id_categoria' => $dados['id_categoria'],
            'descricao' => $dados['descricao'],
            'valor' => $dados['valor'],
            'tipo' => $dados['tipo'],
            'data_transacao' => $dados['data_transacao'],
        ]);

        $transacao->load('categoria');

        return response()->json([
            'mensagem' => 'Transação alterada com sucesso!',
            'transacao' => $transacao,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $usuarioId = $request->user()->id_usuario;
        $transacao = Transacao::query()
            ->where('id_transacao', $id)
            ->where('id_usuario', $usuarioId)
            ->first();
        if (! $transacao) {
            return response()->json([
                'mensagem' => 'Transação não encontrada.',
            ], 404);
        }
        $transacao->delete();

        return response()->json([
            'mensagem' => 'Transação apagada com sucesso!',
        ]);
    }
}
