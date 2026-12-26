<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmailTemplateController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\IcalController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PublicBookingController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SiteImageController;
use App\Http\Controllers\SuiteController;
use Illuminate\Support\Facades\Route;

// Auth
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/two-factor-challenge', [AuthController::class, 'showTwoFactorChallenge'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [AuthController::class, 'verifyTwoFactorChallenge'])->name('two-factor.challenge.post');
    Route::get('/two-factor-setup', [AuthController::class, 'showTwoFactorSetup'])->name('two-factor.setup');
    Route::post('/two-factor-setup', [AuthController::class, 'confirmTwoFactorSetup'])->name('two-factor.setup.post');
    Route::post('/two-factor-email-send', [AuthController::class, 'sendEmailCode'])->name('two-factor.email.send');
    Route::get('/two-factor-email', [AuthController::class, 'showEmailCodeForm'])->name('two-factor.email');
    Route::post('/two-factor-email', [AuthController::class, 'verifyEmailCode'])->name('two-factor.email.post');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Public Frontend Booking Engine (simulates / embeds on client hotel website)
Route::get('/book/{slug}', [PublicBookingController::class, 'show'])->name('public.book');
Route::post('/book/{slug}', [PublicBookingController::class, 'store'])->name('public.book.store');
Route::get('/book/{slug}/confirmation/{reference}', [PublicBookingController::class, 'confirmation'])->name('public.confirmation');

// Public iCal (.ics) Export Feed per Room/Cabana (token-protected)
Route::get('/ical/room/{token}.ics', [IcalController::class, 'exportRoom'])->name('ical.room');

// Authenticated Booking Manager
Route::middleware('auth')->group(function () {
    // All staff roles
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
    Route::post('/rooms/{room}/housekeeping', [RoomController::class, 'updateHousekeeping'])->name('rooms.housekeeping');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/poll', [NotificationController::class, 'poll'])->name('notifications.poll');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    // Front Desk + Management (Receptionist, Manager, Admin)
    Route::middleware('role:admin,manager,receptionist')->group(function () {
        Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/create', [BookingController::class, 'create'])->name('bookings.create');
        Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
        Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
        Route::get('/bookings/{booking}/edit', [BookingController::class, 'edit'])->name('bookings.edit');
        Route::put('/bookings/{booking}', [BookingController::class, 'update'])->name('bookings.update');
        Route::get('/bookings/{booking}/print', [BookingController::class, 'printSummary'])->name('bookings.print');
        Route::post('/bookings/{booking}/note', [BookingController::class, 'addNote'])->name('bookings.note');
        Route::post('/bookings/{booking}/allocate', [BookingController::class, 'allocate'])->name('bookings.allocate');
        Route::post('/bookings/{booking}/status', [BookingController::class, 'updateStatus'])->name('bookings.status');
        Route::post('/bookings/{booking}/payment', [BookingController::class, 'recordPayment'])->name('bookings.payment');
        Route::post('/bookings/{booking}/email', [BookingController::class, 'sendEmail'])->name('bookings.email');

        Route::get('/guests', [GuestController::class, 'index'])->name('guests.index');
        Route::get('/guests/export', [GuestController::class, 'exportCsv'])->name('guests.export');
        Route::post('/guests', [GuestController::class, 'store'])->name('guests.store');
        Route::get('/guests/{guest}', [GuestController::class, 'show'])->name('guests.show');
        Route::put('/guests/{guest}', [GuestController::class, 'update'])->name('guests.update');
        Route::post('/guests/{guest}/vip', [GuestController::class, 'toggleVip'])->name('guests.vip');

        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
    });

    // Management + Admin
    Route::middleware('role:admin,manager')->group(function () {
        Route::get('/suites', [SuiteController::class, 'index'])->name('suites.index');
        Route::post('/suites', [SuiteController::class, 'store'])->name('suites.store');
        Route::put('/suites/{suite}', [SuiteController::class, 'update'])->name('suites.update');

        Route::post('/rooms', [RoomController::class, 'store'])->name('rooms.store');
        Route::post('/rooms/blocks', [RoomController::class, 'storeBlock'])->name('rooms.blocks.store');
        Route::delete('/rooms/blocks/{block}', [RoomController::class, 'destroyBlock'])->name('rooms.blocks.destroy');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'exportCsv'])->name('reports.export');

        Route::get('/channels', [IcalController::class, 'index'])->name('channels.index');
        Route::post('/channels', [IcalController::class, 'store'])->name('channels.store');
        Route::post('/channels/sync-all', [IcalController::class, 'syncAll'])->name('channels.sync-all');
        Route::post('/channels/{feed}/sync', [IcalController::class, 'sync'])->name('channels.sync');
        Route::delete('/channels/{feed}', [IcalController::class, 'destroy'])->name('channels.destroy');

        Route::get('/email-templates', [EmailTemplateController::class, 'index'])->name('email-templates.index');
        Route::post('/email-templates', [EmailTemplateController::class, 'store'])->name('email-templates.store');
        Route::put('/email-templates/{template}', [EmailTemplateController::class, 'update'])->name('email-templates.update');
        Route::delete('/email-templates/{template}', [EmailTemplateController::class, 'destroy'])->name('email-templates.destroy');

        Route::get('/site-images', [SiteImageController::class, 'index'])->name('site-images.index');
        Route::put('/site-images/{siteImage}', [SiteImageController::class, 'update'])->name('site-images.update');
        Route::post('/site-images/gallery', [SiteImageController::class, 'storeGalleryPhoto'])->name('site-images.gallery.store');
        Route::delete('/site-images/gallery/{galleryPhoto}', [SiteImageController::class, 'destroyGalleryPhoto'])->name('site-images.gallery.destroy');
    });

    // Admin only
    Route::middleware('role:admin')->group(function () {
        Route::get('/connect', [SettingsController::class, 'connect'])->name('connect.index');
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::post('/settings/sync-lkr', [SettingsController::class, 'syncLkrRate'])->name('settings.sync-lkr');
        Route::post('/settings/regenerate-key', [SettingsController::class, 'regenerateKey'])->name('settings.regenerate-key');
        Route::post('/settings/users', [SettingsController::class, 'storeUser'])->name('settings.users.store');
        Route::post('/settings/users/{user}/reset-2fa', [SettingsController::class, 'resetTwoFactor'])->name('settings.users.reset-2fa');
        Route::delete('/settings/users/{user}', [SettingsController::class, 'deleteUser'])->name('settings.users.destroy');
    });
});
