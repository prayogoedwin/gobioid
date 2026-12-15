<?php

namespace App\Services;

use App\Models\Payout;
use App\Models\RevenueShare;
use App\Models\User;
use App\Support\SiteConfig;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EarningsService
{
    public function __construct(private AuditLogger $audit) {}

    public function availableAmount(User $author): int
    {
        return (int) RevenueShare::query()->where('user_id', $author->id)->available()->sum('author_amount');
    }

    public function pendingAmount(User $author): int
    {
        return (int) RevenueShare::query()
            ->where('user_id', $author->id)
            ->unpaid()
            ->where('available_at', '>', now())
            ->sum('author_amount');
    }

    public function paidAmount(User $author): int
    {
        return (int) Payout::query()->where('user_id', $author->id)->where('status', 'paid')->sum('amount');
    }

    public function request(User $author, int $amount): Payout
    {
        $profile = $author->authorProfile;

        if (! $profile || blank($profile->account_number) || blank($profile->bank_name) || blank($profile->account_holder)) {
            throw ValidationException::withMessages([
                'amount' => 'Lengkapi rekening terverifikasi di profil penulis sebelum mengajukan pencairan.',
            ]);
        }

        if ($amount < SiteConfig::minPayout()) {
            throw ValidationException::withMessages([
                'amount' => 'Minimum pencairan '.number_format(SiteConfig::minPayout(), 0, ',', '.').'.',
            ]);
        }

        return DB::transaction(function () use ($author, $amount): Payout {
            $shares = RevenueShare::query()
                ->where('user_id', $author->id)
                ->available()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $available = (int) $shares->sum('author_amount');

            if ($amount > $available) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal melebihi pendapatan yang sudah bisa dicairkan.',
                ]);
            }

            $payout = Payout::query()->create([
                'user_id' => $author->id,
                'amount' => $amount,
                'status' => 'requested',
            ]);

            $remaining = $amount;

            foreach ($shares as $share) {
                if ($remaining < 1) {
                    break;
                }

                if ($share->author_amount <= $remaining) {
                    $share->payout_id = $payout->id;
                    $share->save();
                    $remaining -= $share->author_amount;
                }
            }

            if ($remaining > 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Pencairan harus sesuai jumlah bagian yang utuh. Kurangi nominalnya.',
                ]);
            }

            return $payout;
        });
    }

    public function markPaid(User $actor, Payout $payout, string $reference): void
    {
        if ($payout->status === 'paid') {
            return;
        }

        $payout->status = 'paid';
        $payout->transfer_reference = $reference;
        $payout->paid_at = now();
        $payout->save();

        $this->audit->log($actor, 'Payout dibayar', Payout::class, $payout->id, 'requested', 'paid', $reference);
    }
}
