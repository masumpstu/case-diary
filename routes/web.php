<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\App;
use App\Http\Controllers\Auth;
use App\Http\Controllers\CronController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\Portal;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// ---------------- Installer ----------------
Route::prefix('install')->name('install.')->group(function () {
    Route::get('/', [InstallController::class, 'welcome'])->name('welcome');
    Route::get('/database', [InstallController::class, 'database'])->name('database');
    Route::post('/database', [InstallController::class, 'saveDatabase'])->name('database.save');
    Route::get('/migrate', [InstallController::class, 'migrate'])->name('migrate');
    Route::post('/migrate', [InstallController::class, 'runMigrations'])->name('migrate.run');
    Route::get('/admin', [InstallController::class, 'admin'])->name('admin');
    Route::post('/admin', [InstallController::class, 'saveAdmin'])->name('admin.save');
});

// ---------------- Public ----------------
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/manifest.webmanifest', [PublicController::class, 'manifest'])->name('manifest');
Route::get('/theme.css', [PublicController::class, 'themeCss'])->name('theme.css');
Route::get('/locale/{locale}', [PublicController::class, 'locale'])->name('locale.switch');
Route::get('/numerals/{mode}', [PublicController::class, 'numerals'])->name('numerals.switch');
Route::get('/offline', [PublicController::class, 'offline'])->name('offline');
Route::get('/files/document/{version}', [FileController::class, 'document'])->name('files.document')->middleware('signed');
Route::match(['get', 'post'], '/cron/{token}', [CronController::class, 'run'])->name('cron')->middleware('throttle:30,1');
Route::get('/webhooks/whatsapp', [WebhookController::class, 'whatsappVerify']);
Route::post('/webhooks/whatsapp', [WebhookController::class, 'whatsapp']);
Route::match(['get', 'post'], '/webhooks/sms/{token}', [WebhookController::class, 'sms'])->name('webhooks.sms');

// ---------------- Auth ----------------
Route::middleware('guest')->group(function () {
    Route::get('/login', [Auth\LoginController::class, 'show'])->name('login');
    Route::post('/login', [Auth\LoginController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/two-factor', [Auth\LoginController::class, 'twoFactor'])->name('two-factor.challenge');
    Route::post('/two-factor', [Auth\LoginController::class, 'verifyTwoFactor'])->middleware('throttle:10,1');
    Route::get('/register', [Auth\RegisterController::class, 'show'])->name('register');
    Route::post('/register', [Auth\RegisterController::class, 'register'])->middleware('throttle:5,1');
    Route::get('/forgot-password', [Auth\PasswordController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [Auth\PasswordController::class, 'email'])->name('password.email')->middleware('throttle:5,1');
    Route::get('/reset-password/{token}', [Auth\PasswordController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [Auth\PasswordController::class, 'update'])->name('password.update');
});
Route::post('/logout', [Auth\LoginController::class, 'logout'])->name('logout')->middleware('auth');

// ---------------- Chamber app ----------------
Route::middleware(['auth', 'chamber'])->group(function () {
    Route::get('/dashboard', [App\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/stats', [App\DashboardController::class, 'statsJson'])->name('dashboard.stats');
    Route::get('/more', [App\DashboardController::class, 'more'])->name('more');
    Route::get('/search', [App\DashboardController::class, 'search'])->name('search');

    // Profile & security
    Route::get('/profile', [App\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [App\ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [App\ProfileController::class, 'password'])->name('profile.password');
    Route::post('/profile/two-factor', [App\ProfileController::class, 'enableTwoFactor'])->name('profile.2fa.enable');
    Route::post('/profile/two-factor/confirm', [App\ProfileController::class, 'confirmTwoFactor'])->name('profile.2fa.confirm');
    Route::delete('/profile/two-factor', [App\ProfileController::class, 'disableTwoFactor'])->name('profile.2fa.disable');

    // Subscription
    Route::get('/subscription', [App\SubscriptionController::class, 'show'])->name('subscription.show');
    Route::post('/subscription/pay', [App\SubscriptionController::class, 'pay'])->name('subscription.pay');

    // Courts autocomplete & custom courts
    Route::get('/courts/search', [App\CourtController::class, 'search'])->name('courts.search');
    Route::get('/courts/districts', [App\CourtController::class, 'districts'])->name('courts.districts');
    Route::get('/courts', [App\CourtController::class, 'index'])->name('courts.index');
    Route::post('/courts', [App\CourtController::class, 'store'])->name('courts.store')->middleware('perm:cases.manage');
    Route::delete('/courts/{court}', [App\CourtController::class, 'destroy'])->name('courts.destroy')->middleware('perm:cases.manage');

    // Clients
    Route::middleware('perm:clients.view')->group(function () {
        Route::get('/clients', [App\ClientController::class, 'index'])->name('clients.index');
        Route::get('/clients/lookup', [App\ClientController::class, 'lookup'])->name('clients.lookup');
        Route::get('/clients/create', [App\ClientController::class, 'create'])->name('clients.create')->middleware('perm:clients.manage');
        Route::post('/clients', [App\ClientController::class, 'store'])->name('clients.store')->middleware('perm:clients.manage');
        Route::get('/clients/{client}', [App\ClientController::class, 'show'])->name('clients.show');
        Route::get('/clients/{client}/edit', [App\ClientController::class, 'edit'])->name('clients.edit')->middleware('perm:clients.manage');
        Route::put('/clients/{client}', [App\ClientController::class, 'update'])->name('clients.update')->middleware('perm:clients.manage');
        Route::delete('/clients/{client}', [App\ClientController::class, 'destroy'])->name('clients.destroy')->middleware('perm:clients.manage');
    });

    // Cases
    Route::middleware('perm:cases.view')->group(function () {
        Route::get('/cases', [App\CaseController::class, 'index'])->name('cases.index');
        Route::get('/cases/print', [App\CaseController::class, 'printList'])->name('cases.print');
        Route::get('/cases/create', [App\CaseController::class, 'create'])->name('cases.create')->middleware('perm:cases.manage');
        Route::post('/cases', [App\CaseController::class, 'store'])->name('cases.store')->middleware('perm:cases.manage');
        Route::get('/cases/{case}', [App\CaseController::class, 'show'])->name('cases.show');
        Route::get('/cases/{case}/edit', [App\CaseController::class, 'edit'])->name('cases.edit')->middleware('perm:cases.manage');
        Route::put('/cases/{case}', [App\CaseController::class, 'update'])->name('cases.update')->middleware('perm:cases.manage');
        Route::delete('/cases/{case}', [App\CaseController::class, 'destroy'])->name('cases.destroy')->middleware('perm:cases.delete');
        Route::post('/cases/{case}/notes', [App\CaseController::class, 'addNote'])->name('cases.notes.store')->middleware('perm:cases.manage');
    });

    // Hearings
    Route::middleware('perm:hearings.view')->group(function () {
        Route::get('/hearings', [App\HearingController::class, 'index'])->name('hearings.index');
        Route::get('/hearings/create', [App\HearingController::class, 'create'])->name('hearings.create')->middleware('perm:hearings.manage');
        Route::post('/hearings', [App\HearingController::class, 'store'])->name('hearings.store')->middleware('perm:hearings.manage');
        Route::get('/hearings/{hearing}/edit', [App\HearingController::class, 'edit'])->name('hearings.edit')->middleware('perm:hearings.manage');
        Route::put('/hearings/{hearing}', [App\HearingController::class, 'update'])->name('hearings.update')->middleware('perm:hearings.manage');
        Route::get('/hearings/{hearing}/result', [App\HearingController::class, 'resultForm'])->name('hearings.result')->middleware('perm:hearings.manage');
        Route::post('/hearings/{hearing}/result', [App\HearingController::class, 'saveResult'])->name('hearings.result.save')->middleware('perm:hearings.manage');
        Route::delete('/hearings/{hearing}', [App\HearingController::class, 'destroy'])->name('hearings.destroy')->middleware('perm:hearings.manage');
        Route::get('/calendar', [App\CalendarController::class, 'index'])->name('calendar');
        Route::get('/calendar/events', [App\CalendarController::class, 'events'])->name('calendar.events');
    });

    // Notes & tasks
    Route::get('/notes', [App\NoteController::class, 'index'])->name('notes.index');
    Route::post('/notes', [App\NoteController::class, 'store'])->name('notes.store')->middleware('perm:notes.manage');
    Route::delete('/notes/{note}', [App\NoteController::class, 'destroy'])->name('notes.destroy')->middleware('perm:notes.manage');
    Route::get('/tasks', [App\TaskController::class, 'index'])->name('tasks.index');
    Route::post('/tasks', [App\TaskController::class, 'store'])->name('tasks.store')->middleware('perm:tasks.manage');
    Route::put('/tasks/{task}', [App\TaskController::class, 'update'])->name('tasks.update');
    Route::post('/tasks/{task}/toggle', [App\TaskController::class, 'toggle'])->name('tasks.toggle');
    Route::delete('/tasks/{task}', [App\TaskController::class, 'destroy'])->name('tasks.destroy')->middleware('perm:tasks.manage');

    // Lawyers directory
    Route::get('/lawyers', [App\LawyerController::class, 'index'])->name('lawyers.index');
    Route::post('/lawyers', [App\LawyerController::class, 'store'])->name('lawyers.store')->middleware('perm:lawyers.manage');
    Route::put('/lawyers/{lawyer}', [App\LawyerController::class, 'update'])->name('lawyers.update')->middleware('perm:lawyers.manage');
    Route::delete('/lawyers/{lawyer}', [App\LawyerController::class, 'destroy'])->name('lawyers.destroy')->middleware('perm:lawyers.manage');
    Route::post('/lawyers/import', [App\LawyerController::class, 'import'])->name('lawyers.import')->middleware('perm:lawyers.manage');

    // Documents & scanner
    Route::middleware('perm:documents.view')->group(function () {
        Route::get('/documents', [App\DocumentController::class, 'index'])->name('documents.index');
        Route::get('/documents/scan', [App\DocumentController::class, 'scan'])->name('documents.scan')->middleware('perm:documents.manage');
        Route::post('/documents', [App\DocumentController::class, 'store'])->name('documents.store')->middleware('perm:documents.manage');
        Route::get('/documents/{document}', [App\DocumentController::class, 'show'])->name('documents.show');
        Route::put('/documents/{document}', [App\DocumentController::class, 'update'])->name('documents.update')->middleware('perm:documents.manage');
        Route::post('/documents/{document}/versions', [App\DocumentController::class, 'addVersion'])->name('documents.versions.store')->middleware('perm:documents.manage');
        Route::delete('/documents/{document}', [App\DocumentController::class, 'destroy'])->name('documents.destroy')->middleware('perm:documents.manage');
    });

    // Accounts
    Route::middleware('perm:accounts.view')->group(function () {
        Route::get('/accounts', [App\AccountController::class, 'index'])->name('accounts.index');
        Route::get('/accounts/dues', [App\AccountController::class, 'dues'])->name('accounts.dues');
        Route::post('/payments', [App\AccountController::class, 'storePayment'])->name('payments.store')->middleware('perm:accounts.manage');
        Route::get('/payments/{payment}/receipt', [App\AccountController::class, 'receipt'])->name('payments.receipt');
        Route::delete('/payments/{payment}', [App\AccountController::class, 'destroyPayment'])->name('payments.destroy')->middleware('perm:accounts.manage');
        Route::post('/expenses', [App\AccountController::class, 'storeExpense'])->name('expenses.store')->middleware('perm:accounts.manage');
        Route::delete('/expenses/{expense}', [App\AccountController::class, 'destroyExpense'])->name('expenses.destroy')->middleware('perm:accounts.manage');
    });

    // Drafts
    Route::middleware('perm:drafts.manage')->group(function () {
        Route::get('/drafts', [App\DraftController::class, 'index'])->name('drafts.index');
        Route::get('/drafts/create', [App\DraftController::class, 'create'])->name('drafts.create');
        Route::post('/drafts', [App\DraftController::class, 'store'])->name('drafts.store');
        Route::get('/drafts/{draft}/edit', [App\DraftController::class, 'edit'])->name('drafts.edit');
        Route::put('/drafts/{draft}', [App\DraftController::class, 'update'])->name('drafts.update');
        Route::get('/drafts/{draft}/print', [App\DraftController::class, 'print'])->name('drafts.print');
        Route::get('/drafts/{draft}/pdf', [App\DraftController::class, 'pdf'])->name('drafts.pdf');
        Route::delete('/drafts/{draft}', [App\DraftController::class, 'destroy'])->name('drafts.destroy');
        Route::get('/draft-templates', [App\DraftTemplateController::class, 'index'])->name('draft-templates.index');
        Route::get('/draft-templates/create', [App\DraftTemplateController::class, 'create'])->name('draft-templates.create');
        Route::post('/draft-templates', [App\DraftTemplateController::class, 'store'])->name('draft-templates.store');
        Route::get('/draft-templates/{template}/edit', [App\DraftTemplateController::class, 'edit'])->name('draft-templates.edit');
        Route::put('/draft-templates/{template}', [App\DraftTemplateController::class, 'update'])->name('draft-templates.update');
        Route::delete('/draft-templates/{template}', [App\DraftTemplateController::class, 'destroy'])->name('draft-templates.destroy');
    });

    // Messages (SMS / WhatsApp)
    Route::get('/messages', [App\MessageController::class, 'index'])->name('messages.index');
    Route::post('/messages/send', [App\MessageController::class, 'send'])->name('messages.send')->middleware('perm:messages.send');
    Route::post('/messages/bulk', [App\MessageController::class, 'bulk'])->name('messages.bulk')->middleware('perm:messages.send');
    Route::post('/messages/{message}/retry', [App\MessageController::class, 'retry'])->name('messages.retry')->middleware('perm:messages.send');
    Route::post('/hearings/{hearing}/remind', [App\MessageController::class, 'remindNow'])->name('hearings.remind')->middleware('perm:messages.send');

    // Reports
    Route::middleware('perm:reports.view')->group(function () {
        Route::get('/reports', [App\ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/cause-list', [App\ReportController::class, 'causeList'])->name('reports.cause-list');
        Route::get('/reports/by-court', [App\ReportController::class, 'byCourt'])->name('reports.by-court');
        Route::get('/reports/by-status', [App\ReportController::class, 'byStatus'])->name('reports.by-status');
        Route::get('/reports/clients', [App\ReportController::class, 'clients'])->name('reports.clients');
        Route::get('/reports/income', [App\ReportController::class, 'income'])->name('reports.income')->middleware('perm:accounts.view');
    });

    // Notifications & push
    Route::get('/notifications', [App\NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/feed', [App\NotificationController::class, 'feed'])->name('notifications.feed');
    Route::post('/notifications/read', [App\NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/push/subscribe', [App\NotificationController::class, 'subscribe'])->name('push.subscribe');
    Route::post('/push/unsubscribe', [App\NotificationController::class, 'unsubscribe'])->name('push.unsubscribe');
    Route::post('/push/test', [App\NotificationController::class, 'test'])->name('push.test');

    // Import / backup / activity
    Route::get('/import', [App\ImportController::class, 'index'])->name('import.index')->middleware('perm:clients.manage');
    Route::get('/import/template/{type}', [App\ImportController::class, 'template'])->name('import.template')->middleware('perm:clients.manage');
    Route::post('/import/{type}', [App\ImportController::class, 'import'])->name('import.run')->middleware('perm:clients.manage');
    Route::get('/backup', [App\BackupController::class, 'download'])->name('backup.download')->middleware('perm:backup.download');
    Route::get('/activity', [App\ActivityController::class, 'index'])->name('activity.index')->middleware('perm:settings.manage');

    // Chamber settings & team
    Route::middleware('perm:settings.manage')->prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [App\SettingsController::class, 'edit'])->name('edit');
        Route::put('/profile', [App\SettingsController::class, 'updateProfile'])->name('profile');
        Route::put('/reminders', [App\SettingsController::class, 'updateReminders'])->name('reminders');
        Route::put('/templates', [App\SettingsController::class, 'updateTemplates'])->name('templates');
        Route::put('/gateway', [App\SettingsController::class, 'updateGateway'])->name('gateway');
        Route::put('/whatsapp', [App\SettingsController::class, 'updateWhatsapp'])->name('whatsapp');
        Route::put('/permissions', [App\SettingsController::class, 'updatePermissions'])->name('permissions');
        Route::post('/test-sms', [App\SettingsController::class, 'testSms'])->name('test-sms');
    });
    Route::middleware('perm:users.manage')->group(function () {
        Route::get('/team', [App\TeamController::class, 'index'])->name('team.index');
        Route::post('/team', [App\TeamController::class, 'store'])->name('team.store');
        Route::put('/team/{user}', [App\TeamController::class, 'update'])->name('team.update');
        Route::delete('/team/{user}', [App\TeamController::class, 'destroy'])->name('team.destroy');
    });
});

// ---------------- Super admin ----------------
Route::middleware(['auth', 'superadmin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::resource('chambers', Admin\ChamberController::class)->except(['destroy']);
    Route::post('/chambers/{chamber}/status', [Admin\ChamberController::class, 'status'])->name('chambers.status');
    Route::post('/chambers/{chamber}/sms', [Admin\ChamberController::class, 'addSms'])->name('chambers.sms');
    Route::post('/chambers/{chamber}/plan', [Admin\ChamberController::class, 'changePlan'])->name('chambers.plan');
    Route::delete('/chambers/{chamber}', [Admin\ChamberController::class, 'destroy'])->name('chambers.destroy');
    Route::resource('plans', Admin\PlanController::class)->except(['show']);
    Route::get('/payments', [Admin\PaymentController::class, 'index'])->name('payments.index');
    Route::post('/payments', [Admin\PaymentController::class, 'store'])->name('payments.store');
    Route::post('/payments/{payment}/approve', [Admin\PaymentController::class, 'approve'])->name('payments.approve');
    Route::post('/payments/{payment}/reject', [Admin\PaymentController::class, 'reject'])->name('payments.reject');
    Route::get('/appearance', [Admin\AppearanceController::class, 'edit'])->name('appearance.edit');
    Route::put('/appearance', [Admin\AppearanceController::class, 'update'])->name('appearance.update');
    Route::post('/appearance/reset', [Admin\AppearanceController::class, 'reset'])->name('appearance.reset');
    Route::post('/appearance/from-logo', [Admin\AppearanceController::class, 'fromLogo'])->name('appearance.from-logo');
    Route::post('/fonts', [Admin\AppearanceController::class, 'uploadFont'])->name('fonts.store');
    Route::delete('/fonts/{font}', [Admin\AppearanceController::class, 'deleteFont'])->name('fonts.destroy');
    Route::get('/site', [Admin\SiteController::class, 'edit'])->name('site.edit');
    Route::put('/site', [Admin\SiteController::class, 'update'])->name('site.update');
    Route::get('/messaging', [Admin\MessagingController::class, 'edit'])->name('messaging.edit');
    Route::put('/messaging/sms', [Admin\MessagingController::class, 'updateSms'])->name('messaging.sms');
    Route::put('/messaging/whatsapp', [Admin\MessagingController::class, 'updateWhatsapp'])->name('messaging.whatsapp');
    Route::post('/messaging/test', [Admin\MessagingController::class, 'test'])->name('messaging.test');
    Route::get('/messaging/logs', [Admin\MessagingController::class, 'logs'])->name('messaging.logs');
    Route::resource('holidays', Admin\HolidayController::class)->except(['show', 'create', 'edit']);
    Route::get('/courts', [Admin\CourtController::class, 'index'])->name('courts.index');
    Route::post('/courts', [Admin\CourtController::class, 'store'])->name('courts.store');
    Route::put('/courts/{court}', [Admin\CourtController::class, 'update'])->name('courts.update');
    Route::delete('/courts/{court}', [Admin\CourtController::class, 'destroy'])->name('courts.destroy');
    Route::get('/lawyers', [Admin\LawyerController::class, 'index'])->name('lawyers.index');
    Route::post('/lawyers', [Admin\LawyerController::class, 'store'])->name('lawyers.store');
    Route::post('/lawyers/import', [Admin\LawyerController::class, 'import'])->name('lawyers.import');
    Route::delete('/lawyers/{lawyer}', [Admin\LawyerController::class, 'destroy'])->name('lawyers.destroy');
    Route::get('/system', [Admin\SystemController::class, 'index'])->name('system');
    Route::post('/system/cron-token', [Admin\SystemController::class, 'regenerateCronToken'])->name('system.cron-token');
    Route::post('/system/run-cron', [Admin\SystemController::class, 'runCron'])->name('system.run-cron');
    Route::post('/system/clear-cache', [Admin\SystemController::class, 'clearCache'])->name('system.clear-cache');
    Route::get('/system/backup', [Admin\SystemController::class, 'backup'])->name('system.backup');
    Route::get('/activity', [Admin\SystemController::class, 'activity'])->name('activity');
    Route::get('/profile', [Admin\SystemController::class, 'profile'])->name('profile');
    Route::put('/profile', [Admin\SystemController::class, 'updateProfile'])->name('profile.update');
    Route::post('/profile/two-factor', [App\ProfileController::class, 'enableTwoFactor'])->name('profile.2fa.enable');
    Route::post('/profile/two-factor/confirm', [App\ProfileController::class, 'confirmTwoFactor'])->name('profile.2fa.confirm');
    Route::delete('/profile/two-factor', [App\ProfileController::class, 'disableTwoFactor'])->name('profile.2fa.disable');
});

// ---------------- Client portal ----------------
Route::prefix('portal')->name('portal.')->group(function () {
    Route::middleware('guest:client')->group(function () {
        Route::get('/login', [Portal\AuthController::class, 'show'])->name('login');
        Route::post('/otp', [Portal\AuthController::class, 'sendOtp'])->name('otp')->middleware('throttle:5,10');
        Route::get('/verify', [Portal\AuthController::class, 'verifyForm'])->name('verify');
        Route::post('/verify', [Portal\AuthController::class, 'verify'])->name('verify.submit')->middleware('throttle:10,10');
        Route::post('/choose', [Portal\AuthController::class, 'choose'])->name('choose');
    });
    Route::middleware(['auth:client', 'portal'])->group(function () {
        Route::get('/', [Portal\PortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/cases/{case}', [Portal\PortalController::class, 'case'])->name('case');
        Route::get('/documents/{document}', [Portal\PortalController::class, 'document'])->name('document');
        Route::get('/receipts/{payment}', [Portal\PortalController::class, 'receipt'])->name('receipt');
        Route::post('/logout', [Portal\AuthController::class, 'logout'])->name('logout');
    });
});
