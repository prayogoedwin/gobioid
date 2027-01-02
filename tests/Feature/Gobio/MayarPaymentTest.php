<?php

namespace Tests\Feature\Gobio;

use App\Models\MayarSetting;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Mayar\MayarClient;
use App\Support\GobioRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MayarPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_webhook_credits_a_wallet_once_after_mayar_confirms_payment(): void
    {
        $reader = User::factory()->create();
        Wallet::query()->create(['user_id' => $reader->id, 'balance' => 0]);
        $payment = Payment::query()->create([
            'user_id' => $reader->id,
            'amount' => 50000,
            'status' => 'pending',
            'mayar_invoice_id' => 'inv_uji_1',
        ]);

        MayarSetting::query()->create([
            'environment' => 'sandbox',
            'api_key' => 'test-api-key',
            'webhook_token' => 'token-rahasia-webhook',
            'is_enabled' => true,
        ]);

        Http::fake([
            'https://api.mayar.io/hl/v2/invoices/inv_uji_1' => Http::response([
                'statusCode' => 200,
                'data' => [
                    'id' => 'inv_uji_1',
                    'status' => 'paid',
                    'amount' => 50000,
                ],
            ]),
        ]);

        $payload = [
            'event' => 'payment.received',
            'data' => [
                'extraData' => ['paymentId' => (string) $payment->id],
                'amount' => 50000,
            ],
        ];

        $this->postJson(route('webhooks.mayar'), $payload, ['x-callback-token' => 'salah'])
            ->assertNotFound();

        $this->postJson(route('webhooks.mayar'), $payload, ['x-callback-token' => 'token-rahasia-webhook'])
            ->assertOk();

        $this->postJson(route('webhooks.mayar'), $payload, ['x-callback-token' => 'token-rahasia-webhook'])
            ->assertOk();

        $this->assertSame(50000, $reader->wallet()->first()->balance);
        $this->assertSame(1, $reader->wallet()->first()->entries()->count());
        $this->assertSame('paid', $payment->fresh()->status);
    }

    public function test_mayar_checkout_links_on_myr_id_are_trusted(): void
    {
        $mayar = app(MayarClient::class);

        $this->assertTrue($mayar->isTrustedCheckoutUrl('https://gobio.myr.id/invoices/abc'));
        $this->assertFalse($mayar->isTrustedCheckoutUrl('https://myr.id.example.com/invoices/abc'));
        $this->assertFalse($mayar->isTrustedCheckoutUrl('http://gobio.myr.id/invoices/abc'));
    }

    public function test_only_super_admin_can_open_mayar_settings_and_the_api_key_is_not_rendered(): void
    {
        $mayar = Permission::query()->create(['name' => 'manage-mayar']);
        $super = Role::query()->create(['name' => GobioRoles::SUPER_ADMIN]);
        $editor = Role::query()->create(['name' => GobioRoles::EDITOR]);
        $super->permissions()->sync([$mayar->id]);

        $editorUser = User::factory()->create();
        $editorUser->roles()->sync([$editor->id]);

        $adminUser = User::factory()->create();
        $adminUser->roles()->sync([$super->id]);

        $this->actingAs($editorUser)->get(route('console.mayar'))->assertForbidden();

        $this->actingAs($adminUser)
            ->put(route('console.mayar.update'), [
                'environment' => 'sandbox',
                'api_key' => 'kunci-mayar-sangat-rahasia',
                'is_enabled' => '1',
            ])
            ->assertRedirect();

        $this->actingAs($adminUser)
            ->get(route('console.mayar'))
            ->assertOk()
            ->assertDontSee('kunci-mayar-sangat-rahasia');

        $apiKey = str_repeat('a', 600);
        $webToken = str_repeat('b', 128);

        $this->actingAs($adminUser)
            ->put(route('console.mayar.update'), [
                'environment' => 'production',
                'api_key' => $apiKey,
                'webhook_token' => $webToken,
                'is_enabled' => '1',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame($apiKey, MayarSetting::current()->api_key);

        $this->postJson(route('webhooks.mayar.secret', ['token' => $webToken]), ['event' => 'testing'])
            ->assertOk();

        $this->postJson(route('webhooks.mayar', ['token' => $webToken]), ['event' => 'testing'], ['x-callback-token' => 'lain'])
            ->assertOk();
    }
}
