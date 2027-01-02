<?php

use App\Http\Controllers\Console\AuditLogController;
use App\Http\Controllers\Console\ConsoleController;
use App\Http\Controllers\Console\MailSettingController;
use App\Http\Controllers\Console\MayarSettingController;
use App\Http\Controllers\Console\MemberController;
use App\Http\Controllers\Gobio\CatalogController;
use App\Http\Controllers\Gobio\CheckoutController;
use App\Http\Controllers\Gobio\ContactController;
use App\Http\Controllers\Gobio\LibraryController;
use App\Http\Controllers\Gobio\WalletController;
use App\Http\Controllers\Gobio\WriterDirectoryController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\StudioController;
use App\Http\Controllers\Webhook\MayarWebhookController;
use App\Support\GobioRoles;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogController::class, 'home'])->name('home');
Route::get('/jelajah', [CatalogController::class, 'explore'])->name('explore');
Route::get('/penulis', [WriterDirectoryController::class, 'index'])->name('writers.index');
Route::get('/penulis/{user}', [WriterDirectoryController::class, 'show'])->whereNumber('user')->name('writers.show');
Route::get('/kontak', [ContactController::class, 'show'])->name('contact');
Route::post('/kontak', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');
Route::get('/kanal/{channel}', [CatalogController::class, 'channel'])->name('channels.show');
Route::get('/cerita/{story}', [CatalogController::class, 'story'])->name('stories.show');
Route::get('/cerita/{story}/baca/{number}', [CatalogController::class, 'read'])
    ->whereNumber('number')
    ->name('stories.read');

Route::post('/webhooks/mayar/{token}', MayarWebhookController::class)
    ->where('token', '[A-Za-z0-9_-]{32,255}')
    ->middleware('throttle:60,1')
    ->name('webhooks.mayar.secret');

Route::post('/webhooks/mayar', MayarWebhookController::class)
    ->middleware('throttle:60,1')
    ->name('webhooks.mayar');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/notifikasi/{notification}', [NotificationController::class, 'read'])->name('notifications.read');

    Route::get('/dashboard', [StudioController::class, 'dashboard'])->name('dashboard');
    Route::get('/studio', [StudioController::class, 'dashboard'])->name('studio.dashboard');
    Route::post('/penulis/aktifkan', [StudioController::class, 'activate'])->middleware('throttle:5,1')->name('studio.activate');
    Route::get('/penulis/profil', [StudioController::class, 'profile'])->name('studio.profile');
    Route::put('/penulis/profil', [StudioController::class, 'updateProfile'])->name('studio.profile.update');
    Route::get('/penulis/kanal', [StudioController::class, 'channels'])->name('studio.channels');
    Route::post('/penulis/kanal', [StudioController::class, 'storeChannel'])->name('studio.channels.store');
    Route::put('/penulis/kanal/{channel}', [StudioController::class, 'updateChannel'])->name('studio.channels.update');
    Route::get('/penulis/serial', [StudioController::class, 'stories'])->name('studio.stories');
    Route::post('/penulis/serial', [StudioController::class, 'storeStory'])->name('studio.stories.store');
    Route::put('/penulis/serial/{story}', [StudioController::class, 'updateStory'])->name('studio.stories.update');
    Route::get('/penulis/episode', [StudioController::class, 'episodes'])->name('studio.episodes');
    Route::post('/penulis/episode/gambar', [StudioController::class, 'uploadEpisodeImage'])->middleware('throttle:30,1')->name('studio.episodes.image');
    Route::post('/penulis/episode', [StudioController::class, 'storeEpisode'])->name('studio.episodes.store');
    Route::put('/penulis/episode/{episode}', [StudioController::class, 'updateEpisode'])->name('studio.episodes.update');
    Route::post('/penulis/episode/{episode}/kirim', [StudioController::class, 'submitEpisode'])->name('studio.episodes.submit');
    Route::get('/penulis/pendapatan', [StudioController::class, 'earnings'])->name('studio.earnings');
    Route::post('/penulis/pencairan', [StudioController::class, 'requestPayout'])->name('studio.payouts.store');

    Route::get('/dompet', [WalletController::class, 'index'])->name('wallet.index');
    Route::post('/dompet', [WalletController::class, 'topup'])->middleware('throttle:5,1')->name('wallet.topup');
    Route::post('/dompet/{payment}/cek', [WalletController::class, 'refresh'])->middleware('throttle:10,1')->name('wallet.refresh');

    Route::get('/pustaka', [LibraryController::class, 'index'])->name('library.index');
    Route::post('/cerita/{story}/simpan', [LibraryController::class, 'bookmark'])->name('stories.bookmark');
    Route::post('/cerita/{story}/suka', [LibraryController::class, 'like'])->middleware('throttle:30,1')->name('stories.like');

    Route::get('/cerita/{story}/beli', [CheckoutController::class, 'confirmStory'])->name('checkout.story');
    Route::post('/cerita/{story}/beli', [CheckoutController::class, 'buyStory'])->middleware('throttle:10,1')->name('checkout.story.store');
    Route::get('/kanal/{channel}/langganan', [CheckoutController::class, 'confirmChannel'])->name('checkout.channel');
    Route::post('/kanal/{channel}/langganan', [CheckoutController::class, 'subscribe'])->middleware('throttle:10,1')->name('checkout.channel.store');
});

Route::middleware(['auth', 'verified', 'role:'.implode(',', GobioRoles::staff())])->prefix('kelola')->name('console.')->group(function () {
    Route::get('/', [ConsoleController::class, 'dashboard'])->name('dashboard');
    Route::get('/editorial', [ConsoleController::class, 'editorial'])->name('editorial');
    Route::post('/editorial/gambar', [ConsoleController::class, 'uploadEpisodeImage'])->middleware('throttle:30,1')->name('editorial.image');
    Route::post('/editorial/{episode}', [ConsoleController::class, 'decide'])->name('editorial.decide');
    Route::post('/editorial/{episode}/ambil', [ConsoleController::class, 'claimEpisode'])->name('editorial.claim');
    Route::put('/editorial/{episode}', [ConsoleController::class, 'updateManuscript'])->name('editorial.update');
    Route::get('/konten', [ConsoleController::class, 'content'])->name('content');
    Route::get('/konten/kanal/data', [ConsoleController::class, 'channelsData'])->name('content.channels');
    Route::get('/konten/serial/data', [ConsoleController::class, 'storiesData'])->name('content.stories');
    Route::post('/kategori', [ConsoleController::class, 'storeCategory'])->name('categories.store');
    Route::put('/kategori/{category}', [ConsoleController::class, 'updateCategory'])->name('categories.update');
    Route::delete('/kategori/{category}', [ConsoleController::class, 'destroyCategory'])->name('categories.destroy');
    Route::post('/serial/{story}/pilihan', [ConsoleController::class, 'feature'])->name('stories.feature');
    Route::post('/kanal/{channel}/status', [ConsoleController::class, 'channelStatus'])->name('channels.status');
    Route::get('/pengguna', [MemberController::class, 'index'])->name('members');
    Route::get('/pengguna/data', [MemberController::class, 'data'])->name('members.data');
    Route::get('/pengguna/{user}/edit', [MemberController::class, 'edit'])->name('members.edit');
    Route::put('/pengguna/{user}', [MemberController::class, 'update'])->name('members.update');
    Route::post('/pengguna/{user}/tangguhkan', [MemberController::class, 'suspend'])->name('members.suspend');
    Route::post('/pengguna/{user}/kirim-verifikasi-email', [MemberController::class, 'sendVerification'])->name('members.verify.send');
    Route::delete('/pengguna/{user}', [MemberController::class, 'destroy'])->name('members.destroy');
    Route::get('/pembayaran', [ConsoleController::class, 'payments'])->name('payments');
    Route::get('/pembayaran/data', [ConsoleController::class, 'paymentsData'])->name('payments.data');
    Route::get('/pencairan', [ConsoleController::class, 'payouts'])->name('payouts');
    Route::get('/pencairan/data', [ConsoleController::class, 'payoutsData'])->name('payouts.data');
    Route::post('/pencairan/{payout}', [ConsoleController::class, 'payPayout'])->name('payouts.pay');
    Route::get('/pengaturan', [ConsoleController::class, 'settings'])->name('settings');
    Route::put('/pengaturan', [ConsoleController::class, 'updateSettings'])->name('settings.update');
    Route::get('/mayar', [MayarSettingController::class, 'edit'])->name('mayar');
    Route::put('/mayar', [MayarSettingController::class, 'update'])->name('mayar.update');
    Route::post('/mayar/uji', [MayarSettingController::class, 'ping'])->name('mayar.ping');
    Route::get('/email', [MailSettingController::class, 'edit'])->name('mail');
    Route::put('/email', [MailSettingController::class, 'update'])->name('mail.update');
    Route::post('/email/uji', [MailSettingController::class, 'test'])->name('mail.test');
    Route::get('/log', [AuditLogController::class, 'index'])->name('logs');
    Route::get('/log/data', [AuditLogController::class, 'data'])->name('logs.data');
});

Route::middleware(['auth', 'verified', 'role:'.implode(',', GobioRoles::staff())])->prefix('kelola')->group(function () {
    Route::get('/role/data', [RoleController::class, 'data'])->middleware('permission:view-roles')->name('roles.data');
    Route::get('/role/export', [RoleController::class, 'export'])->middleware('permission:download-roles')->name('roles.export');
    Route::get('/role/create', [RoleController::class, 'create'])->middleware('permission:create-roles')->name('roles.create');
    Route::get('/role', [RoleController::class, 'index'])->middleware('permission:view-roles')->name('roles.index');
    Route::post('/role', [RoleController::class, 'store'])->middleware('permission:create-roles')->name('roles.store');
    Route::get('/role/{role}/edit', [RoleController::class, 'edit'])->middleware('permission:edit-roles')->name('roles.edit');
    Route::get('/role/{role}', [RoleController::class, 'show'])->middleware('permission:show-roles')->name('roles.show');
    Route::put('/role/{role}', [RoleController::class, 'update'])->middleware('permission:edit-roles')->name('roles.update');
    Route::delete('/role/{role}', [RoleController::class, 'destroy'])->middleware('permission:delete-roles')->name('roles.destroy');

    Route::get('/permission/data', [PermissionController::class, 'data'])->middleware('permission:view-permissions')->name('permissions.data');
    Route::get('/permission/export', [PermissionController::class, 'export'])->middleware('permission:download-permissions')->name('permissions.export');
    Route::get('/permission/create', [PermissionController::class, 'create'])->middleware('permission:create-permissions')->name('permissions.create');
    Route::get('/permission', [PermissionController::class, 'index'])->middleware('permission:view-permissions')->name('permissions.index');
    Route::post('/permission', [PermissionController::class, 'store'])->middleware('permission:create-permissions')->name('permissions.store');
    Route::get('/permission/{permission}/edit', [PermissionController::class, 'edit'])->middleware('permission:edit-permissions')->name('permissions.edit');
    Route::get('/permission/{permission}', [PermissionController::class, 'show'])->middleware('permission:show-permissions')->name('permissions.show');
    Route::put('/permission/{permission}', [PermissionController::class, 'update'])->middleware('permission:edit-permissions')->name('permissions.update');
    Route::delete('/permission/{permission}', [PermissionController::class, 'destroy'])->middleware('permission:delete-permissions')->name('permissions.destroy');
});
