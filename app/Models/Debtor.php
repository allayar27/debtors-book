<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Debtor extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'phone', 'reserve_phone'];

    public function scopeForOwner(Builder $query, int $userId): Builder
    {
        return $query->where('debtors.user_id', $userId);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function getCreatedAtAttribute($value)
    {
        return Carbon::parse($value)->format('d/m/Y');
    }

    public static function ledger(int $owner, ?string $from = null, ?string $to = null): Builder
    {
        $movements = Transaction::forOwner($owner)->whereNull('cancelled_at')
            ->when($to, fn ($q) => $q->where('created_at', '<', Carbon::parse($to)->addDay()->startOfDay()))
            ->select('debtor_id')->groupBy('debtor_id')
            ->selectRaw('COUNT(*) AS entries, SUM(pay_amount - received_amount) AS remaining');

        if ($from) {
            $movements->selectRaw('SUM(CASE WHEN created_at < ? THEN pay_amount - received_amount ELSE 0 END) AS opening', [$from])
                ->selectRaw('SUM(CASE WHEN created_at >= ? THEN pay_amount ELSE 0 END) AS issued', [$from])
                ->selectRaw('SUM(CASE WHEN created_at >= ? THEN received_amount ELSE 0 END) AS returned', [$from]);
        } else {
            $movements->selectRaw('0 AS opening, SUM(pay_amount) AS issued, SUM(received_amount) AS returned');
        }

        $cards = self::forOwner($owner)->leftJoinSub($movements, 'movements', 'movements.debtor_id', '=', 'debtors.id')
            ->select('debtors.id', 'debtors.name', 'debtors.phone', 'debtors.created_at')
            ->selectRaw('COALESCE(entries, 0) AS entries, COALESCE(remaining, 0) AS remaining,
                COALESCE(opening, 0) AS opening, COALESCE(issued, 0) AS issued, COALESCE(returned, 0) AS returned');

        return self::fromSub($cards, 'debtors');
    }

    public function status(): string
    {
        if (!$this->entries) {
            return 'Без операций';
        }
        return $this->remaining > 0 ? 'Есть долг' : 'Погашено';
    }

    public static function totals(Builder $cards): object
    {
        return DB::query()->fromSub($cards, 'cards')->selectRaw('COUNT(*) AS people,
            COALESCE(SUM(entries), 0) AS entries, COALESCE(SUM(remaining > 0), 0) AS active,
            COALESCE(SUM(opening), 0) AS opening, COALESCE(SUM(issued), 0) AS issued,
            COALESCE(SUM(returned), 0) AS returned, COALESCE(SUM(remaining), 0) AS remaining')->first();
    }
}
