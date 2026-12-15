<?php

namespace App\Services\Mayar;

use App\Exceptions\MayarException;
use App\Models\MayarSetting;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MayarClient
{
    public function isTrustedCheckoutUrl(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        if ($scheme !== 'https' || $host === '') {
            return false;
        }

        foreach (['mayar.id', 'mayar.io'] as $suffix) {
            if ($host === $suffix || str_ends_with($host, '.'.$suffix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{id: string, transaction_id: ?string, link: string}
     */
    public function createInvoice(MayarSetting $setting, User $user, Payment $payment): array
    {
        if (! $setting->is_enabled || ! $setting->hasApiKey()) {
            throw new MayarException('Pembayaran Mayar belum diaktifkan.');
        }

        if (blank($user->phone)) {
            throw new MayarException('Nomor HP diperlukan sebelum membuat pembayaran.');
        }

        try {
            $response = Http::withToken((string) $setting->api_key)
                ->acceptJson()
                ->asJson()
                ->timeout(20)
                ->connectTimeout(5)
                ->baseUrl($setting->baseUrl())
                ->post('/invoices/create', [
                    'name' => $user->name,
                    'email' => $user->email,
                    'mobile' => $user->phone,
                    'description' => 'Isi saldo GOBIO Story',
                    'redirectUrl' => route('wallet.index'),
                    'expiredAt' => now()->addHours(24)->utc()->toISOString(),
                    'items' => [[
                        'quantity' => 1,
                        'rate' => $payment->amount,
                        'description' => 'Isi saldo GOBIO',
                    ]],
                    'extraData' => [
                        'paymentId' => (string) $payment->id,
                    ],
                ]);
        } catch (ConnectionException $exception) {
            Log::warning('Mayar tidak dapat dihubungi.', ['payment_id' => $payment->id]);

            throw new MayarException('Layanan pembayaran sedang tidak dapat dihubungi.');
        }

        $data = $response->json('data');

        if (! $response->successful() || ! is_array($data)) {
            Log::warning('Mayar menolak invoice.', [
                'payment_id' => $payment->id,
                'status' => $response->status(),
            ]);

            throw new MayarException('Mayar menolak pembuatan pembayaran.');
        }

        $link = (string) ($data['link'] ?? '');
        $id = (string) ($data['id'] ?? '');

        if ($id === '' || ! $this->isTrustedCheckoutUrl($link)) {
            Log::warning('Respons invoice Mayar tidak lengkap atau tautannya tidak tepercaya.', [
                'payment_id' => $payment->id,
            ]);

            throw new MayarException('Mayar tidak mengembalikan tautan pembayaran yang valid.');
        }

        return [
            'id' => $id,
            'transaction_id' => isset($data['transactionId']) ? (string) $data['transactionId'] : null,
            'link' => $link,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function fetchInvoice(MayarSetting $setting, string $invoiceId): ?array
    {
        if (! $setting->hasApiKey() || $invoiceId === '') {
            return null;
        }

        try {
            $response = Http::withToken((string) $setting->api_key)
                ->acceptJson()
                ->timeout(15)
                ->connectTimeout(5)
                ->baseUrl($setting->baseUrl())
                ->get('/invoices/'.$invoiceId);
        } catch (ConnectionException) {
            return null;
        }

        $data = $response->json('data');

        if (! $response->successful() || ! is_array($data)) {
            return null;
        }

        return $data;
    }

    public function ping(MayarSetting $setting): bool
    {
        if (! $setting->hasApiKey()) {
            return false;
        }

        try {
            $response = Http::withToken((string) $setting->api_key)
                ->acceptJson()
                ->timeout(15)
                ->connectTimeout(5)
                ->baseUrl($setting->baseUrl())
                ->get('/invoices', ['page' => 1, 'pageSize' => 1]);
        } catch (ConnectionException) {
            return false;
        }

        return $response->successful();
    }

    /**
     * @param  array<string, mixed>  $invoice
     */
    public function invoiceIsPaid(array $invoice): bool
    {
        $status = $invoice['status'] ?? $invoice['paymentStatus'] ?? null;

        if ($status === true || $status === 1 || $status === '1') {
            return true;
        }

        if (! is_string($status)) {
            return false;
        }

        return in_array(strtolower($status), ['paid', 'success', 'successful', 'settled', 'completed', 'settlement'], true);
    }

    /**
     * @param  array<string, mixed>  $invoice
     */
    public function invoiceAmount(array $invoice): int
    {
        foreach (['amount', 'total', 'grandTotal', 'price'] as $key) {
            if (isset($invoice[$key]) && is_numeric($invoice[$key])) {
                return (int) $invoice[$key];
            }
        }

        $sum = 0;

        foreach ($invoice['items'] ?? [] as $item) {
            if (! is_array($item)) {
                continue;
            }

            $sum += (int) ($item['quantity'] ?? 1) * (int) ($item['rate'] ?? 0);
        }

        return $sum;
    }
}
