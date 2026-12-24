<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

#[Fillable(['descricao', 'valor', 'tipo', 'data_transacao', 'id_usuario', 'id_categoria'])]
class Transacao extends Model
{
    protected $table = 'transacoes';

    protected $primaryKey = 'id_transacao';

    public $timestamps = false;

    #[Override]
    protected function casts(): array
    {
        return [
            'valor' => 'float',
            'data_transacao' => 'date:Y-m-d',
            'criado_em' => 'datetime',
        ];
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'id_categoria', 'id_categoria');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_usuario', 'id_usuario');
    }
}
