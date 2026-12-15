<?php

namespace Tests\Feature\Gobio;

use App\Enums\EpisodeStatus;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Channel;
use App\Models\Episode;
use App\Models\MailSetting;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Story;
use App\Models\User;
use App\Notifications\StatusChangedNotification;
use App\Services\AuditLogger;
use App\Support\GobioRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

class MailNotificationAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_save_smtp_settings_without_exposing_the_password(): void
    {
        $super = $this->staff(GobioRoles::SUPER_ADMIN, ['manage-mail']);

        $this->actingAs($super)
            ->put(route('console.mail.update'), [
                'host' => 'smtp.example.com',
                'port' => 587,
                'encryption' => 'tls',
                'username' => 'gobio',
                'password' => 'rahasia-smtp',
                'from_address' => 'noreply@gobio.test',
                'from_name' => 'GOBIO Story',
                'is_enabled' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $setting = MailSetting::query()->first();

        $this->assertNotNull($setting);
        $this->assertTrue($setting->is_enabled);
        $this->assertSame('smtp.example.com', $setting->host);
        $this->assertSame('rahasia-smtp', $setting->password);
        $this->assertDatabaseMissing('audit_logs', ['reason' => 'rahasia-smtp']);
        $this->assertTrue(AuditLog::query()->where('action', 'Ubah pengaturan SMTP')->exists());
    }

    public function test_smtp_test_sends_to_the_given_address(): void
    {
        Mail::fake();

        $super = $this->staff(GobioRoles::SUPER_ADMIN, ['manage-mail']);

        $this->actingAs($super)
            ->from(route('console.mail'))
            ->post(route('console.mail.test'), ['to' => 'noreply@gobio.id'])
            ->assertRedirect(route('console.mail'))
            ->assertSessionHas('status');

        $this->assertTrue(AuditLog::query()->where('action', 'Tes SMTP')->where('after', 'terkirim ke noreply@gobio.id')->exists());
    }

    public function test_smtp_test_explains_when_the_mailbox_does_not_exist(): void
    {
        Mail::shouldReceive('raw')->once()->andThrow(new RuntimeException(
            'Expected response code "250/251/252" but got code "550", with message "550 No Such User Here".'
        ));

        $super = $this->staff(GobioRoles::SUPER_ADMIN, ['manage-mail']);

        $this->actingAs($super)
            ->from(route('console.mail'))
            ->post(route('console.mail.test'), ['to' => 'suparmingaya@gobio.id'])
            ->assertRedirect(route('console.mail'))
            ->assertSessionHasErrors('to');

        $this->assertStringContainsString('mailbox itu tidak ada', session('errors')->first('to'));
    }

    public function test_owner_cannot_open_smtp_mayar_or_audit_logs_even_with_permissions(): void
    {
        $owner = $this->staff(GobioRoles::OWNER, [
            'manage-settings',
            'manage-users',
            'manage-mail',
            'manage-mayar',
        ]);

        $this->actingAs($owner)->get(route('console.mail'))->assertForbidden();
        $this->actingAs($owner)->get(route('console.mayar'))->assertForbidden();
        $this->actingAs($owner)->get(route('console.logs'))->assertForbidden();
        $this->actingAs($owner)->get(route('console.logs.data'))->assertForbidden();
        $this->actingAs($owner)
            ->get(route('console.dashboard'))
            ->assertSee('Konfigurasi')
            ->assertDontSee('Email SMTP')
            ->assertDontSee('Mayar')
            ->assertDontSee('Log aksi')
            ->assertDontSee(route('console.logs'), false)
            ->assertDontSee(route('console.mail'), false)
            ->assertDontSee(route('console.mayar'), false);
    }

    public function test_super_admin_can_open_smtp_mayar_and_audit_logs(): void
    {
        $super = $this->staff(GobioRoles::SUPER_ADMIN, ['manage-mail', 'manage-mayar', 'manage-settings']);

        $this->actingAs($super)
            ->get(route('console.logs'))
            ->assertOk()
            ->assertSee('logs-table')
            ->assertSee('Semua role')
            ->assertSee('Pengguna')
            ->assertSee('Owner')
            ->assertDontSee('>Super Admin</option>', false);

        $this->actingAs($super)
            ->get(route('console.dashboard'))
            ->assertSee('Email SMTP')
            ->assertSee('Mayar')
            ->assertSee('Log aksi')
            ->assertSee(route('console.logs'), false)
            ->assertSee(route('console.mail'), false)
            ->assertSee(route('console.mayar'), false);
    }

    public function test_audit_logs_can_be_filtered_by_role(): void
    {
        $super = $this->staff(GobioRoles::SUPER_ADMIN, ['manage-mail']);
        $owner = $this->staff(GobioRoles::OWNER, ['manage-settings']);

        app(AuditLogger::class)->log($super, 'Login', User::class, $super->id, null, $super->email);
        app(AuditLogger::class)->log($owner, 'Login', User::class, $owner->id, null, $owner->email);

        $payload = [
            'draw' => 1,
            'start' => 0,
            'length' => 25,
            'search' => ['value' => '', 'regex' => 'false'],
            'order' => [['column' => 0, 'dir' => 'desc']],
            'columns' => [
                ['data' => 'when', 'name' => 'created_at', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '']],
                ['data' => 'actor_name', 'name' => 'actor.name', 'searchable' => 'true', 'orderable' => 'false', 'search' => ['value' => '']],
                ['data' => 'role_label', 'name' => 'actor_role', 'searchable' => 'true', 'orderable' => 'false', 'search' => ['value' => '']],
                ['data' => 'action', 'name' => 'action', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '']],
            ],
            'role' => GobioRoles::OWNER,
        ];

        $json = $this->actingAs($super)
            ->get(route('console.logs.data', $payload))
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->json();

        $this->assertSame('Owner', $json['data'][0]['role_label']);
        $this->assertSame($owner->id, $json['data'][0]['actor_id']);
    }

    public function test_super_admin_actions_are_saved_but_hidden_from_the_log_table(): void
    {
        $super = $this->staff(GobioRoles::SUPER_ADMIN, ['manage-mail']);
        $owner = $this->staff(GobioRoles::OWNER, ['manage-settings']);

        app(AuditLogger::class)->log($super, 'Login', User::class, $super->id, null, $super->email);
        app(AuditLogger::class)->log($owner, 'Login', User::class, $owner->id, null, $owner->email);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $super->id,
            'action' => 'Login',
            'actor_role' => GobioRoles::SUPER_ADMIN,
        ]);

        $payload = [
            'draw' => 1,
            'start' => 0,
            'length' => 25,
            'search' => ['value' => '', 'regex' => 'false'],
            'order' => [['column' => 0, 'dir' => 'desc']],
            'columns' => [
                ['data' => 'when', 'name' => 'created_at', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '']],
                ['data' => 'actor_name', 'name' => 'actor.name', 'searchable' => 'true', 'orderable' => 'false', 'search' => ['value' => '']],
                ['data' => 'role_label', 'name' => 'actor_role', 'searchable' => 'true', 'orderable' => 'false', 'search' => ['value' => '']],
                ['data' => 'action', 'name' => 'action', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '']],
            ],
        ];

        $json = $this->actingAs($super)
            ->get(route('console.logs.data', $payload))
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->json();

        $this->assertSame($owner->id, $json['data'][0]['actor_id']);
        $this->assertNotSame('Super Admin', $json['data'][0]['role_label']);
    }

    public function test_approving_an_episode_notifies_the_author_and_writes_an_audit_log(): void
    {
        Notification::fake();

        $author = User::factory()->create(['name' => 'Raka Penulis']);
        $editor = $this->staff(GobioRoles::EDITOR, ['manage-editorial']);
        $episode = $this->submittedEpisode($author, 'Bab yang menunggu acc');

        $this->actingAs($editor)
            ->post(route('console.editorial.decide', $episode), [
                'decision' => 'approve',
                'publish' => 'now',
            ])
            ->assertRedirect();

        $this->assertSame(EpisodeStatus::Published, $episode->fresh()->status);

        Notification::assertSentTo($author, StatusChangedNotification::class, function (StatusChangedNotification $notification): bool {
            return $notification->title === 'Episode disetujui'
                && str_contains($notification->body, 'Bab yang menunggu acc');
        });

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $editor->id,
            'action' => 'Editorial approve',
            'subject_id' => $episode->id,
        ]);
    }

    public function test_unverified_users_cannot_use_authenticated_app_pages(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('wallet.index'))
            ->assertRedirect(route('verification.notice'));
    }

    /**
     * @param  list<string>  $permissions
     */
    private function staff(string $roleName, array $permissions): User
    {
        $role = Role::query()->firstOrCreate(['name' => $roleName]);
        $ids = collect($permissions)->map(
            fn (string $name): int => Permission::query()->firstOrCreate(['name' => $name])->id
        );
        $role->permissions()->syncWithoutDetaching($ids);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        return $user;
    }

    private function submittedEpisode(User $author, string $title): Episode
    {
        $category = Category::query()->create(['name' => 'Biografi', 'slug' => 'biografi-mail']);
        $channel = Channel::query()->create([
            'user_id' => $author->id,
            'name' => 'Kanal Acc',
            'slug' => 'kanal-acc',
            'status' => 'published',
            'color' => '#8A5A2B',
        ]);
        $story = Story::query()->create([
            'channel_id' => $channel->id,
            'category_id' => $category->id,
            'title' => 'Serial Acc',
            'slug' => 'serial-acc',
            'synopsis' => 'Sinopsis uji.',
            'price' => 0,
            'free_episode_count' => 1,
            'status' => 'published',
            'cover_from' => '#8A5A2B',
            'cover_to' => '#111111',
        ]);

        return Episode::query()->create([
            'story_id' => $story->id,
            'number' => 1,
            'title' => $title,
            'body' => 'Isi naskah untuk diuji persetujuan editor.',
            'access' => 'free',
            'status' => EpisodeStatus::Submitted,
            'word_count' => 8,
        ]);
    }
}
