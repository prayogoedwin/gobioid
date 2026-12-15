<?php

namespace App\Services;

use App\Exceptions\InsufficientFundsException;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletEntry;
use Illuminate\Support\Facades\DB;

class WalletService
{
    public function ensure(User $user): Wallet
    {
        return $user->wallet()->firstOrCreate([], ['balance' => 0]);
    }

    public function credit(User $user, int $amount, string $description, string $idempotencyKey, ?string $reference = null): bool
    {
        if ($amount < 1) {
            return false;
        }

        return DB::transaction(function () use ($user, $amount, $description, $idempotencyKey, $reference): bool {
            $existing = WalletEntry::query()->where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();

            if ($existing) {
                return false;
            }

            $wallet = Wallet::query()->where('user_id', $user->id)->lockForUpdate()->first();

            if (! $wallet) {
                $wallet = $this->ensure($user);
                $wallet = Wallet::query()->whereKey($wallet->id)->lockForUpdate()->firstOrFail();
            }

            $wallet->balance += $amount;
            $wallet->save();

            WalletEntry::query()->create([
                'wallet_id' => $wallet->id,
                'user_id' => $user->id,
                'direction' => 'credit',
                'amount' => $amount,
                'balance_after' => $wallet->balance,
                'description' => $description,
                'reference' => $reference,
                'idempotency_key' => $idempotencyKey,
            ]);

            return true;
        });
    }

    public function debit(User $user, int $amount, string $description, string $idempotencyKey, ?string $reference = null): bool
    {
        if ($amount < 1) {
            throw new InsufficientFundsException('Nominal tidak valid.');
        }

        return DB::transaction(function () use ($user, $amount, $description, $idempotencyKey, $reference): bool {
            $existing = WalletEntry::query()->where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();

            if ($existing) {
                return false;
            }

            $wallet = Wallet::query()->where('user_id', $user->id)->lockForUpdate()->first();

            if (! $wallet || $wallet->balance < $amount) {
                throw new InsufficientFundsException('Saldo tidak cukup.');
            }

            $wallet->balance -= $amount;
            $wallet->save();

            WalletEntry::query()->create([
                'wallet_id' => $wallet->id,
                'user_id' => $user->id,
                'direction' => 'debit',
                'amount' => $amount,
                'balance_after' => $wallet->balance,
                'description' => $description,
                'reference' => $reference,
                'idempotency_key' => $idempotencyKey,
            ]);

            return true;
        });
    }
}
