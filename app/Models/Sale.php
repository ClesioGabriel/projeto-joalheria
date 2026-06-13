<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'date',
        'date_finish', // TEM que estar aqui
        'total_amount',
        'status',
    ];

    public static function rules($id = null): array
    {
        return [
            'customer_id' => 'required|exists:customers,id',
            'date' => 'required|date',
            'date_finish' => 'nullable|date', // Adaptado para a nova regra do banco
            'total_amount' => 'required|numeric|min:0',
            'status' => ['required', Rule::in(array_keys(self::statuses()))],
        ];
    }

    public static function statuses(): array
    {
        return [
            'em_aberto' => 'Em aberto',
            'processando' => 'Processando',
            'em_producao' => 'Em produção',
            'pendente_pagamento' => 'Aguardando pagamento',
            'pronto' => 'Pronto p entrega',
            'concluido' => 'Concluído',
            'cancelado' => 'Cancelado',
        ];
    }

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function restoreStock(): void
    {
    }

    public function cancel(): void
    {
        DB::transaction(function () {
            $this->update(['status' => 'cancelado']);
        });
    }

    protected static function booted()
    {
        static::deleting(function (Sale $sale) {
        });
    }
}