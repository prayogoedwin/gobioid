<?php

namespace App\Services\Mayar;

use App\Models\MayarSetting;
use App\Models\Payment;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MayarWebhookHandler
{
    public function __construct(
        private MayarClient $mayar,
        private WalletService $wallets,
    ) {}

    /**
     * @return list<string>
     */
    public function tokensFromRequest(Request $request): array
    {
        $candidates = [
            $request->header('x-callback-token'),
            $request->header('x-mayar-token'),
            $request->header('x-webhook-token'),
        ];

        $authorization = (string) $request->header('Authorization', '');

        if (str_starts_with($authorization, 'Bearer ')) {
            $candidates[] = substr($authorization, 7);
        }

        foreach (['token', 'callbackToken'] as $key) {
            $value = $request->input($key);

            if (is_string($value)) {
                $candidates[] = $value;
            }
        }

        return array_values(array_filter(
            $candidates,
            fn ($candidate): bool => is_string($candidate) && $candidate !== '',
        ));
    }

    public function authorized(?string $presented): bool
    {
        return MayarSetting::current()->tokenMatches($presented);
    }

    public function process(Request $request): void
    {
        $event = (string) ($request->input('event') ?: $request->input('event.received') ?: '');

        if ($event !== 'payment.received') {
            return;
        }

        $payment = $this->findPayment($request);

        if (! $payment || $payment->isPaid()) {
            return;
        }

        $setting = MayarSetting::current();
        $invoiceId = (string) $payment->mayar_invoice_id;

        if ($invoiceId === '') {
            Log::warning('Pembayaran Mayar belum punya invoice.', ['payment_id' => $payment->id]);

            return;
        }

        $invoice = $this->mayar->fetchInvoice($setting, $invoiceId);

        if ($invoice === null || ! $this->mayar->invoiceIsPaid($invoice)) {
            Log::warning('Status invoice Mayar belum terbayar saat webhook diterima.', ['payment_id' => $payment->id]);

            return;
        }

        $remoteId = (string) ($invoice['id'] ?? '');

        if ($remoteId !== '' && $remoteId !== $invoiceId) {
            Log::warning('Invoice Mayar tidak cocok dengan pembayaran lokal.', ['payment_id' => $payment->id]);

            return;
        }

        if ($this->mayar->invoiceAmount($invoice) < $payment->amount) {
            Log::warning('Nominal invoice Mayar lebih kecil dari tagihan.', ['payment_id' => $payment->id]);

            return;
        }

        $this->credit($payment);
    }

    private function findPayment(Request $request): ?Payment
    {
        $paymentId = $request->input('data.extraData.paymentId')
            ?? $request->input('data.extra_data.paymentId');

        if (is_numeric($paymentId)) {
            $payment = Payment::query()->find((int) $paymentId);

            if ($payment) {
                return $payment;
            }
        }

        $invoiceId = $request->input('data.invoiceId') ?? $request->input('data.productId');

        if (is_string($invoiceId) && $invoiceId !== '') {
            $payment = Payment::query()->where('mayar_invoice_id', $invoiceId)->first();

            if ($payment) {
                return $payment;
            }
        }

        $transactionId = $request->input('data.transactionId');

        if (is_string($transactionId) && $transactionId !== '') {
            return Payment::query()->where('mayar_transaction_id', $transactionId)->first();
        }

        return null;
    }

    private function credit(Payment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->first();

            if (! $locked || $locked->isPaid()) {
                return;
            }

            $credited = $this->wallets->credit(
                $locked->user,
                $locked->amount,
                'Isi saldo via Mayar',
                'mayar:'.$locked->mayar_invoice_id,
                $locked->mayar_invoice_id,
            );

            if (! $credited && $locked->credited_at) {
                return;
            }

            $locked->status = 'paid';
            $locked->credited_at = now();
            $locked->save();
        });
    }
}
