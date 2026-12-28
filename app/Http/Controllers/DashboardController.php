<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function dashboard(Request $request): JsonResponse
    {
        $usuarioId = $request->user()->id_usuario;
        $dados = $request->validate([
            'ano' => ['nullable', 'integer', 'between:1900,2200'],
            'mes' => ['nullable', 'integer', 'between:1,12'],
        ]);
        $ano = (int) ($dados['ano'] ?? now()->year);
        $mes = (int) ($dados['mes'] ?? now()->month);

        $resumoSaldo = DB::table('transacoes')
            ->where('id_usuario', $usuarioId)
            ->whereYear('data_transacao', $ano)
            ->whereMonth('data_transacao', $mes)
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN tipo = 'entrada' THEN valor ELSE 0 END), 0) AS total_entradas,
                COALESCE(SUM(CASE WHEN tipo = 'saida' THEN valor ELSE 0 END), 0) AS total_saidas"
            )
            ->first();
        $totalEntradas = (float) ($resumoSaldo?->total_entradas ?? 0);
        $totalSaidas = (float) ($resumoSaldo?->total_saidas ?? 0);
        $saldo = round($totalEntradas - $totalSaidas, 2);

        $infoSaidas = DB::table('transacoes as t')
            ->join('categorias as c', 't.id_categoria', '=', 'c.id_categoria')
            ->where('t.id_usuario', $usuarioId)
            ->whereYear('t.data_transacao', $ano)
            ->whereMonth('t.data_transacao', $mes)
            ->where('t.tipo', 'saida')
            ->selectRaw(
                'COUNT(t.id_transacao) AS quantidade,
                SUM(t.valor) AS total,
                c.id_categoria,
                c.nome,
                c.icone,
                c.cor'
            )
            ->groupBy('c.id_categoria', 'c.nome', 'c.icone', 'c.cor')
            ->orderByDesc('total')
            ->get();

        $gastosCategorias = $infoSaidas->map(function ($item) use ($totalSaidas) {
            $quantidade = (int) $item->quantidade;
            $total = (float) $item->total;
            $percentual = 0;
            if ($totalSaidas > 0) {
                $percentual = round(($total / $totalSaidas) * 100, 2);
            }

            return [
                ...(array) $item,
                'quantidade' => $quantidade,
                'total' => $total,
                'percentual' => $percentual,
            ];
        });

        return response()->json([
            'mensagem' => 'Busca de dashboard realizada com sucesso.',
            'periodo' => [
                'ano' => $ano,
                'mes' => $mes,
            ],
            'resumo' => [
                'total_entradas' => $totalEntradas,
                'total_saidas' => $totalSaidas,
                'saldo' => $saldo,
            ],
            'gastos_por_categoria' => $gastosCategorias,
        ]);
    }
}
