<?php

namespace App\Actions;

use App\Models\Debtor;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class SaveDebtOperation
{
    public function __construct(
        private int $owner,
        private int $debtorId,
        private string $type,
        private string $amount,
        private string $remark,
        private ?int $operationId = null,
        private ?int $revision = null,
        private bool $cancel = false,
    ) {}

    public static function parseAmount(string $input): ?string
    {
        if (!preg_match('/^\d{1,8}(?:[.,]\d{1,2})?$/D', $input)) {
            return null;
        }
        $amount = bcadd(str_replace(',', '.', $input), '0', 2);
        return $amount === '0.00' ? null : $amount;
    }

    private function attributes(): array
    {
        return [
            'debtor_id' => $this->debtorId,
            'transaction_type' => $this->type,
            'pay_amount' => $this->type === 'credit' ? $this->amount : '0.00',
            'received_amount' => $this->type === 'debit' ? $this->amount : '0.00',
            'transaction_remark' => $this->remark,
        ];
    }

    private function original(): ?Transaction
    {
        return $this->operationId ? Transaction::forOwner($this->owner)->findOrFail($this->operationId) : null;
    }

    public function preview(): array
    {
        if (!$this->operationId) {
            $card = Debtor::ledger($this->owner)->findOrFail($this->debtorId);
            $before = $card->remaining;
            $after = bcadd($before, (new Transaction($this->attributes()))->change(), 2);
            return [
                'cards' => [$card->id => ['name' => $card->name, 'before' => $before, 'after' => $after]],
                'error' => bccomp($after, '0', 2) < 0 ? "Можно вернуть не больше $before UZS." : null,
            ];
        }
        $original = $this->original();
        $ids = array_unique([$this->debtorId, $original->debtor_id]);
        $cards = Debtor::forOwner($this->owner)->whereIn('id', $ids)->orderBy('id')->get();
        abort_unless($cards->count() === count($ids), 404);

        $results = [];
        $error = null;
        foreach ($cards as $card) {
            $before = $after = '0.00';
            $rows = $card->transactions()->orderBy('created_at')->orderBy('id')->get();
            $replacement = new Transaction($this->attributes());
            if ($original->debtor_id !== $card->id) {
                $rows->push($original);
                $rows = $rows->sortBy(fn ($row) => [$row->getRawOriginal('created_at'), $row->id]);
            }
            foreach ($rows as $row) {
                if ($row->debtor_id === $card->id) {
                    $before = bcadd($before, $row->change(), 2);
                }
                if ($row->id === $original->id) {
                    if ($this->cancel || $card->id !== $this->debtorId) {
                        continue;
                    }
                    $movement = $replacement;
                } else {
                    $movement = $row;
                }
                $after = bcadd($after, $movement->change(), 2);
                if (!$error && bccomp($after, '0', 2) < 0) {
                    $error = "Возврат $movement->received_amount UZS за $row->created_at превысит остаток.";
                }
            }
            $results[$card->id] = ['name' => $card->name, 'before' => $before, 'after' => $after];
        }
        return ['cards' => $results, 'error' => $error];
    }

    public function save(string $key, array $expected): Transaction
    {
        try {
            if (!in_array($this->type, ['credit', 'debit'], true) || self::parseAmount($this->amount) !== $this->amount) {
                throw ValidationException::withMessages(['amount' => 'Проверьте сумму и вид операции.']);
            }
            $original = $this->original();
            $ids = array_unique([$this->debtorId, $original?->debtor_id ?? $this->debtorId]);
            $result = DB::transaction(function () use ($key, $expected, $original, $ids) {
                $locked = Debtor::forOwner($this->owner)->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
                abort_unless($locked->count() === count($ids), 404);
                $hash = hash('sha256', json_encode($this->attributes(), JSON_THROW_ON_ERROR));
                if (!$original) {
                    $prior = Transaction::forOwner($this->owner)->where('user_id', $this->owner)
                        ->where('request_key', $key)->lockForUpdate()->first();
                    if ($prior) {
                        if ($prior->request_hash !== $hash) {
                            throw ValidationException::withMessages(['amount' => 'Этот запрос уже использован.']);
                        }
                        return $prior;
                    }
                } else {
                    $original = Transaction::forOwner($this->owner)->lockForUpdate()->findOrFail($this->operationId);
                    if ($original->revision !== $this->revision || $original->cancelled_at ||
                        $original->transaction_type !== $this->type || !in_array($original->debtor_id, $ids, true)) {
                        throw ValidationException::withMessages(['amount' => 'Операция изменилась. Откройте её заново.']);
                    }
                }
                $preview = $this->preview();
                if ($preview['error']) {
                    throw ValidationException::withMessages(['amount' => $preview['error']]);
                }
                if ($expected !== $preview['cards']) {
                    throw ValidationException::withMessages(['amount' => 'Остаток изменился. Проверьте новый итог и подтвердите ещё раз.']);
                }
                if ($original) {
                    $original->revision++;
                    if ($this->cancel) {
                        $original->cancelled_at = now();
                    } else {
                        $original->fill($this->attributes());
                    }
                    $original->save();
                    return $original;
                }
                $row = new Transaction($this->attributes());
                $row->user_id = $this->owner;
                $row->request_key = $key;
                $row->request_hash = $hash;
                $row->save();
                return $row;
            }, 3);
            Log::info('ledger.saved', ['id' => $result->id, 'action' => $this->cancel ? 'cancel' : ($this->operationId ? 'edit' : 'create')]);
            return $result;
        } catch (ValidationException $error) {
            Log::warning('ledger.rejected', ['owner' => $this->owner, 'debtor' => $this->debtorId]);
            throw $error;
        } catch (Throwable $error) {
            Log::error('ledger.rollback', ['exception' => $error::class]);
            throw $error;
        }
    }
}
