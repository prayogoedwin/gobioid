<?php

namespace App\Http\Controllers\Gobio;

use App\Exceptions\MayarException;
use App\Http\Controllers\Controller;
use App\Models\MayarSetting;
use App\Models\Payment;
use App\Services\Mayar\MayarClient;
use App\Services\Mayar\MayarWebhookHandler;
use App\Services\WalletService;
use App\Support\SiteConfig;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function __construct(
        private WalletService $wallets,
        private MayarClient $mayar,
        private MayarWebhookHandler $webhooks,
    ) {}

    public function index(Request $request): View
    {
        $wallet = $this->wallets->ensure($request->user());
        $request->user()->setRelation('wallet', $wallet);

        return view('gobio.wallet', [
            'payments' => $request->user()->payments()->latest()->paginate(20, ['*'], 'bayar')->withQueryString(),
            'entries' => $wallet->entries()->latest()->paginate(30, ['*'], 'mutasi')->withQueryString(),
            'options' => SiteConfig::topupOptions(),
            'minTopup' => SiteConfig::minTopup(),
            'maxTopup' => SiteConfig::maxTopup(),
            'mayarReady' => MayarSetting::current()->is_enabled,
        ]);
    }

    public function topup(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:'.SiteConfig::minTopup(), 'max:'.SiteConfig::maxTopup()],
            'phone' => ['nullable', 'regex:/^08[0-9]{8,13}$/'],
        ]);

        if (filled($validated['phone'] ?? null)) {
            $user->phone = $validated['phone'];
            $user->save();
        }

        if (blank($user->phone)) {
            return back()->withErrors(['phone' => 'Isi nomor HP (08…) untuk pembayaran Mayar.'])->withInput();
        }

        $setting = MayarSetting::current();

        if (! $setting->is_enabled || ! $setting->hasApiKey()) {
            return back()->withErrors(['amount' => 'Pembayaran Mayar belum diaktifkan oleh Super Admin.']);
        }

        $payment = Payment::query()->create([
            'user_id' => $user->id,
            'amount' => (int) $validated['amount'],
            'status' => 'pending',
        ]);

        try {
            $invoice = $this->mayar->createInvoice($setting, $user, $payment);
        } catch (MayarException $exception) {
            $payment->status = 'failed';
            $payment->save();

            return back()->withErrors(['amount' => $exception->getMessage()]);
        }

        $payment->mayar_invoice_id = $invoice['id'];
        $payment->mayar_transaction_id = $invoice['transaction_id'];
        $payment->payment_url = $invoice['link'];
        $payment->save();

        return redirect()->away($invoice['link']);
    }

    public function refresh(Request $request, Payment $payment): RedirectResponse
    {
        if ($payment->user_id !== $request->user()->id) {
            abort(404);
        }

        if (! $payment->isPaid()) {
            $request->merge([
                'event' => 'payment.received',
                'data' => [
                    'extraData' => ['paymentId' => (string) $payment->id],
                ],
            ]);
            $this->webhooks->process($request);
            $payment->refresh();
        }

        $message = $payment->isPaid()
            ? 'Saldo sudah masuk.'
            : 'Pembayaran belum tercatat. Selesaikan pembayaran di Mayar, lalu cek lagi.';

        return redirect()->route('wallet.index')->with('status', $message);
    }
}
