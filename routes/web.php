<?php

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\EnsureGuardIs;
use App\Http\Controllers\PaymentController;
use App\Http\Middleware\EnsureCorrectGuard;
use App\Http\Controllers\SignatureController;
use App\Http\Controllers\admin\RolesController;
use App\Http\Controllers\admin\TasksController;
use App\Http\Controllers\admin\TeamsController;
use App\Http\Controllers\admin\UsersController;
use App\Http\Controllers\admin\ActivityLogController;
use App\Http\Controllers\admin\UserCommissionsController;
use App\Http\Controllers\admin\UserWalletsController;
use App\Http\Controllers\Auth\CaptchaController;
use App\Http\Controllers\admin\DriversController;
use App\Http\Controllers\admin\WalletsController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\admin\TaskClaimsController;
use App\Http\Controllers\admin\TasksAdsController;
use App\Http\Controllers\admin\CustomersController;
use App\Http\Controllers\admin\DashboardController;
use App\Http\Controllers\admin\TeamWalletController;
use App\Http\Controllers\language\LanguageController;
use App\Http\Controllers\PushNotificationsController;
use App\Http\Controllers\admin\settings\TagsController;
use App\Http\Controllers\admin\PlatformWalletController;
use App\Http\Controllers\laravel_example\UserManagement;
use App\Http\Controllers\admin\settings\BackupController;
use App\Http\Controllers\admin\settings\PointsController;
use App\Http\Controllers\admin\settings\RoutesController;
use App\Http\Controllers\admin\CustomsClearanceController;
use App\Http\Controllers\admin\settings\PricingController;
use App\Http\Controllers\admin\settings\SettingsController;
use App\Http\Controllers\admin\settings\TemplateController;
use App\Http\Controllers\admin\settings\VehiclesController;
use App\Http\Controllers\admin\settings\BlockagesController;
use App\Http\Controllers\admin\settings\GeofencesController;
use App\Http\Controllers\admin\settings\PricingTemplateController;
use App\Http\Controllers\admin\settings\SystemStatisticsController;
use App\Http\Controllers\admin\settings\ClearancePricingTemplateController;
use App\Http\Controllers\admin\CustomsClearanceOffersController as AdminOffersController;
use App\Http\Controllers\admin\PlatformReportsController;
use App\Http\Controllers\admin\ProductController;
use App\Http\Controllers\admin\CompanyManagementController;
use App\Http\Controllers\admin\MtahdDealLogsController;

Route::get('/lang/{locale}', [LanguageController::class, 'swap'])->name('lang.switch');
// Local-only test and debug routes
if (app()->environment('local')) {
    Route::get('/active-account', function () {
        return response()->json(['status' => 'debug_active']);
    })->name("active-account-test");

    Route::get('/test-signit', [SignatureController::class, 'testOAuth']);
    Route::get('/test-signature', [SignatureController::class, 'testSignatureRequest']);
}

Route::get('/chosen/vehicles/types/{vehicle}', [VehiclesController::class, 'getTypes']);
Route::get('/chosen/vehicles/sizes/{type}', [VehiclesController::class, 'getSizes']);

Route::get('/refresh-captcha', [CaptchaController::class, 'refresh'])->name('captcha.refresh');

// Public Share Task Route (Protected with Rate Limiting to prevent scraping/enumeration)
Route::get('/share/task/{id}', [App\Http\Controllers\admin\TaskShareController::class, 'share'])
    ->middleware('throttle:30,1')
    ->name('admin.tasks.share_link');

// ──────────────────────────────────────────────────────────────────────────────
// Payment Routes (no session auth required — secured via payment_token)
// ──────────────────────────────────────────────────────────────────────────────
Route::prefix('payment')->name('payment.')->group(function () {
    Route::post('/initiate', [PaymentController::class, 'initiatePayment'])->name('initiate');
    Route::get('/callback', [PaymentController::class, 'handleCallback'])->name('callback');
    Route::get('/result/{status}/{token}', [PaymentController::class, 'showResult'])->name('result');
    Route::get('/{token}', [PaymentController::class, 'showPaymentPage'])->name('page');
});

Route::middleware('rate.limit')->group(function () {

    Route::middleware('guest')->group(function () {
        Route::get('/register/', [RegisterController::class, 'index'])->name('auth.register');

        Route::post('/register/customer', [RegisterController::class, 'registerCustomer'])->name('register.customer');
        Route::post('/register/driver', [RegisterController::class, 'registerDriver'])->name('register.driver');

        // 4. Verify Email Route
        Route::get('/verify/email/{token}', [RegisterController::class, 'verifyEmail'])->name('verify.email');
        Route::post('/resend-verification', [RegisterController::class, 'resendVerification'])->name('resend.verification');

        Route::get('/verify/sent/{email}', function ($email) {
            return view('auth.verify-email', compact('email'));
        })->name('verify.email.sent');

        Route::get('/verify/manual', function (Request $request) {
            $email = $request->email;
            return view('auth.verify-email-manual', compact('email'));
        })->name('verify.manual');

        Route::get('/forgot-password', [RegisterController::class, 'showRequestForm'])->name('password.request');
        Route::post('/forgot-password', [RegisterController::class, 'sendResetLink'])->name('password.reset.request');

        // Reset password
        Route::get('/reset-password', [RegisterController::class, 'showResetForm'])->name('password.reset.form');
        Route::post('/reset-password', [RegisterController::class, 'updatePassword'])->name('password.reset.submit');
    });





    Route::middleware([config('jetstream.auth_session')])->group(function () {
        // Payment routes have been moved to the unified 'payment.' prefix earlier in this file.

        Route::get('/', function () {
            if (Auth::guard('driver')->check()) {
                return redirect()->route('driver.dashboard');
            } elseif (Auth::guard('customer')->check()) {
                return redirect()->route('customer.dashboard');
            } elseif (Auth::guard('web')->check()) {
                if (Auth::guard('web')->user()->investor) {
                    return redirect()->route('investor.dashboard');
                }
                return redirect()->route('user.dashboard');
            } else {
                return redirect()->route('login');
            }
        });

        Route::get('/profile', function () {
            if (Auth::guard('driver')->check()) {
                return redirect()->route('driver.profile');
            } elseif (Auth::guard('customer')->check()) {
                return redirect()->route('customer.profile');
            } elseif (Auth::guard('web')->check()) {
                if (Auth::guard('web')->user()->investor) {
                    return redirect()->route('investor.profile');
                }
                return redirect()->route('user.profile');
            } else {
                return redirect()->route('login');
            }
        });

        Route::post('/custom-logout', [RegisterController::class, 'logout'])->name('custom.logout');



        Route::middleware(['guard.strict:driver'])->group(function () {
            Route::prefix('driver')->group(function () {
                Route::get('/dashboard', [App\Http\Controllers\driver\DashboardController::class, 'index'])->name('driver.dashboard');

                Route::get('/profile', [App\Http\Controllers\driver\DashboardController::class, 'profile'])->name('driver.profile');
                Route::post('/profile/update', [App\Http\Controllers\driver\DashboardController::class, 'updateProfile'])->name('driver.profile.update');
                Route::delete('/profile/delete/{id}', [App\Http\Controllers\driver\DashboardController::class, 'deleteAccount'])->name('driver.profile.delete');

                Route::post('/update-location', [App\Http\Controllers\driver\DashboardController::class, 'updateLocation'])->name('driver.location');
                Route::post('/respond/task', [App\Http\Controllers\driver\DashboardController::class, 'respondToTask'])->name('driver.respond.task');
                Route::post('/task/histories', [App\Http\Controllers\driver\DashboardController::class, 'taskAddToHistories'])->name('task-histories.store');
                Route::post('/task/histories', [App\Http\Controllers\driver\DashboardController::class, 'taskAddToHistories'])->name('task-histories.store');
                Route::get('/task/current/history/{id}', [App\Http\Controllers\driver\DashboardController::class, 'getCurrentTaskHistory'])->name('task-histories.current');
                Route::post('/task/update-status', [App\Http\Controllers\driver\DashboardController::class, 'updateStatus'])->name('driver.task.updateStatus');

                Route::get('/task/list', [App\Http\Controllers\driver\TasksController::class, 'index'])->name('driver.task.list');
                Route::get('/task/list/data', [App\Http\Controllers\driver\TasksController::class, 'getData'])->name('driver.task.data');
                Route::get('/task/list/show/{id}', [App\Http\Controllers\driver\TasksController::class, 'show'])->name('driver.task.show');


                Route::get('/wallet', [App\Http\Controllers\driver\WalletController::class, 'index'])->name('driver.wallet.wallet');
                Route::get('/wallet/data', [App\Http\Controllers\driver\WalletController::class, 'getData'])->name('driver.wallet.data');

                Route::get('/ads', [App\Http\Controllers\driver\TasksAdsController::class, 'index'])->name('driver.ads.ads');
                Route::get('/ads/data', [App\Http\Controllers\driver\TasksAdsController::class, 'getData'])->name('driver.ads.data');
                Route::get('/ads/show/{id}', [App\Http\Controllers\driver\TasksAdsController::class, 'show'])->name('driver.ads.show');
                Route::get('/ads/offers/show/', [App\Http\Controllers\driver\TasksAdsController::class, 'getOffers'])->name('driver.offers.data');
                Route::post('/ads/offers/store/', [App\Http\Controllers\driver\TasksAdsController::class, 'storeOffers'])->name('driver.offers.store');
                Route::get('/ads/offers/accept/task/{id}', [App\Http\Controllers\driver\TasksAdsController::class, 'assignTaskByOffer'])->name('driver.offers.assign');
            });
        });

        // Customer routes


        Route::middleware(['guard.strict:customer'])->group(function () {
            Route::prefix('customer')->group(function () {
                Route::get('/dashboard', [App\Http\Controllers\customer\DashboardController::class, 'index'])->name('customer.dashboard');
                Route::get('/profile', [App\Http\Controllers\customer\DashboardController::class, 'profile'])->name('customer.profile');
                Route::post('/profile/update', [App\Http\Controllers\customer\DashboardController::class, 'updateProfile'])->name('customer.profile.update');
                Route::delete('/profile/delete/{id}', [App\Http\Controllers\customer\DashboardController::class, 'deleteAccount'])->name('customer.profile.delete');

                Route::post('/tasks/validate-step1', [App\Http\Controllers\customer\TasksController::class, 'validateStep1'])->name('customer.task.validateStep1');
                Route::post('/tasks/validate-step2', [App\Http\Controllers\customer\TasksController::class, 'validateStep2'])->name('customer.task.validateStep2');
                Route::post('/tasks/store', [App\Http\Controllers\customer\TasksController::class, 'store'])->name('customer.task.store');
                Route::get('tasks/edit/{id}', [App\Http\Controllers\customer\TasksController::class, 'edit'])->name('customer.tasks.edit');
                Route::post('tasks/edit', [App\Http\Controllers\customer\TasksController::class, 'update'])->name('customer.tasks.update');

                Route::get('/tasks/get/tasks', [App\Http\Controllers\customer\DashboardController::class, 'getTasks'])->name('customer.task.get');
                Route::get('tasks/tracking/{id}', [App\Http\Controllers\customer\TasksController::class, 'taskTracking'])->name('customer.tasks.tracking');

                // Customer Tasks Management
                Route::get('/tasks', [App\Http\Controllers\customer\TasksController::class, 'index'])->name('customer.tasks.index');
                Route::get('/tasks/data', [App\Http\Controllers\customer\TasksController::class, 'getData'])->name('customer.tasks.data');
                Route::get('/tasks/show/{id}', [App\Http\Controllers\customer\TasksController::class, 'show'])->name('customer.tasks.show');
                Route::get('/tasks/track/{id}', [App\Http\Controllers\customer\TasksController::class, 'track'])->name('customer.tasks.track');
                Route::get('/tasks/report', [App\Http\Controllers\customer\TasksController::class, 'generateReport'])->name('customer.tasks.report');
                Route::get('/tasks/download-policy/{id}', [App\Http\Controllers\customer\TasksController::class, 'downloadTaskPolicy'])->name('customer.tasks.download-policy');
                Route::get('/tasks/policy-custom/{id}', [App\Http\Controllers\customer\TasksController::class, 'printCustomPolicy'])->name('customer.tasks.policy_custom');
                Route::get('/tasks/invoice/{id}', [App\Http\Controllers\customer\TasksController::class, 'downloadTaskInvoice'])->name('customer.tasks.invoice');

                Route::post('/tasks/export-excel', [App\Http\Controllers\customer\TasksController::class, 'exportToExcel'])->name('customer.tasks.export-excel');

                // Customer Wallet Management
                Route::get('/wallet', [App\Http\Controllers\customer\WalletController::class, 'index'])->name('customer.wallet.index');
                Route::get('/wallet/data', [App\Http\Controllers\customer\WalletController::class, 'getData'])->name('customer.wallet.data');
                Route::get('/wallet/transactions/{id}/receipt', [App\Http\Controllers\customer\WalletController::class, 'downloadCreditReceipt'])->name('customer.wallet.receipt');

                // Customer Ads Management
                Route::get('/ads', [App\Http\Controllers\customer\AdsController::class, 'index'])->name('customer.ads.index');
                Route::get('/ads/data', [App\Http\Controllers\customer\AdsController::class, 'getData'])->name('customer.ads.data');
                Route::get('/ads/show/{id}', [App\Http\Controllers\customer\AdsController::class, 'show'])->name('customer.ads.show');
                Route::get('/tasks/invoice/{id}', [App\Http\Controllers\customer\TasksController::class, 'downloadTaskInvoice'])->name('customer.tasks.invoice');
                Route::get('/ads/offers/show/', [App\Http\Controllers\customer\AdsController::class, 'getOffers'])->name('customer.offers.data');
                Route::get('/ads/offers/accept/{id}', [App\Http\Controllers\customer\AdsController::class, 'acceptOffer'])->name('customer.ads.offers.accept');
                Route::get('/ads/offers/retract/{id}', [App\Http\Controllers\customer\AdsController::class, 'retractOffer'])->name('customer.ads.offers.retract');

                // Customs Clearance Agent Mange Ads
                Route::get('customs-clearances/ads', [App\Http\Controllers\customer\CustomsClearanceController::class, 'index'])->name('customer.customs-clearances.ads');
                Route::get('customs-clearances/ads/data', [App\Http\Controllers\customer\CustomsClearanceController::class, 'getData'])->name('customer.customs-clearances.ads.data');
                Route::get('customs-clearances/ads/show/{id}', [App\Http\Controllers\customer\CustomsClearanceController::class, 'show'])->name('customer.customs-clearances.ads.show');
                Route::get('customs-clearances/ads/offers/show/', [App\Http\Controllers\customer\CustomsClearanceController::class, 'getOffers'])->name('customer.customs-clearances.offers.data');
                Route::post('customs-clearances/ads/offers/store/', [App\Http\Controllers\customer\CustomsClearanceController::class, 'storeOffers'])->name('customer.customs-clearances.offers.store');
                Route::get('customs-clearances/ads/offers/accept/task/{id}', [App\Http\Controllers\customer\CustomsClearanceController::class, 'assignTaskByOffer'])->name('customer.customs-clearances.offers.assign');


                // Customer Customs Clearance orders - تم نقله إلى ملف منفصل
                Route::get('customs-clearances/orders', [App\Http\Controllers\customer\CustomsClearanceOrdersController::class, 'index'])->name('customer.customs-clearances.orders');
                Route::get('customs-clearances/orders/data', [App\Http\Controllers\customer\CustomsClearanceOrdersController::class, 'data'])->name('customer.customs-clearances.orders.data');
                Route::get('customs-clearances/orders/show/{id}', [App\Http\Controllers\customer\CustomsClearanceOrdersController::class, 'show'])->name('customer.customs-clearances.orders.show');
                Route::post('/customs-clearances/orders/histories', [App\Http\Controllers\customer\CustomsClearanceOrdersController::class, 'taskAddToHistories'])->name('customer.customs-clearances.orders.histories.store');
                Route::post('/customs-clearances/orders/update-status', [App\Http\Controllers\customer\CustomsClearanceOrdersController::class, 'updateStatus'])->name('customer.customs-clearances.orders.updateStatus');
            });
        });


        Route::middleware(['guard.strict:web'])->group(function () {
            Route::post('/push-subscribe', function (Request $request) {
                if (!empty($request->user()->investor)) {
                    if (method_exists($request->user(), 'pushSubscriptions')) {
                        $request->user()->pushSubscriptions()->delete();
                    }
                    return response()->json(['status' => 'skipped', 'message' => 'Investors do not subscribe to admin notifications']);
                }

                $request->user()->updatePushSubscription(
                    $request->endpoint,
                    $request->keys['p256dh'],
                    $request->keys['auth']
                );
            })->name('notifications.subscribe');

            Route::get('/send-notification', [PushNotificationsController::class, 'index'])->name('notifications.send');
            Route::prefix('admin')->middleware('block.investor')->group(function () {

                Route::get('/', [DashboardController::class, 'index'])->name('user.dashboard');

                // My Commission Wallet (Personal wallet for non-investor users / brokers)
                Route::prefix('my-wallet')->name('admin.my-wallet.')->middleware('permission:access_my_commission_wallet')->group(function () {
                    Route::get('/', [App\Http\Controllers\admin\UserPersonalWalletController::class, 'index'])->name('index');
                    Route::get('/export', [App\Http\Controllers\admin\UserPersonalWalletController::class, 'exportExcel'])->name('export');
                    Route::post('/request-withdrawal', [App\Http\Controllers\admin\UserPersonalWalletController::class, 'requestWithdrawal'])->name('request-withdrawal');
                });

                // Task Invoice Download
                Route::get('/tasks/{id}/invoice', [TasksController::class, 'downloadTaskInvoice'])->name('tasks.invoice');

                // Wallet Credit Receipt Download
                Route::get('/wallets/transactions/{id}/receipt', [WalletsController::class, 'downloadCreditReceipt'])->name('wallets.transaction.receipt');

                // Admin System Notifications (Personal Inbox)
                Route::prefix('system-notifications')->name('system.notifications.')->group(function () {
                    Route::get('/', [App\Http\Controllers\admin\NotificationController::class, 'index'])->name('index');
                    Route::get('/all', [App\Http\Controllers\admin\NotificationController::class, 'allNotificationsView'])->name('all');
                    Route::get('/unread-count', [App\Http\Controllers\admin\NotificationController::class, 'unreadCount'])->name('unread-count');
                    Route::get('/latest-unshown', [App\Http\Controllers\admin\NotificationController::class, 'latestUnshown'])->name('latest-unshown');
                    Route::post('/{id}/read', [App\Http\Controllers\admin\NotificationController::class, 'markAsRead'])->name('read');
                    Route::post('/{id}/toggle-read', [App\Http\Controllers\admin\NotificationController::class, 'toggleRead'])->name('toggle-read');
                    Route::match(['POST', 'DELETE'], '/{id}/delete', [App\Http\Controllers\admin\NotificationController::class, 'destroy'])->name('delete');
                    Route::post('/mark-all-read', [App\Http\Controllers\admin\NotificationController::class, 'markAllAsRead'])->name('mark-all-read');
                    Route::post('/delete-all-read', [App\Http\Controllers\admin\NotificationController::class, 'deleteAllRead'])->name('delete-all-read');
                });

                // Admin Notification Settings
                Route::prefix('settings/notifications')->name('admin.settings.notifications.')->group(function () {
                    Route::get('/', [App\Http\Controllers\admin\settings\NotificationSettingsController::class, 'index'])->name('index');
                    Route::post('/{id}/toggle', [App\Http\Controllers\admin\settings\NotificationSettingsController::class, 'toggleChannel'])->name('toggle');
                    Route::post('/{id}/update', [App\Http\Controllers\admin\settings\NotificationSettingsController::class, 'update'])->name('update');
                });

                // Signature Management Routes
                Route::prefix('signature')->name('admin.signature.')->group(function () {
                    Route::post('/upload', [App\Http\Controllers\admin\SignatureController::class, 'upload'])->name('upload');
                    Route::get('/get', [App\Http\Controllers\admin\SignatureController::class, 'get'])->name('get');
                    Route::post('/delete', [App\Http\Controllers\admin\SignatureController::class, 'delete'])->name('delete');
                });

                // Manual Notifications Routes
                Route::prefix('notifications')->name('admin.notifications.')->group(function () {
                    Route::post('send-to-driver', [App\Http\Controllers\admin\ManualNotificationController::class, 'sendToDriver'])
                        ->name('send.driver');

                    Route::post('send-to-multiple-drivers', [App\Http\Controllers\admin\ManualNotificationController::class, 'sendToMultipleDrivers'])
                        ->name('send.multiple.drivers');

                    Route::post('send-to-customer', [App\Http\Controllers\admin\ManualNotificationController::class, 'sendToCustomer'])
                        ->name('send.customer');

                    Route::post('send-to-task-driver', [App\Http\Controllers\admin\ManualNotificationController::class, 'sendToTaskDriver'])
                        ->name('send.task.driver');

                    Route::post('send-to-task-customer', [App\Http\Controllers\admin\ManualNotificationController::class, 'sendToTaskCustomer'])
                        ->name('send.task.customer');
                });
                
                // WhatsApp Templates
                Route::get('whatsapp-templates/data', [App\Http\Controllers\admin\WhatsappTemplatesController::class, 'getData'])->name('admin.whatsapp-templates.data');
                Route::post('whatsapp-templates/status', [App\Http\Controllers\admin\WhatsappTemplatesController::class, 'changeStatus'])->name('admin.whatsapp-templates.status');
                Route::post('whatsapp-templates/delete', [App\Http\Controllers\admin\WhatsappTemplatesController::class, 'destroy'])->name('admin.whatsapp-templates.delete');
                Route::post('whatsapp-templates/fetch-cloud', [App\Http\Controllers\admin\WhatsappTemplatesController::class, 'fetchFromCloud'])->name('admin.whatsapp-templates.fetch-cloud');
                Route::resource('whatsapp-templates', App\Http\Controllers\admin\WhatsappTemplatesController::class)
                    ->names('admin.whatsapp-templates');

                // WhatsApp OTP Test (Saei)
                Route::get('whatsapp-otp-test', [App\Http\Controllers\admin\WhatsappOtpTestController::class, 'index'])->name('admin.whatsapp-otp-test.index');
                Route::post('whatsapp-otp-test/send', [App\Http\Controllers\admin\WhatsappOtpTestController::class, 'send'])->name('admin.whatsapp-otp-test.send');
                Route::post('whatsapp-otp-test/verify', [App\Http\Controllers\admin\WhatsappOtpTestController::class, 'verify'])->name('admin.whatsapp-otp-test.verify');

                // WhatsApp Chat & Logs
                Route::get('whatsapp-chat', [App\Http\Controllers\admin\WhatsappChatController::class, 'index'])->name('admin.whatsapp-chat.index');
                Route::get('whatsapp-chat/widget-summary', [App\Http\Controllers\admin\WhatsappChatController::class, 'widgetSummary'])->name('admin.whatsapp-chat.widget-summary');
                Route::get('whatsapp-chat/media/{messageId}', [App\Http\Controllers\admin\WhatsappChatController::class, 'streamMedia'])->name('admin.whatsapp-chat.media');
                Route::get('whatsapp-chat/{id}/messages', [App\Http\Controllers\admin\WhatsappChatController::class, 'getMessages'])->name('admin.whatsapp-chat.messages');
                Route::get('whatsapp-chat/{id}/poll', [App\Http\Controllers\admin\WhatsappChatController::class, 'pollMessages'])->name('admin.whatsapp-chat.poll');
                Route::post('whatsapp-chat/{id}/send', [App\Http\Controllers\admin\WhatsappChatController::class, 'sendMessage'])->name('admin.whatsapp-chat.send');
                Route::post('whatsapp-chat/{id}/send-media', [App\Http\Controllers\admin\WhatsappChatController::class, 'sendMedia'])->name('admin.whatsapp-chat.send-media');
                Route::post('whatsapp-chat/{id}/mark-read', [App\Http\Controllers\admin\WhatsappChatController::class, 'markRead'])->name('admin.whatsapp-chat.mark-read');
                Route::post('whatsapp-chat/{id}/send-template', [App\Http\Controllers\admin\WhatsappChatController::class, 'sendTemplate'])->name('admin.whatsapp-chat.send-template');
                Route::post('whatsapp-chat/{id}/send-open-chat', [App\Http\Controllers\admin\WhatsappChatController::class, 'sendOpenChatTemplate'])->name('admin.whatsapp-chat.send-open-chat');
                Route::post('whatsapp-chat/start-new', [App\Http\Controllers\admin\WhatsappChatController::class, 'startNewChat'])->name('admin.whatsapp-chat.start-new');
                Route::get('whatsapp-logs', [App\Http\Controllers\admin\WhatsappLogController::class, 'index'])->name('admin.whatsapp-logs.index');
                
                // WhatsApp Broadcast
                Route::get('whatsapp-broadcast', [App\Http\Controllers\admin\WhatsappBroadcastController::class, 'index'])->name('admin.whatsapp-broadcast.index');
                Route::get('whatsapp-broadcast/search', [App\Http\Controllers\admin\WhatsappBroadcastController::class, 'searchTarget'])->name('admin.whatsapp-broadcast.search');
                Route::get('whatsapp-broadcast/template/{id}', [App\Http\Controllers\admin\WhatsappBroadcastController::class, 'getTemplate'])->name('admin.whatsapp-broadcast.template');
                Route::post('whatsapp-broadcast/send', [App\Http\Controllers\admin\WhatsappBroadcastController::class, 'send'])->name('admin.whatsapp-broadcast.send');

                Route::get('/dashboard', [DashboardController::class, 'driversIndex'])->name('dashboard.dashboard');
                Route::get('dashboard/tasks/data', [DashboardController::class, 'getTasksData'])->name('dashboard.tasks.data');
                Route::get('dashboard/drivers/data', [DashboardController::class, 'getDriversData'])->name('dashboard.drivers.data');

                Route::get('/profile', [UsersController::class, 'profile'])->name('user.profile');
                Route::post('/profile/update', [UsersController::class, 'updateProfile'])->name('user.profile.update');

                // Notes routes
                Route::prefix('notes')->group(function () {
                    Route::get('/', [App\Http\Controllers\NotesController::class, 'index'])->name('notes.index');
                    Route::post('/', [App\Http\Controllers\NotesController::class, 'store'])->name('notes.store');
                    Route::put('/{note}', [App\Http\Controllers\NotesController::class, 'update'])->name('notes.update');
                    Route::delete('/{note}', [App\Http\Controllers\NotesController::class, 'destroy'])->name('notes.destroy');
                });


                Route::get('/users', [UsersController::class, 'index'])->name('user.users');
                Route::get('/users/data', [UsersController::class, 'getData'])->name('user.data');
                Route::post('/users', [UsersController::class, 'store'])->name('user.create');
                Route::post('/users/reset-password/{id}', [UsersController::class, 'resetPass'])->name('user.reset');
                Route::post('/users/status', [UsersController::class, 'chang_status'])->name('user.status');
                Route::get('/users/edit/{id}', [UsersController::class, 'edit'])->name('user.show');
                Route::delete('/users/delete/{id}', [UsersController::class, 'destroy'])->name('user.delete');
                Route::post('/users/{id}/wallet/debt-ceiling', [UsersController::class, 'updateWalletDebtCeiling'])->name('user.wallet.debt_ceiling');

                // Activity Logs Routes
                Route::group(['middleware' => ['permission:view_activity_logs']], function () {
                    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('admin.activity_logs');
                    Route::get('/activity-logs/data', [ActivityLogController::class, 'getData'])->name('admin.activity_logs.data');
                    Route::get('/activity-logs/show/{id}', [ActivityLogController::class, 'show'])->name('admin.activity_logs.show');
                });

                // Investor Management Routes

                // Banks
                Route::resource('banks', \App\Http\Controllers\admin\BankController::class)->names('admin.banks');

                Route::prefix('investors')->name('admin.investors.')->group(function () {
                    Route::get('/', [\App\Http\Controllers\admin\InvestorController::class, 'index'])->name('index');
                    Route::get('/invoices', [\App\Http\Controllers\admin\InvestorInvoicesController::class, 'index'])->name('invoices.index');
                    Route::get('/invoices/data', [\App\Http\Controllers\admin\InvestorInvoicesController::class, 'getData'])->name('invoices.data');
                    Route::get('/invoices/export', [\App\Http\Controllers\admin\InvestorInvoicesController::class, 'export'])->name('invoices.export');
                    Route::get('/invoices/{invoiceId}/details', [\App\Http\Controllers\admin\InvestorInvoicesController::class, 'details'])->name('invoices.details');
                    Route::get('/{investorId}/invoices', [\App\Http\Controllers\admin\InvestorInvoicesController::class, 'index'])->whereNumber('investorId')->name('invoices.investor');
                    Route::get('/audit', [\App\Http\Controllers\admin\InvestorAuditController::class, 'index'])->name('audit');
                    Route::get('/audit/problematic-tasks-data', [\App\Http\Controllers\admin\InvestorAuditController::class, 'getProblematicTasksData'])->name('audit.problematic-tasks-data');
                    Route::get('/audit/canceled-tasks-data', [\App\Http\Controllers\admin\InvestorAuditController::class, 'getCanceledTasksData'])->name('audit.canceled-tasks-data');
                    Route::get('/audit/commission-audit-data', [\App\Http\Controllers\admin\InvestorAuditController::class, 'getCommissionAuditTableData'])->name('audit.commission-audit-data');
                    Route::get('/audit/export-excel', [\App\Http\Controllers\admin\InvestorAuditController::class, 'exportExcel'])->name('audit.export');
                    Route::post('/audit/update-funding', [\App\Http\Controllers\admin\InvestorAuditController::class, 'updateFundingAmount'])->name('audit.update-funding');
                    Route::post('/audit/edit-funding', [\App\Http\Controllers\admin\InvestorAuditController::class, 'updateFundingAmount'])->name('audit.edit-funding');
                    Route::delete('/audit/delete-orphaned-tx', [\App\Http\Controllers\admin\InvestorAuditController::class, 'deleteOrphanedTransaction'])->name('audit.delete-orphaned-tx');
                    Route::post('/audit/delete-orphaned-refund', [\App\Http\Controllers\admin\InvestorAuditController::class, 'deleteOrphanedTransaction'])->name('audit.delete-orphaned-refund');
                    Route::post('/audit/settle-canceled-task', [\App\Http\Controllers\admin\InvestorAuditController::class, 'settleCanceledTask'])->name('audit.settle-canceled-task');
                    Route::post('/audit/batch-settle-canceled-tasks', [\App\Http\Controllers\admin\InvestorAuditController::class, 'batchSettleCanceledTasks'])->name('audit.batch-settle-canceled-tasks');
                    Route::post('/audit/settle-commission', [\App\Http\Controllers\admin\InvestorAuditController::class, 'settleCommission'])->name('audit.settle-commission');
                    Route::post('/audit/batch-settle-commissions', [\App\Http\Controllers\admin\InvestorAuditController::class, 'batchSettleCommissions'])->name('audit.batch-settle-commissions');
                    Route::get('/data', [\App\Http\Controllers\admin\InvestorController::class, 'getData'])->name('data');
                    Route::get('/export-all-excel', [\App\Http\Controllers\admin\InvestorController::class, 'exportAllInvestorsExcel'])->name('export-all-excel');
                    Route::post('/store', [\App\Http\Controllers\admin\InvestorController::class, 'store'])->name('store');
                    Route::post('/reset-password', [\App\Http\Controllers\admin\InvestorController::class, 'resetPass'])->name('reset-password');
                    Route::get('/show/{id}', [\App\Http\Controllers\admin\InvestorController::class, 'show'])->name('show');
                    Route::get('/{id}/available-tasks', [\App\Http\Controllers\admin\InvestorController::class, 'getAvailableHistoricalTasks'])->name('available-tasks');
                    Route::post('/link-tasks', [\App\Http\Controllers\admin\InvestorController::class, 'linkHistoricalTasks'])->name('link-tasks');
                    Route::delete('/delete/{id}', [\App\Http\Controllers\admin\InvestorController::class, 'destroy'])->name('delete');

                    // Wallet management
                    Route::get('/{userId}/invest-wallet', [\App\Http\Controllers\admin\InvestorWalletsController::class, 'show'])->name('invest-wallet');
                    Route::get('/{userId}/invest-wallet/export', [\App\Http\Controllers\admin\InvestorWalletsController::class, 'exportExcel'])->name('invest-wallet.export');
                    Route::get('/{userId}/invest-wallet/transactions', [\App\Http\Controllers\admin\InvestorWalletsController::class, 'getTransactions'])->name('invest-wallet.getTransactions');
                    Route::post('/invest-wallet/transaction', [\App\Http\Controllers\admin\InvestorWalletsController::class, 'addTransaction'])->name('invest-wallet.addTransaction');
                    Route::post('/invest-wallet/transaction/convert/{id}', [\App\Http\Controllers\admin\InvestorWalletsController::class, 'convertTransactionToRefund'])->name('invest-wallet.convertTransaction');
                    Route::delete('/invest-wallet/transaction/delete/{id}', [\App\Http\Controllers\admin\InvestorWalletsController::class, 'destroyTransaction'])->name('invest-wallet.destroyTransaction');
                    Route::delete('/invest-wallet/transaction/delete-settlement/{id}', [\App\Http\Controllers\admin\InvestorWalletsController::class, 'destroySettlementTransaction'])->name('invest-wallet.destroySettlement');
                    Route::delete('/invest-wallet/transaction/cancel-investment/{id}', [\App\Http\Controllers\admin\InvestorWalletsController::class, 'cancelInvestment'])->name('invest-wallet.cancelInvestment');
                    Route::get('/invest-wallet/transaction/receipt/{id}', [\App\Http\Controllers\admin\InvestorWalletsController::class, 'downloadReceipt'])->name('invest-wallet.downloadReceipt');

                    Route::get('/{userId}/invest-wallet/check-funding', [\App\Http\Controllers\admin\InvestorWalletsController::class, 'checkFunding'])->name('invest-wallet.checkFunding');
                    Route::post('/{userId}/invest-wallet/fix-funding', [\App\Http\Controllers\admin\InvestorWalletsController::class, 'fixFunding'])->name('invest-wallet.fixFunding');
                    Route::get('/{userId}/invest-wallet/unsettled-tasks', [\App\Http\Controllers\admin\InvestorWalletsController::class, 'getUnsettledTasks'])->name('invest-wallet.unsettledTasks');
                    Route::post('/{userId}/invest-wallet/manual-settlement', [\App\Http\Controllers\admin\InvestorWalletsController::class, 'manualSettlement'])->name('invest-wallet.manualSettlement');

                    // Missing Payments Tool
                    Route::get('/{userId}/invest-wallet/missing-payments', [\App\Http\Controllers\admin\InvestorWalletsController::class, 'getMissingPayments'])->name('invest-wallet.missingPayments');
                    Route::post('/invest-wallet/restore-payment', [\App\Http\Controllers\admin\InvestorWalletsController::class, 'restorePayment'])->name('invest-wallet.restorePayment');

                    // Capital Withdrawal Requests
                    Route::get('/{userId}/invest-wallet/withdraw-requests', [\App\Http\Controllers\admin\InvestorWalletsController::class, 'getWithdrawalRequests'])->name('invest-wallet.withdrawRequests');
                    Route::post('/invest-wallet/withdraw-request/approve/{id}', [\App\Http\Controllers\admin\InvestorWalletsController::class, 'approveWithdrawalRequest'])->name('invest-wallet.approveWithdrawal');
                    Route::post('/invest-wallet/withdraw-request/reject/{id}', [\App\Http\Controllers\admin\InvestorWalletsController::class, 'rejectWithdrawalRequest'])->name('invest-wallet.rejectWithdrawal');
                    Route::post('/invest-wallet/withdraw-request/execute/{id}', [\App\Http\Controllers\admin\InvestorWalletsController::class, 'executeWithdrawalRequest'])->name('invest-wallet.executeWithdrawal');

                    // Commission Withdrawal Requests (إدارة طلبات سحب العمولات للمستثمرين)
                    Route::get('/commission-withdrawals', [\App\Http\Controllers\admin\AdminInvestorCommissionWithdrawalsController::class, 'index'])->name('commission-withdrawals.index');
                    Route::post('/commission-withdrawals/{id}/approve', [\App\Http\Controllers\admin\AdminInvestorCommissionWithdrawalsController::class, 'approve'])->name('commission-withdrawals.approve');
                    Route::post('/commission-withdrawals/{id}/reject', [\App\Http\Controllers\admin\AdminInvestorCommissionWithdrawalsController::class, 'reject'])->name('commission-withdrawals.reject');
                });

                // B2B Module Routes
                Route::prefix('b2b')->name('b2b.')->group(function () {
                    // Provinces Management
                    Route::get('/provinces', [CompanyManagementController::class, 'provincesIndex'])->name('provinces');
                    Route::get('/provinces/data', [CompanyManagementController::class, 'getProvincesData'])->name('provinces.data');
                    Route::post('/provinces/store', [CompanyManagementController::class, 'storeProvince'])->name('provinces.store');
                    Route::get('/provinces/{id}', [CompanyManagementController::class, 'getProvince'])->name('provinces.show');
                    Route::delete('/provinces/{id}', [CompanyManagementController::class, 'deleteProvince'])->name('provinces.delete');

                    // Companies Management
                    Route::get('/companies', [CompanyManagementController::class, 'companiesIndex'])->name('companies');
                    Route::get('/companies/data', [CompanyManagementController::class, 'getCompaniesData'])->name('companies.data');

                    // Warehouses Management
                    Route::get('/warehouses', [CompanyManagementController::class, 'warehousesIndex'])->name('warehouses');
                    Route::get('/warehouses/data', [CompanyManagementController::class, 'getWarehousesData'])->name('warehouses.data');
                    Route::post('/warehouses/store', [CompanyManagementController::class, 'storeWarehouse'])->name('warehouses.store');
                    Route::get('/warehouses/{id}', [CompanyManagementController::class, 'getWarehouse'])->name('warehouses.show');
                    Route::delete('/warehouses/{id}', [CompanyManagementController::class, 'deleteWarehouse'])->name('warehouses.delete');

                    // End Clients Management
                    Route::get('/end-clients', [CompanyManagementController::class, 'endClientsIndex'])->name('end-clients');
                    Route::get('/end-clients/data', [CompanyManagementController::class, 'getEndClientsData'])->name('end-clients.data');
                    Route::post('/end-clients/store', [CompanyManagementController::class, 'storeEndClient'])->name('end-clients.store');
                    Route::post('/end-clients/import', [CompanyManagementController::class, 'importEndClients'])->name('end-clients.import');
                    Route::get('/end-clients/{id}', [CompanyManagementController::class, 'getEndClient'])->name('end-clients.show');
                    Route::delete('/end-clients/{id}', [CompanyManagementController::class, 'deleteEndClient'])->name('end-clients.delete');

                    // Pricing Matrix Management
                    Route::get('/pricing/{companyId}', [\App\Http\Controllers\admin\CompanyRoutePricingController::class, 'index'])->name('pricing.index');
                    Route::get('/pricing/{companyId}/routes', [\App\Http\Controllers\admin\CompanyRoutePricingController::class, 'getRoutes'])->name('pricing.routes');
                    Route::post('/pricing/routes/store', [\App\Http\Controllers\admin\CompanyRoutePricingController::class, 'storeRoute'])->name('pricing.routes.store');
                    Route::get('/pricing/routes/{id}', [\App\Http\Controllers\admin\CompanyRoutePricingController::class, 'getRoute'])->name('pricing.routes.show');
                    Route::delete('/pricing/routes/{id}', [\App\Http\Controllers\admin\CompanyRoutePricingController::class, 'deleteRoute'])->name('pricing.routes.delete');

                    // Company Pricing Config (Commission / VAT)
                    Route::get('/config/{companyId}', [\App\Http\Controllers\admin\CompanyRoutePricingController::class, 'configIndex'])->name('config.index');
                    Route::post('/config/{companyId}', [\App\Http\Controllers\admin\CompanyRoutePricingController::class, 'saveConfig'])->name('config.save');

                    // AJAX helpers for Task Creation
                    Route::get('/get-warehouses/{companyId}', [CompanyManagementController::class, 'getWarehouses'])->name('get-warehouses');
                    Route::get('/get-end-clients/{companyId}', [CompanyManagementController::class, 'getEndClients'])->name('get-end-clients');
                    Route::post('/resolve-price', [\App\Http\Controllers\admin\CompanyRoutePricingController::class, 'resolvePrice'])->name('resolve-price');

                    // ── B2B Task Routes ───────────────────────────────────
                    Route::prefix('tasks')->name('tasks.')->group(function () {
                        Route::post('/', [\App\Http\Controllers\admin\B2bTaskController::class, 'store'])->name('store');
                        Route::put('/{task}', [\App\Http\Controllers\admin\B2bTaskController::class, 'update'])->name('update');
                        Route::get('/{task}/data', [\App\Http\Controllers\admin\B2bTaskController::class, 'getData'])->name('data');
                    });

                    // ── B2B API Helpers for Modal ─────────────────────────
                    Route::prefix('api')->name('api.')->group(function () {
                        Route::get('/companies/{companyId}/warehouses', [\App\Http\Controllers\admin\B2bTaskController::class, 'getWarehouses'])->name('warehouses');
                        Route::get('/companies/{companyId}/end-clients', [\App\Http\Controllers\admin\B2bTaskController::class, 'getEndClients'])->name('end-clients');
                        Route::get('/vehicles', [\App\Http\Controllers\admin\B2bTaskController::class, 'getVehicles'])->name('vehicles');
                        Route::get('/vehicle-sizes', [\App\Http\Controllers\admin\B2bTaskController::class, 'getVehicleSizes'])->name('vehicle-sizes');
                        Route::post('/calculate-price', [\App\Http\Controllers\admin\B2bTaskController::class, 'calculatePrice'])->name('calculate-price');
                    });
                });

                // Is-Company check (used in Task creation form)
                Route::get('/customers/{id}/is-company', [\App\Http\Controllers\admin\CompanyRoutePricingController::class, 'isCompany'])->name('customers.is-company');


                // User Commissions Routes
                Route::get('/commissions', [UserCommissionsController::class, 'index'])->name('admin.commissions.index');
                Route::get('/commissions/data', [UserCommissionsController::class, 'getData'])->name('admin.commissions.getData');
                Route::post('/commissions', [UserCommissionsController::class, 'store'])->name('admin.commissions.store');
                Route::get('/commissions/edit/{id}', [UserCommissionsController::class, 'edit'])->name('admin.commissions.edit');
                Route::delete('/commissions', [UserCommissionsController::class, 'destroy'])->name('admin.commissions.destroy');
                Route::post('/commissions/status', [UserCommissionsController::class, 'changeStatus'])->name('admin.commissions.changeStatus');
                Route::get('/commissions/customer/{customerId}', [UserCommissionsController::class, 'getCommissionsByCustomer'])->name('admin.commissions.byCustomer');
                Route::get('/commissions/generate-old-commissions', [UserCommissionsController::class, 'generateOldCommissions'])->name('admin.commissions.generateOldCommissions');

                // User Wallets Routes
                Route::get('/users/{userId}/wallet', [UserWalletsController::class, 'show'])->name('admin.user-wallets.show');
                Route::get('/users/{userId}/wallet/export', [UserWalletsController::class, 'exportExcel'])->name('admin.user-wallets.export');
                Route::get('/users/{userId}/wallet/transactions', [UserWalletsController::class, 'getTransactions'])->name('admin.user-wallets.getTransactions');
                Route::post('/user-wallets/transaction', [UserWalletsController::class, 'addTransaction'])->name('admin.user-wallets.addTransaction');
                Route::get('/user-wallets/transaction/edit/{id}', [UserWalletsController::class, 'editTransaction'])->name('admin.user-wallets.editTransaction');
                Route::delete('/user-wallets/transaction/delete/{id}', [UserWalletsController::class, 'destroyTransaction'])->name('admin.user-wallets.destroyTransaction');
                Route::delete('/user-wallets/duplicate-commission/delete/{id}', [UserWalletsController::class, 'destroyDuplicateCommission'])->name('admin.user-wallets.destroyDuplicateCommission');

                Route::post('/user-wallets/withdrawal', [UserWalletsController::class, 'processWithdrawal'])->name('admin.user-wallets.withdrawal');
                Route::get('/user-wallets/{userId}/stats', [UserWalletsController::class, 'getWalletStats'])->name('admin.user-wallets.stats');
                Route::post('/users/{userId}/wallet/clear', [UserWalletsController::class, 'clearWallet'])->name('admin.user-wallets.clear');
                Route::get('/users/{userId}/wallet/search-task', [UserWalletsController::class, 'searchTaskForCommission'])->name('admin.user-wallets.search-task');
                Route::post('/users/{userId}/wallet/calculate-manual', [UserWalletsController::class, 'calculateManualCommission'])->name('admin.user-wallets.calculate-manual');
                Route::post('/users/{userId}/wallet/calculate-general', [UserWalletsController::class, 'calculateGeneralCommissions'])->name('admin.user-wallets.calculate-general');
                Route::post('/users/{userId}/wallet/calculate-tasks', [UserWalletsController::class, 'calculateTasksCommissions'])->name('admin.user-wallets.calculate-tasks');
                Route::post('/users/{userId}/wallet/calculate-broker', [UserWalletsController::class, 'calculateBrokerCommissions'])->name('admin.user-wallets.calculate-broker');
                Route::post('/users/{userId}/wallet/calculate-truck-broker', [UserWalletsController::class, 'calculateTruckBrokerCommissions'])->name('admin.user-wallets.calculate-truck-broker');
                Route::get('/users/{userId}/wallet/preview-old-truck-broker', [UserWalletsController::class, 'previewOldTruckBrokerCommissions'])->name('admin.user-wallets.preview-old-truck-broker');
                Route::get('/users/wallet/preview-all-old-truck-broker', [UserWalletsController::class, 'previewAllOldTruckBrokerCommissions'])->name('admin.user-wallets.preview-all-old-truck-broker');
                Route::get('/users/{userId}/wallet/export-old-truck-broker', [UserWalletsController::class, 'exportOldTruckBrokerCommissions'])->name('admin.user-wallets.export-old-truck-broker');
                Route::get('/users/wallet/export-all-old-truck-broker', [UserWalletsController::class, 'exportAllOldTruckBrokerCommissions'])->name('admin.user-wallets.export-all-old-truck-broker');
                Route::post('/users/{userId}/wallet/calculate-old-truck-broker', [UserWalletsController::class, 'calculateOldTruckBrokerCommissions'])->name('admin.user-wallets.calculate-old-truck-broker');
                Route::post('/users/{userId}/wallet/reinvest-profits', [UserWalletsController::class, 'reinvestProfits'])->name('admin.user-wallets.reinvest-profits');
                Route::get('/users/{userId}/wallet/tasks-funding', [UserWalletsController::class, 'tasksForFunding'])->name('admin.user-wallets.tasks-funding');
                Route::post('/users/{userId}/wallet/pay-task/{task}', [UserWalletsController::class, 'fundTask'])->name('admin.user-wallets.pay-task');

                // User Wallet Payment Request Routes
                Route::get('/users/{userId}/wallet/payment-request-data', [UserWalletsController::class, 'getPaymentRequestData'])->name('admin.user-wallets.payment-request-data');
                Route::post('/user-wallets/{walletId}/log-payment-request', [UserWalletsController::class, 'logPaymentRequest'])->name('admin.user-wallets.log-payment-request');
                Route::get('/user-wallets/{walletId}/payment-request-logs', [UserWalletsController::class, 'getPaymentRequestLogs'])->name('admin.user-wallets.payment-request-logs');

                // Mtahd (Amnn) Escrow Logs & Operations Routes
                Route::prefix('mtahd-logs')->name('admin.mtahd.')->group(function () {
                    Route::get('/', [MtahdDealLogsController::class, 'index'])->name('index');
                    Route::get('/data', [MtahdDealLogsController::class, 'data'])->name('data');
                    Route::get('/{id}', [MtahdDealLogsController::class, 'show'])->name('show');
                });

                Route::prefix('mtahd-deals')->name('admin.mtahd.deals.')->group(function () {
                    Route::post('/create-for-task/{taskId}', [MtahdDealLogsController::class, 'createDealForTask'])->name('createForTask');
                    Route::post('/{dealNumber}/release', [MtahdDealLogsController::class, 'releaseDeal'])->name('release');
                    Route::post('/{dealNumber}/cancel', [MtahdDealLogsController::class, 'cancelDeal'])->name('cancel');
                    Route::post('/{dealNumber}/check-status', [MtahdDealLogsController::class, 'checkDealStatus'])->name('checkStatus');
                });



                Route::get('/roles', [RolesController::class, 'index'])->name('role.roles');
                Route::post('/roles', [RolesController::class, 'store'])->name('role.create');
                Route::post('/roles/edit', [RolesController::class, 'update'])->name('role.edit');
                Route::delete('/roles/delete/{id}', [RolesController::class, 'destroy'])->name('role.delete');
                Route::get('/roles/data', [RolesController::class, 'getData'])->name('role.data');
                Route::get('/roles/permissions/{guard}', [RolesController::class, 'getPermissions'])->name('role.permissions');


                Route::prefix('settings')->group(function () {
                    Route::get('/', [SettingsController::class, 'index'])->name('settings.general');
                    Route::post('/set-template', [SettingsController::class, 'setTemplate'])->name('settings.setTemplate');
                    Route::post('/mtahd/create-account', [SettingsController::class, 'createMtahdPlatformAccount'])->name('settings.mtahd.create-account');
                    Route::post('/mtahd/test-connection', [SettingsController::class, 'testMtahdConnection'])->name('settings.mtahd.test-connection');
                    Route::post('/mail/update', [SettingsController::class, 'updateMailSettings'])->name('settings.mail.update');
                    Route::post('/mail/test-connection', [SettingsController::class, 'testMailConnection'])->name('settings.mail.test-connection');
                    Route::post('/saei/update', [SettingsController::class, 'updateSaeiSettings'])->name('settings.saei.update');
                    Route::post('/saei/test-connection', [SettingsController::class, 'testSaeiConnection'])->name('settings.saei.test-connection');
                    Route::post('/support/update', [SettingsController::class, 'updateSupportSettings'])->name('settings.support.update');
                    Route::post('/gotech/update', [SettingsController::class, 'updateGoTechSettings'])->name('settings.gotech.update');
                    Route::post('/gotech/test-connection', [SettingsController::class, 'testGoTechConnection'])->name('settings.gotech.test-connection');

                    // Clearance & Permit recipients (مستلمو ملفات الفسح والتصاريح)
                    Route::get('/clearance-recipients', [App\Http\Controllers\admin\ClearancePermitRecipientsController::class, 'index'])->name('settings.clearance-recipients.index');
                    Route::get('/clearance-recipients/data', [App\Http\Controllers\admin\ClearancePermitRecipientsController::class, 'getData'])->name('settings.clearance-recipients.data');
                    Route::get('/clearance-recipients/logs', [App\Http\Controllers\admin\ClearancePermitRecipientsController::class, 'logs'])->name('settings.clearance-recipients.logs');
                    Route::post('/clearance-recipients', [App\Http\Controllers\admin\ClearancePermitRecipientsController::class, 'store'])->name('settings.clearance-recipients.store');
                    Route::post('/clearance-recipients/{id}/update', [App\Http\Controllers\admin\ClearancePermitRecipientsController::class, 'update'])->name('settings.clearance-recipients.update');
                    Route::post('/clearance-recipients/{id}/toggle', [App\Http\Controllers\admin\ClearancePermitRecipientsController::class, 'toggle'])->name('settings.clearance-recipients.toggle');
                    Route::delete('/clearance-recipients/{id}', [App\Http\Controllers\admin\ClearancePermitRecipientsController::class, 'destroy'])->name('settings.clearance-recipients.destroy');

                    Route::get('statistics/', [SystemStatisticsController::class, 'index'])->name('settings.statistics');
                    Route::get('statistics/data', [SystemStatisticsController::class, 'getData'])->name('settings.statistics.data');
                    Route::post('statistics/export', [SystemStatisticsController::class, 'export'])->name('settings.statistics.export');

                    Route::get('backup/', [BackupController::class, 'index'])->name('settings.backup');
                    Route::get('backup/data', [BackupController::class, 'getData'])->name('settings.backup.data');
                    Route::post('backup/create', [BackupController::class, 'create'])->name('settings.backup.create');
                    Route::get('backup/progress/{jobId}', [BackupController::class, 'getProgress'])->name('settings.backup.progress');
                    Route::get('backup/download/{backupName}', [BackupController::class, 'download'])->name('settings.backup.download');
                    Route::get('backup/direct-download/{backupName}', [BackupController::class, 'directDownload'])->name('settings.backup.direct-download');
                    Route::post('backup/dispatch/{backupName}', [BackupController::class, 'dispatchBackup'])->name('settings.backup.dispatch');
                    Route::delete('backup/delete/{backupName}', [BackupController::class, 'delete'])->name('settings.backup.delete');
                    Route::post('backup/restore', [BackupController::class, 'restore'])->name('settings.backup.restore');
                    Route::post('backup/upload-restore', [BackupController::class, 'uploadAndRestore'])->name('settings.backup.upload-restore');
                    Route::get('backup/statistics', [BackupController::class, 'getStatistics'])->name('settings.backup.statistics');
                    Route::get('backup/config', [BackupController::class, 'getConfig'])->name('settings.backup.config');
                    Route::post('backup/config', [BackupController::class, 'saveConfig'])->name('settings.backup.config.save');
                    Route::post('backup/test-destination', [BackupController::class, 'testDestination'])->name('settings.backup.test-destination');


                    Route::get('/vehicles', [VehiclesController::class, 'index'])->name('settings.vehicles');
                    Route::post('/vehicles', [VehiclesController::class, 'store'])->name('settings.vehicles.store');
                    Route::post('/vehicles/type', [VehiclesController::class, 'store_type'])->name('settings.vehicles.store.type');
                    Route::post('/vehicles/size', [VehiclesController::class, 'store_size'])->name('settings.vehicles.store.size');
                    Route::get('/vehicles/data', [VehiclesController::class, 'getData'])->name('settings.vehicles.data');
                    Route::delete('/vehicles/delete/{id}', [VehiclesController::class, 'destroy'])->name('settings.vehicles.delete');
                    Route::delete('/vehicles/type/delete/{id}', [VehiclesController::class, 'destroy_type'])->name('settings.vehicles.delete.type');
                    Route::delete('/vehicles/size/delete/{id}', [VehiclesController::class, 'destroy_size'])->name('settings.vehicles.delete.size');
                    Route::get('/vehicles/types/{vehicle}', [VehiclesController::class, 'getTypes']);
                    Route::get('/vehicles/sizes/{type}', [VehiclesController::class, 'getSizes']);


                    Route::get('/points', [PointsController::class, 'index'])->name('settings.points');
                    Route::get('/points/data', [PointsController::class, 'getData'])->name('settings.points.data');
                    Route::post('/points/get', [PointsController::class, 'getPoints'])->name('settings.points.get');
                    Route::post('/points', [PointsController::class, 'store'])->name('settings.points.store');
                    Route::get('/points/edit/{id}', [PointsController::class, 'edit'])->name('settings.points.show');
                    Route::post('/points/status/{id}', [PointsController::class, 'change_state'])->name('settings.points.status');
                    Route::delete('/points/delete/{id}', [PointsController::class, 'destroy'])->name('settings.points.delete');

                    Route::get('/tags', [TagsController::class, 'index'])->name('settings.tags');
                    Route::get('/tags/data', [TagsController::class, 'getData'])->name('settings.tags.data');
                    Route::post('/tags', [TagsController::class, 'store'])->name('settings.tags.store');
                    Route::get('/tags/edit/{id}', [TagsController::class, 'edit'])->name('settings.tags.show');
                    Route::delete('/tags/delete/{id}', [TagsController::class, 'destroy'])->name('settings.tags.delete');


                    Route::get('/geofences', [GeofencesController::class, 'index'])->name('settings.geofences');
                    Route::get('/geofences/data', [GeofencesController::class, 'getData'])->name('settings.geofences.data');
                    Route::post('/geofences', [GeofencesController::class, 'store'])->name('settings.geofences.store');
                    Route::get('/geofences/edit/{id}', [GeofencesController::class, 'edit'])->name('settings.geofences.show');
                    Route::delete('/geofences/delete/{id}', [GeofencesController::class, 'destroy'])->name('settings.geofences.delete');


                    Route::get('/blockages', [BlockagesController::class, 'index'])->name('settings.blockages');
                    Route::get('/blockages/data', [BlockagesController::class, 'getData'])->name('settings.blockages.data');
                    Route::get('/blockages/get', [BlockagesController::class, 'getBlockages'])->name('settings.blockages.get');
                    Route::post('/blockages', [BlockagesController::class, 'store'])->name('settings.blockages.store');
                    Route::get('/blockages/edit/{id}', [BlockagesController::class, 'edit'])->name('settings.blockages.show');
                    Route::post('/blockages/status/{id}', [BlockagesController::class, 'change_state'])->name('settings.blockages.status');
                    Route::delete('/blockages/delete/{id}', [BlockagesController::class, 'destroy'])->name('settings.blockages.delete');




                    Route::get('/pricing', [PricingController::class, 'index'])->name('settings.pricing');
                    Route::get('/pricing/data', [PricingController::class, 'getData'])->name('settings.pricing.data');
                    Route::post('/pricing', [PricingController::class, 'store'])->name('settings.pricing.store');
                    Route::get('/pricing/edit/{id}', [PricingController::class, 'edit'])->name('settings.pricing.show');
                    Route::post('/pricing/status/{id}', [PricingController::class, 'change_state'])->name('settings.pricing.status');
                    Route::post('/pricing/edit', [PricingController::class, 'update'])->name('settings.pricing.edit');
                    Route::delete('/pricing/delete/{id}', [PricingController::class, 'destroy'])->name('settings.pricing.delete');



                    Route::get('/templates', [TemplateController::class, 'index'])->name('settings.templates');
                    Route::get('/templates/data', [TemplateController::class, 'getData'])->name('settings.templates.data');
                    Route::get('/templates/fields', [TemplateController::class, 'getFields'])->name('settings.templates.fields');
                    Route::get('/templates/pricing', [TemplateController::class, 'getPricing'])->name('settings.templates.pricing');
                    Route::post('/templates', [TemplateController::class, 'store'])->name('settings.templates.store');
                    Route::get('/templates/edit/{id}', [TemplateController::class, 'edit'])->name('settings.templates.edit');
                    Route::post('/templates/update/', [TemplateController::class, 'update'])->name('settings.templates.update');
                    Route::post('/templates/duplicate/{id}', [TemplateController::class, 'duplicate'])->name('settings.templates.duplicate');
                    Route::delete('/templates/delete/{id}', [TemplateController::class, 'destroy'])->name('settings.templates.delete');

                    Route::post('/template/pricing', [PricingTemplateController::class, 'store'])->name('settings.templates.pricing.store');
                    Route::get('/templates/pricing/data/{id}', [PricingTemplateController::class, 'getData'])->name('settings.templates.pricing.data');
                    Route::get('/templates/pricing/edit/{id}', [PricingTemplateController::class, 'edit'])->name('settings.templates.pricing.edit');
                    Route::post('/templates/pricing/status/{id}', [PricingTemplateController::class, 'change_state'])->name('settings.templates.pricing.status');
                    Route::get('/templates/pricing/methods', [PricingTemplateController::class, 'getPricingMethod'])->name('settings.templates.pricing.methods');
                    Route::delete('/templates/pricing/delete/{id}', [PricingTemplateController::class, 'destroy'])->name('settings.templates.pricing.delete');

                    Route::post('/template/clearance/pricing', [ClearancePricingTemplateController::class, 'store'])->name('settings.templates.clearance.pricing.store');
                    Route::get('/templates/clearance/pricing/data/{id}', [ClearancePricingTemplateController::class, 'getData'])->name('settings.templates.clearance.pricing.data');
                    Route::get('/templates/clearance/pricing/edit/{id}', [ClearancePricingTemplateController::class, 'edit'])->name('settings.templates.clearance.pricing.edit');
                    Route::delete('/templates/clearance/pricing/delete/{id}', [ClearancePricingTemplateController::class, 'destroy'])->name('settings.templates.clearance.pricing.delete');
                });

                // Platform Wallet Routes
                Route::get('platform-wallet', [PlatformWalletController::class, 'index'])->name('admin.platform-wallet.index');
                Route::get('platform-wallet/data', [PlatformWalletController::class, 'data'])->name('admin.platform-wallet.data');
                Route::get('platform-wallet/statistics', [PlatformWalletController::class, 'statistics'])->name('admin.platform-wallet.statistics');
                Route::get('platform-wallet/task/{id}/deductions', [PlatformWalletController::class, 'taskDeductions'])->name('admin.platform-wallet.task-deductions');
                Route::get('platform-wallet/export', [PlatformWalletController::class, 'export'])->name('admin.platform-wallet.export');
                Route::get('platform-wallet/export-excel', [PlatformWalletController::class, 'exportExcel'])->name('admin.platform-wallet.export-excel');


                Route::get('/products', [ProductController::class, 'index'])->name('products.products');
                Route::get('/products/data', [ProductController::class, 'getData'])->name('products.data');
                Route::get('/products/details/{id}/{name}', [ProductController::class, 'show'])->name('products.show');
                Route::post('/products', [ProductController::class, 'store'])->name('products.create');
                Route::get('/products/edit/{id}', [ProductController::class, 'edit'])->name('products.edit');
                Route::post('/products/status', [ProductController::class, 'chang_status'])->name('products.status');
                Route::delete('/products/delete/{id}', [ProductController::class, 'destroy'])->name('products.delete');

                // Products Vehicles Routes
                Route::get('/products/vehicles/get', [ProductController::class, 'getVehicles'])->name('products.vehicles.get');
                Route::get('/products/vehicles/data', [ProductController::class, 'getVehiclesData'])->name('products.vehicles.data');
                Route::post('/products/vehicles/store', [ProductController::class, 'storeVehicle'])->name('products.vehicles.store');
                Route::get('/products/vehicles/edit/{id}', [ProductController::class, 'editVehicle'])->name('products.vehicles.edit');
                Route::delete('/products/vehicles/delete/{id}', [ProductController::class, 'destroyVehicle'])->name('products.vehicles.delete');

                // Products Pricing Routes
                Route::get('/products/pricing/data', [ProductController::class, 'getPricingData'])->name('products.pricing.data');
                Route::post('/products/pricing/store', [ProductController::class, 'storePricing'])->name('products.pricing.store');
                Route::get('/products/pricing/edit/{id}', [ProductController::class, 'editPricing'])->name('products.pricing.edit');
                Route::delete('/products/pricing/delete/{id}', [ProductController::class, 'destroyPricing'])->name('products.pricing.delete');



                Route::get('/customers', [CustomersController::class, 'index'])->name('customers.customers');
                Route::get('/customers/account/{id}/{name}', [CustomersController::class, 'show'])->name('customers.show');
                Route::get('/customers/tasks/', [CustomersController::class, 'getCustomerTasks'])->name('customers.tasks');
                Route::get('/customers/get/customers', [CustomersController::class, 'getCustomers'])->name('customers.get');
                Route::post('/customers', [CustomersController::class, 'store'])->name('customers.create');
                Route::get('/customers/data', [CustomersController::class, 'getData'])->name('customers.data');
                Route::post('/customers/status', [CustomersController::class, 'chang_status'])->name('customers.status');
                Route::post('/customers/broker/status', [CustomersController::class, 'chang_broker_status'])->name('customers.broker.status');
                Route::post('/customers/investment/status', [CustomersController::class, 'chang_investment_status'])->name('customers.investment.status');
                Route::get('/customers/edit/{id}', [CustomersController::class, 'edit'])->name('customers.show');
                Route::delete('/customers/delete/{id}', [CustomersController::class, 'destroy'])->name('customers.delete');
                Route::post('/customers/wallet/create', [CustomersController::class, 'createWallet'])->name('customers.wallet.create');

                Route::get('/wallets', [WalletsController::class, 'index'])->name('wallets.wallets');
                Route::get('/wallets/data', [WalletsController::class, 'getData'])->name('wallets.data');
                Route::get('/wallets/statistics', [WalletsController::class, 'getStatistics'])->name('wallets.statistics');
                Route::post('/wallets/update', [WalletsController::class, 'update'])->name('wallets.update');
                Route::get('/wallets/{wallet}/fetch-unsettled-tasks', [WalletsController::class, 'fetchUnsettledTasks'])->name('wallets.fetch-unsettled-tasks');
                Route::get('/wallets/{wallet}/fetch-payable-invoices', [WalletsController::class, 'fetchPayableInvoices'])->name('wallets.fetch-payable-invoices');
                Route::post('/wallets/status/{id}', [WalletsController::class, 'chang_status'])->name('wallets.status');
                Route::post('/wallets/preview/{id}', [WalletsController::class, 'change_preview'])->name('wallets.preview');
                Route::get('/wallets/transaction/show/{id}/{name?}', [WalletsController::class, 'show'])->name('wallets.transaction');
                Route::get('/wallets/driver/show/{id}', [WalletsController::class, 'driverShow'])->name('wallets.driver.show');
                Route::post('/wallets/driver/payment', [WalletsController::class, 'processDriverPayment'])->name('wallets.driver.payment');
                Route::post('/wallets/{wallet}/log-payment-request', [WalletsController::class, 'logPaymentRequest'])->name('wallets.log-payment-request');
                Route::get('/wallets/{wallet}/payment-request-logs', [WalletsController::class, 'getPaymentRequestLogs'])->name('wallets.payment-request-logs');
                Route::get('/wallets/driver-tasks/{driverId}', [WalletsController::class, 'getDriverTasks'])->name('wallets.driver-tasks');
                Route::get('/wallets/transactions/{id}', [WalletsController::class, 'getDataTransactions'])->name('wallets.transactions');
                Route::get('/wallets/transaction/data', [WalletsController::class, 'getDataTransactions'])->name('wallets.transaction.data');
                Route::get('/wallets/transaction/print-debits/{id}', [WalletsController::class, 'printDebits'])->name('wallets.transaction.print-debits');
                Route::get('/wallets/{id}/hyperpay-payouts', [WalletsController::class, 'hyperpayPayouts'])->name('wallets.hyperpay_payouts');
                Route::get('/wallets/data/payouts', [WalletsController::class, 'getDataPayouts'])->name('wallets.data.payouts');
                Route::post('/hyperpay-payouts/{id}/check-status', [WalletsController::class, 'checkPayoutStatus'])->name('wallets.hyperpay_payouts.check_status');
                Route::post('/wallets/transaction/store', [WalletsController::class, 'storeTransaction'])->name('wallets.transaction.store');
                Route::get('/wallets/transaction/edit/{id}', [WalletsController::class, 'editTransaction'])->name('wallets.transaction.edit');
                Route::delete('/wallets/transaction/delete/{id}', [WalletsController::class, 'destroy'])->name('wallets.transaction.delete');

                // Withdrawal Requests Routes
                Route::get('/wallets/withdrawals', [App\Http\Controllers\admin\WithdrawalRequestsController::class, 'index'])->name('wallets.withdrawals.index');
                Route::get('/wallets/withdrawals/data', [App\Http\Controllers\admin\WithdrawalRequestsController::class, 'getData'])->name('wallets.withdrawals.data');
                Route::post('/wallets/withdrawals/{id}/process', [App\Http\Controllers\admin\WithdrawalRequestsController::class, 'process'])->name('wallets.withdrawals.process');

                // Payout Requests Routes
                Route::get('/wallets/payout-requests', [App\Http\Controllers\admin\PayoutRequestsController::class, 'index'])->name('wallets.payout-requests.index');
                Route::get('/wallets/payout-requests/data', [App\Http\Controllers\admin\PayoutRequestsController::class, 'getData'])->name('wallets.payout-requests.data');
                Route::get('/wallets/payout-requests/export-excel', [App\Http\Controllers\admin\PayoutRequestsController::class, 'exportExcel'])->name('wallets.payout-requests.export-excel');
                Route::get('/wallets/payout-requests/{id}', [App\Http\Controllers\admin\PayoutRequestsController::class, 'show'])->name('wallets.payout-requests.show');
                Route::post('/wallets/payout-requests/{id}/approve', [App\Http\Controllers\admin\PayoutRequestsController::class, 'approve'])->name('wallets.payout-requests.approve');
                Route::post('/wallets/payout-requests/{id}/reject', [App\Http\Controllers\admin\PayoutRequestsController::class, 'reject'])->name('wallets.payout-requests.reject');
                Route::post('/wallets/payout-requests/{id}/check-status', [App\Http\Controllers\admin\PayoutRequestsController::class, 'checkStatus'])->name('wallets.payout-requests.check-status');

                Route::get('/wallets/payment/request/{id}', [WalletsController::class, 'paymentRequest'])->name('wallets.payment_request');

                // Customer Invoices Routes (فواتير ديون العملاء المحاسبية)
                Route::prefix('customer-invoices')->name('admin.customer-invoices.')->group(function () {
                    Route::get('/', [App\Http\Controllers\admin\CustomerInvoicesController::class, 'index'])->name('index');
                    Route::get('/all-data', [App\Http\Controllers\admin\CustomerInvoicesController::class, 'allData'])->name('all-data');
                    Route::get('/statistics', [App\Http\Controllers\admin\CustomerInvoicesController::class, 'getStatistics'])->name('statistics');
                    Route::get('/export-excel', [App\Http\Controllers\admin\CustomerInvoicesController::class, 'exportExcel'])->name('export-excel');
                    Route::get('/wallet/{walletId}/data', [App\Http\Controllers\admin\CustomerInvoicesController::class, 'listByWallet'])->name('data');
                    Route::get('/wallet/{walletId}/uninvoiced-transactions', [App\Http\Controllers\admin\CustomerInvoicesController::class, 'getUninvoicedTransactions'])->name('uninvoiced-transactions');
                    Route::post('/store', [App\Http\Controllers\admin\CustomerInvoicesController::class, 'store'])->name('store');
                    Route::get('/{id}', [App\Http\Controllers\admin\CustomerInvoicesController::class, 'show'])->name('show');
                    Route::post('/{id}/update', [App\Http\Controllers\admin\CustomerInvoicesController::class, 'update'])->name('update');
                    Route::post('/{id}/pay', [App\Http\Controllers\admin\CustomerInvoicesController::class, 'pay'])->name('pay');
                    Route::post('/{id}/approve', [App\Http\Controllers\admin\CustomerInvoicesController::class, 'approve'])->name('approve');
                    Route::post('/{id}/cancel', [App\Http\Controllers\admin\CustomerInvoicesController::class, 'cancel'])->name('cancel');
                    Route::get('/{id}/print', [App\Http\Controllers\admin\CustomerInvoicesController::class, 'print'])->name('print');
                });


                Route::get('/drivers', [DriversController::class, 'index'])->name('drivers.drivers');
                Route::get('/drivers/account/{id}/{name?}', [DriversController::class, 'show'])->name('drivers.show');
                Route::get('/drivers/tasks/', [DriversController::class, 'getCustomerTasks'])->name('drivers.tasks');
                Route::post('/drivers', [DriversController::class, 'store'])->name('drivers.create');
                Route::get('/drivers/data', [DriversController::class, 'getData'])->name('drivers.data');
                Route::get('/drivers/git', [DriversController::class, 'getDrivers'])->name('drivers.git');
                Route::post('/drivers/status', [DriversController::class, 'chang_status'])->name('drivers.status');
                Route::get('/drivers/edit/{id}', [DriversController::class, 'edit'])->name('drivers.edit');
                Route::delete('/drivers/delete/{id}', [DriversController::class, 'destroy'])->name('drivers.delete');
                Route::post('/drivers/wallet/create', [DriversController::class, 'createWallet'])->name('drivers.wallet.create');
                Route::get('/drivers/{id}/document-download', [DriversController::class, 'downloadDocument'])->name('drivers.document.download');
                Route::get('/drivers/excel-export/list', [DriversController::class, 'driversForExcelExport'])->name('drivers.excel_export.list');
                Route::post('/drivers/excel-export/download', [DriversController::class, 'exportDriversExcel'])->name('drivers.excel_export.download');
                Route::post('/ocr/extract', [\App\Http\Controllers\Api\DriverOcrController::class, 'extract'])->name('admin.ocr.extract');


                // Basic Teams CRUD Routes
                Route::get('/teams', [TeamsController::class, 'index'])->name('teams.teams');
                Route::post('/teams', [TeamsController::class, 'store'])->name('teams.store');
                Route::get('/teams/data', [TeamsController::class, 'getData'])->name('teams.data');
                Route::get('/teams/edit/{id}', [TeamsController::class, 'edit'])->name('teams.edit');
                Route::delete('/teams/delete/{id}', [TeamsController::class, 'destroy'])->name('teams.delete');

                // Legacy route for backward compatibility
                Route::get('/teams/details/{id}', [TeamsController::class, 'show'])->name('teams.show');

                // New Team Dashboard Routes
                Route::prefix('teams/{team}')->name('teams.dashboard.')->group(function () {
                    Route::get('/dashboard', [TeamsController::class, 'dashboard'])->name('index');
                    Route::get('/drivers', [TeamsController::class, 'driversPage'])->name('drivers');
                    Route::get('/tasks', [TeamsController::class, 'tasksPage'])->name('tasks');
                    Route::get('/wallet', [TeamsController::class, 'walletPage'])->name('wallet');
                    Route::get('/task-distribution', [TeamsController::class, 'taskDistributionPage'])->name('task-distribution');
                    Route::get('/analytics', [TeamsController::class, 'analyticsPage'])->name('analytics');
                });

                // Team Data API Routes (for DataTables and AJAX)
                Route::get('/teams/drivers/', [TeamsController::class, 'getTeamDrivers'])->name('teams.drivers');
                Route::get('/teams/tasks/', [TeamsController::class, 'getTeamTasks'])->name('teams.tasks');
                Route::get('/teams/transactions/', [TeamsController::class, 'getTeamTransactions'])->name('teams.transactions');
                Route::get('/teams/{team}/filtered-tasks', [TeamsController::class, 'getFilteredTasks'])->name('teams.filtered-tasks');
                Route::get('/teams/{team}/analytics-data', [TeamsController::class, 'getAnalyticsData'])->name('teams.analytics-data');


                Route::get('/teams/wallet/transactions/data', [TeamWalletController::class, 'getDataTransactions'])->name('teams.wallet.transactions.data');
                Route::post('/teams/{team}/pay-transactions', [TeamsController::class, 'processTeamPayment'])->name('teams.pay.transactions');
                Route::get('/teams/tasks/show/{id}', [App\Http\Controllers\driver\TasksController::class, 'show'])->name('teams.task.show');

                // Team Wallet Transaction Routes
                Route::post('/teams/wallet/transaction/store', [TeamWalletController::class, 'storeTransaction'])->name('teams.wallet.transaction.store');
                Route::get('/teams/wallet/transaction/edit/{id}', [TeamWalletController::class, 'editTransaction'])->name('teams.wallet.transaction.edit');


                Route::delete('/teams/wallet/transaction/delete/{id}', [TeamWalletController::class, 'destroy'])->name('teams.wallet.transaction.delete');
                Route::get('/teams/wallets/{id}/{name}', [TeamWalletController::class, 'index'])->name('teams.wallet');

                // Team Payment Request Routes
                Route::get('/teams/wallet/check-team-leader', [TeamWalletController::class, 'checkTeamLeader'])->name('teams.wallet.check-team-leader');
                Route::post('/teams/wallet/log-payment-request', [TeamWalletController::class, 'logTeamPaymentRequest'])->name('teams.wallet.log-payment-request');
                Route::get('/teams/wallet/payment-request-logs', [TeamWalletController::class, 'getTeamPaymentRequestLogs'])->name('teams.wallet.payment-request-logs');
                Route::get('/teams/wallet/team-tasks/{teamId}', [TeamWalletController::class, 'getTeamTasks'])->name('teams.wallet.team-tasks');
                Route::post('/teams/wallet/generate-payment-pdf', [TeamWalletController::class, 'generateTeamPaymentPDF'])->name('teams.wallet.generate-payment-pdf');

                // Team Payout Requests Routes (HyperPay)
                Route::get('/teams/payout-requests', [App\Http\Controllers\admin\TeamPayoutRequestsController::class, 'index'])->name('teams.payout-requests.index');
                Route::get('/teams/payout-requests/data', [App\Http\Controllers\admin\TeamPayoutRequestsController::class, 'getData'])->name('teams.payout-requests.data');
                Route::get('/teams/payout-requests/export-excel', [App\Http\Controllers\admin\TeamPayoutRequestsController::class, 'exportExcel'])->name('teams.payout-requests.export-excel');
                Route::get('/teams/payout-requests/{id}', [App\Http\Controllers\admin\TeamPayoutRequestsController::class, 'show'])->name('teams.payout-requests.show');
                Route::post('/teams/payout-requests/{id}/approve', [App\Http\Controllers\admin\TeamPayoutRequestsController::class, 'approve'])->name('teams.payout-requests.approve');
                Route::post('/teams/payout-requests/{id}/reject', [App\Http\Controllers\admin\TeamPayoutRequestsController::class, 'reject'])->name('teams.payout-requests.reject');
                Route::post('/teams/payout-requests/{id}/check-status', [App\Http\Controllers\admin\TeamPayoutRequestsController::class, 'checkStatus'])->name('teams.payout-requests.check-status');

                // Investor Payout Requests Routes (HyperPay)
                Route::get('/investors/payout-requests', [App\Http\Controllers\admin\InvestorPayoutRequestsController::class, 'index'])->name('investors.payout-requests.index');
                Route::get('/investors/payout-requests/data', [App\Http\Controllers\admin\InvestorPayoutRequestsController::class, 'getData'])->name('investors.payout-requests.data');
                Route::get('/investors/payout-requests/export-excel', [App\Http\Controllers\admin\InvestorPayoutRequestsController::class, 'exportExcel'])->name('investors.payout-requests.export-excel');
                Route::get('/investors/payout-requests/{id}', [App\Http\Controllers\admin\InvestorPayoutRequestsController::class, 'show'])->name('investors.payout-requests.show');
                Route::post('/investors/payout-requests/{id}/approve', [App\Http\Controllers\admin\InvestorPayoutRequestsController::class, 'approve'])->name('investors.payout-requests.approve');
                Route::post('/investors/payout-requests/{id}/reject', [App\Http\Controllers\admin\InvestorPayoutRequestsController::class, 'reject'])->name('investors.payout-requests.reject');
                Route::post('/investors/payout-requests/{id}/check-status', [App\Http\Controllers\admin\InvestorPayoutRequestsController::class, 'checkStatus'])->name('investors.payout-requests.check-status');

                // User Payout Requests Routes (HyperPay)
                Route::get('/users/payout-requests', [App\Http\Controllers\admin\UserPayoutRequestsController::class, 'index'])->name('users.payout-requests.index');
                Route::get('/users/payout-requests/data', [App\Http\Controllers\admin\UserPayoutRequestsController::class, 'getData'])->name('users.payout-requests.data');
                Route::get('/users/payout-requests/export-excel', [App\Http\Controllers\admin\UserPayoutRequestsController::class, 'exportExcel'])->name('users.payout-requests.export-excel');
                Route::get('/users/payout-requests/{id}', [App\Http\Controllers\admin\UserPayoutRequestsController::class, 'show'])->name('users.payout-requests.show');
                Route::post('/users/payout-requests/{id}/approve', [App\Http\Controllers\admin\UserPayoutRequestsController::class, 'approve'])->name('users.payout-requests.approve');
                Route::post('/users/payout-requests/{id}/reject', [App\Http\Controllers\admin\UserPayoutRequestsController::class, 'reject'])->name('users.payout-requests.reject');
                Route::post('/users/payout-requests/{id}/check-status', [App\Http\Controllers\admin\UserPayoutRequestsController::class, 'checkStatus'])->name('users.payout-requests.check-status');



                // Customs Clearances Routes
                Route::get('customs-clearances', [CustomsClearanceController::class, 'index'])->name('admin.customs-clearances.index');
                Route::get('customs-clearances/data', [CustomsClearanceController::class, 'data'])->name('admin.customs-clearances.data');
                Route::get('customs-clearances/statistics', [CustomsClearanceController::class, 'statistics'])->name('admin.customs-clearances.statistics');
                Route::get('customs-clearances/{id}', [CustomsClearanceController::class, 'show'])->name('admin.customs-clearances.show');
                Route::get('customs-clearances/{id}/edit', [CustomsClearanceController::class, 'edit'])->name('admin.customs-clearances.edit');
                Route::post('customs-clearances', [CustomsClearanceController::class, 'store'])->name('admin.customs-clearances.store');
                Route::put('customs-clearances/{id}', [CustomsClearanceController::class, 'update'])->name('admin.customs-clearances.update');
                Route::delete('customs-clearances/delete/{id}', [CustomsClearanceController::class, 'destroy'])->name('admin.customs-clearances.destroy');
                Route::delete('customs-clearances/delete-all/{id}', [CustomsClearanceController::class, 'destroyAll'])->name('admin.customs-clearances.destroy.all');
                Route::get('/customs-clearances/assign/{id}', [CustomsClearanceController::class, 'getToAssign'])->name('customs-clearances.get.assign');
                Route::post('customs-clearances/assign', [CustomsClearanceController::class, 'assign'])->name('customs-clearances.assign');
                Route::post('customs-clearances/{id}/create-ad', [CustomsClearanceController::class, 'createAd'])->name('admin.customs-clearances.create-ad');
                Route::post('customs-clearances/status', [CustomsClearanceController::class, 'chang_status'])->name('customs-clearances.status');
                Route::post('customs-clearances/{id}/close', [CustomsClearanceController::class, 'close'])->name('admin.customs-clearances.close');


                Route::get('customs-clearances/payment/{id}', [CustomsClearanceController::class, 'paymentInfo'])->name('customs-clearances.payment.info');


                Route::get('customs-clearances/payment/confirm/{id}', [CustomsClearanceController::class, 'confirmPayment'])->name('customs-clearances.payment.confirm');
                Route::get('customs-clearances/payment/cancel/{id}', [CustomsClearanceController::class, 'cancelPayment'])->name('customs-clearances.payment.cancel');


                Route::get('/customs-clearances/offers/show/{id}', [CustomsClearanceController::class, 'showOffers'])->name('customs-clearances.offers');
                Route::get('/customs-clearances/offers/show/', [CustomsClearanceController::class, 'getOffers'])->name('customs-clearances.offers.data');
                Route::get('/customs-clearances/offers/accept/{id}', [CustomsClearanceController::class, 'acceptOffer'])->name('customs-clearances.offers.accept');
                Route::get('/customs-clearances/offers/retract/{id}', [CustomsClearanceController::class, 'retractOffer'])->name('customs-clearances.offers.retract');


                Route::get('tasks', [TasksController::class, 'index'])->name('tasks.tasks');
                Route::get('/tasks/data', [TasksController::class, 'getData'])->name('tasks.data');
                Route::get('/tasks/show/{id}', [TasksController::class, 'show'])->name('task.show');

                // Task Claim Management Routes
                Route::get('task-claims', [TaskClaimsController::class, 'index'])->name('admin.task-claims.index');
                Route::get('task-claims/data', [TaskClaimsController::class, 'getData'])->name('admin.task-claims.data');
                Route::post('task-claims/{id}/approve', [TaskClaimsController::class, 'approve'])->name('admin.task-claims.approve');
                Route::post('task-claims/{id}/reject', [TaskClaimsController::class, 'reject'])->name('admin.task-claims.reject');
                Route::post('tasks', [TasksController::class, 'store'])->name('tasks.create');
                Route::get('/tasks/create-from-invoice', [App\Http\Controllers\admin\TasksController::class, 'createFromInvoice'])->name('tasks.create_from_invoice');
                Route::post('/tasks/validate-step1', [TasksController::class, 'validateStep1'])->name('tasks.validateStep1');
                Route::post('/tasks/validate-step2', [TasksController::class, 'validateStep2'])->name('tasks.validateStep2');
                Route::post('/tasks/status', [TasksController::class, 'chang_status'])->name('tasks.status');
                Route::post('/tasks/add-note', [TasksController::class, 'taskAddNote'])->name('tasks.note');
                Route::get('/tasks/assign/{id}', [TasksController::class, 'getToAssign'])->name('tasks.get.assign');
                Route::post('/tasks/assign/', [TasksController::class, 'assign'])->name('tasks.assign');
                Route::post('/tasks/drop', [TasksController::class, 'dropTask'])->name('tasks.drop');
                Route::post('/tasks/approve-cancellation', [TasksController::class, 'approveCancellation'])->name('tasks.approve_cancellation');
                Route::post('/tasks/reject-cancellation', [TasksController::class, 'rejectCancellation'])->name('tasks.reject_cancellation');
                Route::get('/tasks/verify-signature/{id}', [TasksController::class, 'verifySignatureStatus'])->name('tasks.verify_signature');
                Route::get('tasks/edit/{id}', [TasksController::class, 'edit'])->name('tasks.edit');
                Route::post('tasks/edit', [TasksController::class, 'update'])->name('tasks.update');
                Route::get('tasks/force-edit/{id}', [TasksController::class, 'forceEdit'])->name('tasks.force_edit');
                Route::post('tasks/force-update', [TasksController::class, 'forceUpdate'])->name('tasks.force_update');
                Route::post('tasks/verify-force-edit-password', [TasksController::class, 'verifyForceEditPassword'])->name('tasks.verify_force_edit_password');
                Route::post('/tasks/close', [TasksController::class, 'closeTask'])->name('tasks.close');
                Route::post('/tasks/refund', [TasksController::class, 'refundTask'])->name('tasks.refund');
                Route::delete('/tasks/delete', [TasksController::class, 'destroy'])->name('tasks.delete');
                Route::delete('/tasks/connect/{id}', [TasksController::class, 'connectTeam'])->name('tasks.connect');
                Route::get('tasks/list', [TasksController::class, 'indexList'])->name('tasks.list');
                Route::get('tasks/investment-conflicts/data', [TasksController::class, 'getInvestmentConflicts'])->name('tasks.investment_conflicts.data');
                Route::post('tasks/investment-conflicts/fix', [TasksController::class, 'fixInvestmentConflicts'])->name('tasks.investment_conflicts.fix');
                Route::get('tasks/list/data', [TasksController::class, 'getListData'])->name('tasks.list.data');
                Route::get('tasks/order-share-data/{orderId}', [TasksController::class, 'getOrderShareData'])->name('tasks.order_share_data');
                Route::post('tasks/bulk-share-data', [TasksController::class, 'getBulkShareData'])->name('tasks.bulk_share_data');
                Route::get('tasks/{id}/eligible-drivers-whatsapp', [TasksController::class, 'getEligibleDriversForWhatsApp'])->name('tasks.eligible_drivers_whatsapp');

                // Driver clearance / permit documents (ملف الفسح والتصريح للسائق)
                Route::get('tasks/{id}/driver-document/recipients', [App\Http\Controllers\admin\TaskDriverDocumentController::class, 'recipients'])->name('tasks.driver_document.recipients');
                Route::get('tasks/{id}/driver-document/preview', [App\Http\Controllers\admin\TaskDriverDocumentController::class, 'preview'])->name('tasks.driver_document.preview');
                Route::post('tasks/{id}/driver-document/send', [App\Http\Controllers\admin\TaskDriverDocumentController::class, 'send'])->name('tasks.driver_document.send');
                Route::get('tasks/open-driver-export/list', [App\Http\Controllers\admin\TaskDriverDocumentController::class, 'openTasksForExport'])->name('tasks.open_driver_export.list');
                Route::post('tasks/open-driver-export/excel', [App\Http\Controllers\admin\TaskDriverDocumentController::class, 'exportDriversExcel'])->name('tasks.open_driver_export.excel');
                Route::post('tasks/{id}/broadcast-whatsapp', [TasksController::class, 'broadcastTaskToDriversWhatsApp'])->name('tasks.broadcast_whatsapp');
                Route::post('tasks/{id}/gotech-submit', [TasksController::class, 'submitTaskToGoTech'])->name('tasks.gotech.submit');
                Route::get('tasks/{id}/gotech-status', [TasksController::class, 'checkGoTechTaskStatus'])->name('tasks.gotech.status');
                Route::post('tasks/{id}/gotech-cancel', [TasksController::class, 'cancelGoTechTask'])->name('tasks.gotech.cancel');
                Route::get('tasks/gotech/eligible-tasks', [TasksController::class, 'getEligibleGoTechTasks'])->name('tasks.gotech.eligible');
                Route::post('tasks/gotech/batch-submit', [TasksController::class, 'batchSubmitToGoTech'])->name('tasks.gotech.batch_submit');
                Route::get('tasks/list/show/{id}', [TasksController::class, 'showDetails'])->name('tasks.list.show');

                Route::get('tasks/pricing/edit/{id}', [TasksController::class, 'editPricing'])->name('tasks.pricing.edit');
                Route::post('tasks/pricing/edit/', [TasksController::class, 'updatePricing'])->name('tasks.pricing.update');

                Route::get('tasks/broker/edit/{id}', [TasksController::class, 'editBroker'])->name('admin.tasks.broker.edit');
                Route::post('tasks/broker/update', [TasksController::class, 'updateBroker'])->name('admin.tasks.broker.update');
                Route::get('tasks/brokers-breakdown/{id}', [TasksController::class, 'getBrokersBreakdown'])->name('admin.tasks.brokers_breakdown');


                Route::get('tasks/payment/{id}', [TasksController::class, 'paymentInfo'])->name('tasks.payment.info');
                Route::get('tasks/payment-request/{id}', [TasksController::class, 'paymentRequestInfo'])->name('tasks.payment.request.info');


                Route::get('tasks/payment/confirm/{id}', [TasksController::class, 'confirmPayment'])->name('tasks.payment.confirm');
                Route::get('tasks/payment/cancel/{id}', [TasksController::class, 'cancelPayment'])->name('tasks.payment.cancel');
                Route::get('tasks/payment/cancel-paid/{id}', [TasksController::class, 'cancelPaidPayment'])->name('tasks.payment.cancel_paid');


                Route::get('tasks/tracking/{id}', [TasksController::class, 'taskTracking'])->name('tasks.tracking');


                Route::get('/task/{id}/report', [TasksController::class, 'downloadTaskReport'])->name('tasks.report');
                Route::get('/tasks/{id}/report', [TasksController::class, 'downloadTaskReport']);
                Route::get('/task/{id}/policy-custom', [TasksController::class, 'printCustomPolicy'])->name('tasks.policy_custom');
                Route::post('/tasks/duplicate', [TasksController::class, 'duplicateTask'])->name('tasks.duplicate');

                Route::get('/tasks/fix-connection/{id}', [TasksController::class, 'fixTeamConnection'])->name('tasks.fix-connection');

                // B2B Company Module Routes
                Route::get('/company/warehouses/{company}', [App\Http\Controllers\admin\CompanyManagementController::class, 'getWarehouses'])->name('company.warehouses');
                Route::get('/company/end-clients/{company}', [App\Http\Controllers\admin\CompanyManagementController::class, 'getEndClients'])->name('company.end-clients');



                Route::get('ads', [TasksAdsController::class, 'index'])->name('ads.ads');
                Route::get('/ads/data', [TasksAdsController::class, 'getData'])->name('ads.data');
                Route::get('/ads/show/{id}', [TasksAdsController::class, 'show'])->name('ads.show');
                Route::get('/ads/edit/{id}', [TasksAdsController::class, 'edit'])->name('ads.edit');
                Route::get('/ads/task/edit/{id}', [TasksAdsController::class, 'editByTask'])->name('ads.task.edit');
                Route::post('/ads/edit', [TasksAdsController::class, 'update'])->name('ads.update');

                Route::get('/ads/offers/show/', [TasksAdsController::class, 'getOffers'])->name('ads.offers.data');
                Route::get('/ads/offers/accept/{id}', [TasksAdsController::class, 'acceptOffer'])->name('ads.offers.accept');
                Route::get('/ads/offers/retract/{id}', [TasksAdsController::class, 'retractOffer'])->name('ads.offers.retract');

                // تضمين routes التخليص  الجديدة
                // require __DIR__ . '/customs_clearance.php';

                // Platform Reports Routes
                Route::group(['middleware' => ['permission:view_reports']], function () {
                    Route::get('reports', [PlatformReportsController::class, 'index'])->name('admin.reports.index');

                    Route::get('reports/customer-tasks', [PlatformReportsController::class, 'customerReport'])->name('admin.reports.customer-tasks');
                    // Keep the original controller routes for POST requests
                    Route::post('admin/reports/customer-tasks/generate', [PlatformReportsController::class, 'generateCustomerTasksReport'])->name('admin.reports.customer-tasks.generate');
                    Route::post('admin/reports/customer-tasks/preview', [PlatformReportsController::class, 'getReportPreview'])->name('admin.reports.customer-tasks.preview');

                    // Driver Tasks Report Routes
                    Route::get('reports/driver-tasks', [PlatformReportsController::class, 'driverReport'])->name('admin.reports.driver-tasks');
                    Route::post('admin/reports/driver-tasks/generate', [PlatformReportsController::class, 'generateDriverTasksReport'])->name('admin.reports.driver-tasks.generate');
                    Route::post('admin/reports/driver-tasks/preview', [PlatformReportsController::class, 'getDriverTasksPreview'])->name('admin.reports.driver-tasks.preview');

                    // Team Tasks Report Routes
                    Route::get('reports/team-tasks', function () {
                        $customers = App\Models\Customer::select('id', 'name', 'company_name')->get();
                        $drivers = App\Models\Driver::with('team:id,name')->select('id', 'name', 'phone', 'team_id')->get();
                        $teams = App\Models\Teams::select('id', 'name')->get();

                        $taskStatuses = [
                            'pending' => __('Pending'),
                            'confirmed' => __('Confirmed'),
                            'in_progress' => __('In Progress'),
                            'completed' => __('Completed'),
                            'canceled' => __('Canceled'),
                            'refund' => __('Refund')
                        ];

                        $paymentStatuses = [
                            'pending' => __('Pending'),
                            'completed' => __('Completed'),
                            'waiting' => __('Waiting')
                        ];

                        $paymentMethods = [
                            'cash' => 'cash',
                            'bank_transfer' => 'bank transfer',
                            'credit_card' => 'credit card',
                            'wallet' => 'wallet'
                        ];

                        return view('admin.reports.team-tasks', compact(
                            'customers',
                            'drivers',
                            'teams',
                            'taskStatuses',
                            'paymentStatuses',
                            'paymentMethods'
                        ));
                    })->name('admin.reports.team-tasks');

                    Route::post('admin/reports/team-tasks/generate', [App\Http\Controllers\admin\PlatformReportsController::class, 'generateTeamTasksReport'])->name('admin.reports.team-tasks.generate');
                    Route::post('admin/reports/team-tasks/preview', [App\Http\Controllers\admin\PlatformReportsController::class, 'getTeamTasksPreview'])->name('admin.reports.team-tasks.preview');

                    // Wallet Reports Routes
                    Route::get('reports/wallet', [App\Http\Controllers\admin\WalletReportsController::class, 'index'])->name('admin.reports.wallet.index');
                    Route::post('reports/wallet/preview', [App\Http\Controllers\admin\WalletReportsController::class, 'getWalletPreview'])->name('admin.reports.wallet.preview');
                    Route::post('reports/wallet/generate', [App\Http\Controllers\admin\WalletReportsController::class, 'generateReport'])->name('admin.reports.wallet.generate');
                    Route::post('reports/wallet/get-owners', [App\Http\Controllers\admin\WalletReportsController::class, 'getOwnersByType'])->name('admin.reports.wallet.get-owners');

                    // Statistical Report Routes
                    Route::get('reports/statistical', [App\Http\Controllers\admin\StatisticalReportController::class, 'index'])->name('admin.reports.statistical');
                    Route::post('reports/statistical/generate', [App\Http\Controllers\admin\StatisticalReportController::class, 'generateReport'])->name('admin.reports.statistical.generate');
                    Route::post('reports/statistical/preview', [App\Http\Controllers\admin\StatisticalReportController::class, 'previewReport'])->name('admin.reports.statistical.preview');

                    // Broker Reports Routes
                    Route::get('reports/brokers', [App\Http\Controllers\admin\BrokerReportsController::class, 'index'])->name('admin.reports.brokers');
                    Route::post('reports/brokers/preview', [App\Http\Controllers\admin\BrokerReportsController::class, 'preview'])->name('admin.reports.brokers.preview');
                    Route::post('reports/brokers/generate', [App\Http\Controllers\admin\BrokerReportsController::class, 'generate'])->name('admin.reports.brokers.generate');

                    // Payout Reports Routes
                    Route::get('reports/payouts', [App\Http\Controllers\admin\PayoutReportsController::class, 'index'])->name('admin.reports.payouts');
                    Route::post('reports/payouts/preview', [App\Http\Controllers\admin\PayoutReportsController::class, 'preview'])->name('admin.reports.payouts.preview');
                    Route::post('reports/payouts/generate', [App\Http\Controllers\admin\PayoutReportsController::class, 'generate'])->name('admin.reports.payouts.generate');

                    // Comprehensive Tasks Report
                    Route::get('reports/comprehensive-tasks', [App\Http\Controllers\admin\ComprehensiveTasksReportController::class, 'index'])->name('admin.reports.comprehensive-tasks');
                    Route::post('reports/comprehensive-tasks/preview', [App\Http\Controllers\admin\ComprehensiveTasksReportController::class, 'preview'])->name('admin.reports.comprehensive-tasks.preview');
                    Route::post('reports/comprehensive-tasks/export', [App\Http\Controllers\admin\ComprehensiveTasksReportController::class, 'export'])->name('admin.reports.comprehensive-tasks.export');
                });

                // Sales Routes
                Route::group(['prefix' => 'sales'], function () {
                    Route::get('/', [App\Http\Controllers\admin\SalesController::class, 'index'])->name('sales.index');
                    Route::get('/data', [App\Http\Controllers\admin\SalesController::class, 'getData'])->name('sales.data');
                    Route::get('/products', [App\Http\Controllers\admin\SalesController::class, 'getProducts'])->name('sales.products');
                    Route::post('/matching-vehicles', [App\Http\Controllers\admin\SalesController::class, 'getMatchingVehicles'])->name('sales.matching_vehicles');
                    Route::post('/calculate-price', [App\Http\Controllers\admin\SalesController::class, 'calculatePrice'])->name('sales.calculate_price');
                    Route::get('/create', [App\Http\Controllers\admin\SalesController::class, 'create'])->name('sales.create');
                    Route::post('/store', [App\Http\Controllers\admin\SalesController::class, 'store'])->name('sales.store');
                    Route::get('/{id}', [App\Http\Controllers\admin\SalesController::class, 'show'])->name('sales.show');
                    Route::post('/{id}/status', [App\Http\Controllers\admin\SalesController::class, 'updateStatus'])->name('sales.status');
                    Route::get('/{id}/create-task', [App\Http\Controllers\admin\SalesController::class, 'createTask'])->name('sales.create_task');
                });
            });
        });


    });
});


// ══════════════════════════════════════════════════════════════
// لوحة تحكم المستثمر
// ══════════════════════════════════════════════════════════════
Route::middleware(['auth:web', 'investor'])
    ->prefix('investor')
    ->name('investor.')
    ->group(function () {

        // الصفحة الرئيسية
        Route::get('dashboard', [App\Http\Controllers\investor\InvestorDashboardController::class, 'index'])
            ->name('dashboard');

        // محفظة الاستثمار
        Route::get('investment-wallet', [App\Http\Controllers\investor\InvestorWalletController::class, 'investmentWallet'])
            ->name('investment-wallet');
        Route::get('investment-wallet/export', [App\Http\Controllers\investor\InvestorWalletController::class, 'exportInvestmentWallet'])
            ->name('investment-wallet.export');
        Route::post('investment-wallet/deposit', [App\Http\Controllers\investor\InvestorWalletController::class, 'initiateDeposit'])
            ->name('investment-wallet.deposit.initiate');
        Route::get('investment-wallet/deposit/callback', [App\Http\Controllers\investor\InvestorWalletController::class, 'handleDepositCallback'])
            ->name('investment-wallet.deposit.callback');
        Route::post('investment-wallet/withdraw-request', [App\Http\Controllers\investor\InvestorWalletController::class, 'requestCapitalWithdrawal'])
            ->name('investment-wallet.withdraw-request');

        // المحفظة الشخصية (العمولات)
        Route::get('personal-wallet', [App\Http\Controllers\investor\InvestorWalletController::class, 'personalWallet'])
            ->name('personal-wallet');
        Route::get('personal-wallet/export', [App\Http\Controllers\investor\InvestorWalletController::class, 'exportPersonalWallet'])
            ->name('personal-wallet.export');
        Route::post('personal-wallet/request-withdrawal', [App\Http\Controllers\investor\InvestorWalletController::class, 'requestCommissionWithdrawal'])
            ->name('personal-wallet.request-withdrawal');
        Route::get('commission-withdrawals', [App\Http\Controllers\investor\InvestorWalletController::class, 'commissionWithdrawals'])
            ->name('commission-withdrawals');

        // احتساب عمولات المستثمر العام (زر الاحتساب)
        Route::post('personal-wallet/calculate-commissions', [App\Http\Controllers\investor\InvestorWalletController::class, 'calculateGeneralCommissions'])
            ->name('personal-wallet.calculate');

        // إعادة استثمار الأرباح من محفظة العمولات إلى محفظة المضاربة
        Route::post('personal-wallet/reinvest-profits', [App\Http\Controllers\investor\InvestorWalletController::class, 'reinvestProfits'])
            ->name('personal-wallet.reinvest');

        // Delete duplicate commission
        Route::delete('personal-wallet/transaction/{id}/delete', [App\Http\Controllers\investor\InvestorWalletController::class, 'deleteCommissionTransaction'])
            ->name('personal-wallet.transaction.delete');

        // دفع المهام (مستثمر بالمهام فقط)
        Route::get('task-payment', [App\Http\Controllers\investor\InvestorTaskPaymentController::class, 'index'])
            ->name('task-payment');
        Route::post('task-payment/{task}/pay', [App\Http\Controllers\investor\InvestorTaskPaymentController::class, 'pay'])
            ->name('task-payment.pay');

        // المهام المدفوعة
        Route::get('paid-tasks', [App\Http\Controllers\investor\InvestorTaskPaymentController::class, 'paidTasks'])
            ->name('paid-tasks');
        Route::get('paid-tasks/export', [App\Http\Controllers\investor\InvestorTaskPaymentController::class, 'exportPaidTasks'])
            ->name('paid-tasks.export');
        Route::get('paid-tasks/{task}/report', [App\Http\Controllers\investor\InvestorTaskPaymentController::class, 'downloadReport'])
            ->name('paid-tasks.report');

        // الملف الشخصي
        Route::get('profile', [App\Http\Controllers\investor\InvestorProfileController::class, 'show'])
            ->name('profile');
        Route::put('profile', [App\Http\Controllers\investor\InvestorProfileController::class, 'update'])
            ->name('profile.update');
        Route::put('password', [App\Http\Controllers\investor\InvestorProfileController::class, 'updatePassword'])
            ->name('password.update');

        // إدارة التوقيع الإلكتروني
        Route::prefix('signature')->name('signature.')->group(function () {
            Route::post('upload', [App\Http\Controllers\investor\InvestorSignatureController::class, 'upload'])->name('upload');
            Route::get('get', [App\Http\Controllers\investor\InvestorSignatureController::class, 'get'])->name('get');
            Route::post('delete', [App\Http\Controllers\investor\InvestorSignatureController::class, 'delete'])->name('delete');
        });
    });

// Signed secure driver clearance / permit PDF download (for Excel export links)
Route::get('driver-documents/secure/{task}/{driver}/{type}', [App\Http\Controllers\admin\TaskDriverDocumentController::class, 'signedDownload'])
    ->middleware('signed')
    ->name('signed.driver_document.pdf');
Route::get('driver-documents/driver-only/{driver}/{type}', [App\Http\Controllers\admin\TaskDriverDocumentController::class, 'signedDriverOnlyDownload'])
    ->middleware('signed')
    ->name('signed.driver_only_document.pdf');

// Firebase Testing Routes
Route::prefix('test-firebase')->group(function () {
    Route::get('/connection', [App\Http\Controllers\TestFirebaseController::class, 'testConnection']);
    Route::post('/send-notification', [App\Http\Controllers\TestFirebaseController::class, 'sendTestNotification']);
    Route::post('/send-to-all', [App\Http\Controllers\TestFirebaseController::class, 'sendTestNotificationToAll']);
    Route::get('/drivers-with-tokens', [App\Http\Controllers\TestFirebaseController::class, 'getDriversWithTokens']);
    Route::post('/test-new-task', [App\Http\Controllers\TestFirebaseController::class, 'testNewTaskNotification']);
    Route::post('/test-payment', [App\Http\Controllers\TestFirebaseController::class, 'testPaymentNotification']);
    Route::post('/validate-token', [App\Http\Controllers\TestFirebaseController::class, 'validateToken']);
});
