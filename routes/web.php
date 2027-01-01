<?php

use App\Http\Controllers\Admin\SuperAdminBusinessController;
use App\Http\Controllers\Admin\SuperAdminDashboardController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Customer\CustomerAuthController;
use App\Http\Controllers\Customer\WalletController;
use App\Http\Controllers\DevDesignPreviewController;
use App\Http\Controllers\DevMobileTestController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\HotelGuestController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\Merchant\AnalyticsController;
use App\Http\Controllers\Merchant\BranchController;
use App\Http\Controllers\Merchant\BusinessSetupController;
use App\Http\Controllers\Merchant\CampaignController;
use App\Http\Controllers\Merchant\CustomerDirectoryController;
use App\Http\Controllers\Merchant\ExperienceBuilderController;
use App\Http\Controllers\Merchant\FeedbackController;
use App\Http\Controllers\Merchant\HotelOperationsController;
use App\Http\Controllers\Merchant\InsightsRoiController;
use App\Http\Controllers\Merchant\LoyaltyProgramController;
use App\Http\Controllers\Merchant\MenuController;
use App\Http\Controllers\Merchant\MerchantDashboardController;
use App\Http\Controllers\Merchant\OfferController;
use App\Http\Controllers\Merchant\QrCodeController;
use App\Http\Controllers\Merchant\SubscriptionController;
use App\Http\Controllers\Merchant\SupportController;
use App\Http\Controllers\Merchant\TeamController;
use App\Http\Controllers\Merchant\TransactionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OwnerInvitationController;
use App\Http\Controllers\PrivacyController;
use App\Http\Controllers\PublicExperienceController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\SolutionController;
use App\Http\Controllers\Staff\ScannerController;
use App\Http\Controllers\SupportSessionController;
use App\Http\Controllers\Webhooks\RazorpayWebhookController;
use Illuminate\Support\Facades\Route;

// Public PWA Manifest & Apple App Clip Universal Links Association
Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('/.well-known/apple-app-site-association', [PwaController::class, 'appleAppSiteAssociation'])->name('pwa.aasa');
Route::get('/apple-app-site-association', [PwaController::class, 'appleAppSiteAssociation'])->name('pwa.aasa.root');

// Public SaaS Website, Solutions, Privacy & Lead Capture
Route::get('/', [LandingController::class, 'index'])->name('landing');
if (app()->environment(['local', 'testing'])) {
    Route::get('/dev/mobile-testing', [DevMobileTestController::class, 'show'])->name('dev.mobile_testing');
    Route::get('/dev/design-preview', [DevDesignPreviewController::class, 'index'])->name('dev.design_preview');
    Route::get('/dev/design-preview/{variant}', [DevDesignPreviewController::class, 'frame'])->name('dev.design_preview.frame');
}
Route::get('/solutions/{industry}', [SolutionController::class, 'show'])->name('solutions.show');
Route::get('/privacy', [PrivacyController::class, 'policy'])->name('privacy.policy');
Route::post('/contact', [LandingController::class, 'submitContact'])->middleware('throttle:public-forms')->name('landing.contact');

// Public NFC Tag / QR Customer Experience, Hotel Stay Portal & Loyalty Enrollment
Route::get('/t/{token}', [PublicExperienceController::class, 'tapTag'])->name('public.tag');
Route::get('/b/{slug}', [PublicExperienceController::class, 'showBusiness'])->name('public.business');
Route::get('/b/{slug}/loyalty/live', [PublicExperienceController::class, 'liveLoyalty'])->name('public.loyalty.live');
Route::post('/b/{slug}/menu-event', [PublicExperienceController::class, 'trackMenuEvent'])->middleware('throttle:public-forms')->name('public.menu_event');
Route::post('/b/{slug}/feedback', [PublicExperienceController::class, 'submitFeedback'])->middleware('throttle:public-forms')->name('public.feedback');
Route::post('/b/{slug}/hotel/verify-stay', [HotelGuestController::class, 'verifyStay'])->middleware('throttle:public-forms')->name('public.hotel.verify');
Route::post('/b/{slug}/hotel/clear-stay', [HotelGuestController::class, 'clearStay'])->name('public.hotel.clear');
Route::post('/b/{slug}/hotel/request', [HotelGuestController::class, 'submitRequest'])->middleware('throttle:public-forms')->name('public.hotel.request');

Route::get('/join/{token}', [EnrollmentController::class, 'show'])->name('join.show');
Route::post('/join/{token}', [EnrollmentController::class, 'store'])->middleware('throttle:public-forms')->name('join.store');

// Webhooks (Razorpay signature + idempotency guarded)
Route::post('/webhooks/razorpay', [RazorpayWebhookController::class, 'handle'])->name('webhooks.razorpay');

// Authentication & Registration
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.submit');
Route::get('/forgot-password', [PasswordResetController::class, 'showForgot'])->name('password.request');
Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:public-forms')->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:public-forms')->name('password.update');
Route::get('/register/business', [AuthController::class, 'showBusinessRegister'])->name('register.business');
Route::post('/register/business', [AuthController::class, 'registerBusiness'])->middleware('throttle:public-forms')->name('register.business.submit');
Route::get('/register/customer', [AuthController::class, 'showCustomerRegister'])->name('register.customer');
Route::post('/register/customer', [AuthController::class, 'registerCustomer'])->middleware('throttle:public-forms')->name('register.customer.submit');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/owner-invite/{token}', [OwnerInvitationController::class, 'show'])->name('owner_invite.show');
Route::post('/owner-invite/{token}', [OwnerInvitationController::class, 'accept'])->middleware('throttle:public-forms')->name('owner_invite.accept');
Route::post('/support-session/exit', [SupportSessionController::class, 'exit'])->middleware('auth')->name('support_session.exit');
Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])->middleware(['auth', 'signed', 'throttle:6,1'])->name('verification.verify');
Route::post('/email/verification-notification', [AuthController::class, 'resendVerificationEmail'])->middleware(['auth', 'throttle:6,1'])->name('verification.send');

Route::middleware('auth')->prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::post('/read-all', [NotificationController::class, 'markAllRead'])->name('read_all');
    Route::post('/{id}/read', [NotificationController::class, 'markRead'])->name('read');
});

// Customer Mobile OTP Authentication & Card Recovery
Route::get('/customer/auth', [CustomerAuthController::class, 'show'])->name('customer.auth');
Route::post('/customer/otp/send', [CustomerAuthController::class, 'sendOtp'])->middleware('throttle:public-forms')->name('customer.otp.send');
Route::post('/customer/otp/verify', [CustomerAuthController::class, 'verifyOtp'])->middleware('throttle:public-forms')->name('customer.otp.verify');

// Super Admin Platform Console
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:super_admin'])
    ->group(function () {
        Route::get('/', [SuperAdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/businesses', [SuperAdminBusinessController::class, 'index'])->name('businesses.index');
        Route::get('/businesses/create', [SuperAdminBusinessController::class, 'create'])->name('businesses.create');
        Route::get('/businesses/check-owner-email', [SuperAdminBusinessController::class, 'checkOwnerEmail'])->name('businesses.check_owner_email');
        Route::post('/businesses', [SuperAdminBusinessController::class, 'store'])->name('businesses.store');
        Route::get('/businesses/{tenant}', [SuperAdminBusinessController::class, 'show'])->name('businesses.show');
        Route::get('/businesses/{tenant}/edit', [SuperAdminBusinessController::class, 'edit'])->name('businesses.edit');
        Route::put('/businesses/{tenant}', [SuperAdminBusinessController::class, 'update'])->name('businesses.update');
        Route::patch('/businesses/{tenant}/status', [SuperAdminBusinessController::class, 'updateStatus'])->name('businesses.status');
        Route::post('/businesses/{tenant}/branches', [SuperAdminBusinessController::class, 'storeBranch'])->name('businesses.branches.store');
        Route::patch('/businesses/{tenant}/branches/{branch}/toggle', [SuperAdminBusinessController::class, 'toggleBranch'])->name('businesses.branches.toggle');
        Route::post('/businesses/{tenant}/subscription', [SuperAdminBusinessController::class, 'updateSubscription'])->name('businesses.subscription.update');
        Route::post('/businesses/{tenant}/invite/resend', [SuperAdminBusinessController::class, 'resendInvite'])->name('businesses.invite.resend');
        Route::post('/businesses/{tenant}/invite/revoke', [SuperAdminBusinessController::class, 'revokeInvites'])->name('businesses.invite.revoke');
        Route::post('/businesses/{tenant}/qr', [SuperAdminBusinessController::class, 'storeTag'])->name('businesses.qr.store');
        Route::patch('/businesses/{tenant}/qr/{tag}/toggle', [SuperAdminBusinessController::class, 'toggleTag'])->name('businesses.qr.toggle');
        Route::get('/businesses/{tenant}/qr/{tag}/download', [SuperAdminBusinessController::class, 'downloadTag'])->name('businesses.qr.download');
        Route::get('/businesses/{tenant}/qr/{tag}/poster', [SuperAdminBusinessController::class, 'posterTag'])->name('businesses.qr.poster');
        Route::post('/businesses/{tenant}/support-access', [SuperAdminBusinessController::class, 'startSupportAccess'])->name('businesses.support_access');
        Route::patch('/tenants/{tenant}', [SuperAdminDashboardController::class, 'updateTenantStatus'])->name('tenants.update');
        Route::get('/plans', [SuperAdminDashboardController::class, 'plans'])->name('plans');
        Route::put('/plans/{plan}', [SuperAdminDashboardController::class, 'updatePlan'])->name('plans.update');
        Route::get('/nfc-inventory', [SuperAdminDashboardController::class, 'nfcInventory'])->name('nfc');
        Route::post('/nfc-inventory', [SuperAdminDashboardController::class, 'storeNfcTag'])->name('nfc.store');
        Route::get('/branches', [SuperAdminDashboardController::class, 'branchesOverview'])->name('branches');
        Route::get('/users', [SuperAdminDashboardController::class, 'users'])->name('users');
        Route::patch('/users/{user}/toggle', [SuperAdminDashboardController::class, 'toggleUser'])->name('users.toggle');
        Route::get('/support', [SuperAdminDashboardController::class, 'support'])->name('support');
        Route::patch('/support/tickets/{ticket}', [SuperAdminDashboardController::class, 'updateTicket'])->name('tickets.update');
        Route::patch('/support/leads/{lead}', [SuperAdminDashboardController::class, 'updateLead'])->name('leads.update');
        Route::get('/audit-logs', [SuperAdminDashboardController::class, 'auditLogs'])->name('audit');
        Route::get('/settings', [SuperAdminDashboardController::class, 'settings'])->name('settings');
        Route::put('/settings', [SuperAdminDashboardController::class, 'updateSettings'])->name('settings.update');
    });

// Merchant Console (Business Owner & Branch Manager)
Route::prefix('app')
    ->name('merchant.')
    ->middleware(['auth', 'active.tenant', 'role:business_owner,branch_manager'])
    ->group(function () {
        Route::get('/', [MerchantDashboardController::class, 'index'])->name('dashboard');
        Route::get('/live-metrics', [MerchantDashboardController::class, 'liveMetrics'])->name('live_metrics');

        // Owner-only workspace identity, global storefront branding & hotel service hours
        Route::middleware('role:business_owner')->group(function () {
            Route::get('/setup', [BusinessSetupController::class, 'edit'])->name('setup');
            Route::put('/setup', [BusinessSetupController::class, 'update'])->name('setup.update');

            Route::get('/experience', [ExperienceBuilderController::class, 'edit'])->name('experience.edit');
            Route::put('/experience', [ExperienceBuilderController::class, 'update'])->name('experience.update');
            Route::patch('/experience/publish', [ExperienceBuilderController::class, 'togglePublish'])->name('experience.publish');
            Route::post('/experience/restore', [ExperienceBuilderController::class, 'restorePrevious'])->name('experience.restore');

            Route::put('/hotel/config', [HotelOperationsController::class, 'updateConfig'])->name('hotel.config');
            Route::put('/channels', [FeedbackController::class, 'updateChannels'])->name('channels.update');
            Route::post('/branches', [BranchController::class, 'store'])->name('branches.store');

            Route::get('/subscription', [SubscriptionController::class, 'index'])->name('subscription.index');
            Route::post('/subscription/activate', [SubscriptionController::class, 'activate'])->name('subscription.activate');
            Route::get('/subscription/invoices/{subscription}', [SubscriptionController::class, 'invoice'])->name('subscription.invoice');
        });

        Route::get('/hotel', [HotelOperationsController::class, 'index'])->name('hotel.index');
        Route::post('/hotel/stays', [HotelOperationsController::class, 'storeStay'])->name('hotel.stays.store');
        Route::patch('/hotel/stays/{stay}/checkout', [HotelOperationsController::class, 'checkoutStay'])->name('hotel.stays.checkout');
        Route::patch('/hotel/requests/{hotelRequest}', [HotelOperationsController::class, 'updateRequest'])->name('hotel.requests.update');

        Route::get('/menu', [MenuController::class, 'index'])->middleware('plan.feature:digital_menu')->name('menu.index');
        Route::post('/menu/categories', [MenuController::class, 'storeCategory'])->middleware('plan.feature:digital_menu')->name('menu.categories.store');
        Route::delete('/menu/categories/{category}', [MenuController::class, 'deleteCategory'])->middleware('plan.feature:digital_menu')->name('menu.categories.destroy');
        Route::post('/menu/items', [MenuController::class, 'storeItem'])->middleware('plan.feature:digital_menu')->name('menu.items.store');
        Route::put('/menu/items/{item}', [MenuController::class, 'updateItem'])->middleware('plan.feature:digital_menu')->name('menu.items.update');
        Route::patch('/menu/items/{item}/toggle', [MenuController::class, 'toggleItem'])->middleware('plan.feature:digital_menu')->name('menu.items.toggle');
        Route::delete('/menu/items/{item}', [MenuController::class, 'deleteItem'])->middleware('plan.feature:digital_menu')->name('menu.items.destroy');

        Route::get('/feedback', [FeedbackController::class, 'index'])->middleware('plan.feature:reviews_feedback')->name('feedback.index');
        Route::patch('/feedback/{feedback}', [FeedbackController::class, 'update'])->middleware('plan.feature:reviews_feedback')->name('feedback.update');

        Route::post('/offers', [OfferController::class, 'store'])->name('offers.store');
        Route::patch('/offers/{offer}/toggle', [OfferController::class, 'toggle'])->name('offers.toggle');
        Route::delete('/offers/{offer}', [OfferController::class, 'destroy'])->name('offers.destroy');

        Route::get('/branches', [BranchController::class, 'index'])->name('branches.index');
        Route::patch('/branches/{branch}/toggle', [BranchController::class, 'toggle'])->name('branches.toggle');

        Route::middleware('plan.feature:digital_loyalty')->group(function () {
            Route::get('/programs', [LoyaltyProgramController::class, 'index'])->name('programs.index');
            Route::middleware('role:business_owner')->group(function () {
                Route::post('/programs', [LoyaltyProgramController::class, 'store'])->name('programs.store');
                Route::put('/programs/{program}', [LoyaltyProgramController::class, 'update'])->name('programs.update');
                Route::patch('/programs/{program}/toggle', [LoyaltyProgramController::class, 'toggle'])->name('programs.toggle');
            });
        });

        Route::middleware('plan.feature:qr_tags')->group(function () {
            Route::get('/qr-codes', [QrCodeController::class, 'index'])->name('qr.index');
            Route::post('/qr-codes', [QrCodeController::class, 'store'])->name('qr.store');
            Route::get('/qr-codes/{qrCode}/poster', [QrCodeController::class, 'poster'])->name('qr.poster');
            Route::get('/qr-codes/{qrCode}/download', [QrCodeController::class, 'download'])->name('qr.download');
            Route::patch('/qr-codes/{qrCode}/toggle', [QrCodeController::class, 'toggle'])->name('qr.toggle');
        });

        Route::get('/team', [TeamController::class, 'index'])->name('team.index');
        Route::post('/team', [TeamController::class, 'store'])->name('team.store');
        Route::patch('/team/{member}/toggle', [TeamController::class, 'toggle'])->name('team.toggle');

        Route::middleware('plan.feature:customer_crm')->group(function () {
            Route::get('/customers', [CustomerDirectoryController::class, 'index'])->name('customers.index');
            Route::get('/customers/export', [CustomerDirectoryController::class, 'export'])->name('customers.export');
            Route::get('/customers/{card}', [CustomerDirectoryController::class, 'show'])->name('customers.show');
            Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
            Route::get('/campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
            Route::post('/campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
            Route::patch('/campaigns/{template}/toggle', [CampaignController::class, 'toggle'])->name('campaigns.toggle');
        });

        Route::get('/insights', [InsightsRoiController::class, 'index'])->name('insights.index');

        Route::get('/analytics', [AnalyticsController::class, 'index'])
            ->middleware('plan.feature:advanced_analytics')
            ->name('analytics.index');

        Route::get('/support', [SupportController::class, 'index'])->name('support.index');
        Route::post('/support', [SupportController::class, 'store'])->name('support.store');
    });

// Staff QR Scanner & POS Stamp / Redemption Workspace
Route::prefix('staff')
    ->name('staff.')
    ->middleware(['auth', 'active.tenant', 'role:business_owner,branch_manager,staff', 'plan.feature:staff_access', 'throttle:scanner'])
    ->group(function () {
        Route::get('/scanner', [ScannerController::class, 'index'])->name('scanner');
        Route::post('/scanner/lookup', [ScannerController::class, 'lookup'])->name('scanner.lookup');
        Route::post('/scanner/stamp', [ScannerController::class, 'stamp'])->name('scanner.stamp');
        Route::post('/scanner/redeem', [ScannerController::class, 'redeem'])->name('scanner.redeem');
    });

// Customer Mobile Loyalty Wallet & Privacy Controls
Route::prefix('wallet')
    ->name('wallet.')
    ->middleware(['auth', 'role:customer'])
    ->group(function () {
        Route::get('/', [WalletController::class, 'index'])->name('index');
        Route::get('/cards/{card}', [WalletController::class, 'showCard'])->name('cards.show');
        Route::get('/cards/{card}/live', [WalletController::class, 'liveCard'])->name('cards.live');
        Route::post('/programs/{program}/enroll', [WalletController::class, 'enrollProgram'])->name('programs.enroll');
        Route::get('/privacy', [PrivacyController::class, 'dashboard'])->name('privacy');
        Route::post('/privacy/consent', [PrivacyController::class, 'updateConsent'])->name('privacy.consent');
        Route::get('/privacy/export', [PrivacyController::class, 'exportData'])->name('privacy.export');
        Route::post('/privacy/delete-request', [PrivacyController::class, 'requestDeletion'])->name('privacy.delete');
        Route::post('/migrate-mobile-card', [CustomerAuthController::class, 'migrateMobilePass'])->middleware('throttle:public-forms')->name('migrate_mobile');
    });
