<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'debtor_id', 'pay_amount', 'received_amount', 'transaction_remark', 'transaction_type',
    ];

    protected $casts = ['pay_amount' => 'decimal:2', 'received_amount' => 'decimal:2'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function debtor()
    {
        return $this->belongsTo(Debtor::class);
    }

    public function scopeForOwner(Builder $query, int $userId): Builder
    {
        return $query->whereHas('debtor', fn (Builder $debtors) => $debtors->forOwner($userId));
    }

    public function getCreatedAtAttribute($value)
    {
        return Carbon::parse($value)->format('d/m/Y H:i');
    }

    public function amount(): string
    {
        return $this->transaction_type === 'credit' ? $this->pay_amount : $this->received_amount;
    }

    public function change(): string
    {
        return $this->cancelled_at ? '0.00' : bcsub($this->pay_amount, $this->received_amount, 2);
    }

    public static function history(int $owner, ?int $debtorId = null): Builder
    {
        // Фильтры и пагинация применяются после расчёта остатка по всей истории.
        $rows = self::forOwner($owner)->when($debtorId, fn ($q) => $q->where('debtor_id', $debtorId))
            ->select('transactions.*')
            ->selectRaw('SUM(CASE WHEN cancelled_at IS NULL THEN pay_amount - received_amount ELSE 0 END)
                OVER (PARTITION BY debtor_id ORDER BY created_at, id ROWS UNBOUNDED PRECEDING) AS remaining');

        return self::fromSub($rows, 'transactions')->with('debtor:id,name')
            ->orderByDesc('created_at')->orderByDesc('id');
    }
}
