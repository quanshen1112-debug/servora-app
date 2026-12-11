<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\DiagnoseController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Provider\ProfileController;
use App\Http\Controllers\ProviderController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\SupportChatController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\WalletController;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Support\Facades\Route;

// ---------- Public ----------
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/diagnose', [DiagnoseController::class, 'index'])->middleware('throttle:10,1,rl1')->name('diagnose');
Route::get('/providers', [ProviderController::class, 'index'])->name('providers.index');
Route::get('/providers/compare', [ProviderController::class, 'compare'])->name('providers.compare');
Route::get('/providers/{id}', [ProviderController::class, 'show'])->whereNumber('id')->name('providers.show');

// ---------- Customer service (no login needed, so suspended users can write) ----------
Route::get('/support', [SupportController::class, 'create'])->name('support.create');
Route::post('/support', [SupportController::class, 'store'])->middleware('throttle:5,10,rl2')->name('support.store');
Route::get('/support/sent', [SupportController::class, 'sent'])->name('support.sent');
Route::get('/support/track', [SupportController::class, 'trackForm'])->name('support.track');
Route::post('/support/track', [SupportController::class, 'track'])->middleware('throttle:10,1,rl3')->name('support.track.check');

// Live customer-service chat window (also works without logging in)
Route::prefix('support/chat')->name('support.chat.')->group(function () {
    Route::get('/state', [SupportChatController::class, 'state'])->middleware('throttle:60,1,rl4')->name('state');
    Route::post('/start', [SupportChatController::class, 'start'])->middleware('throttle:5,10,rl5')->name('start');
    Route::get('/messages', [SupportChatController::class, 'messages'])->middleware('throttle:120,1,rl6')->name('messages');
    Route::post('/send', [SupportChatController::class, 'send'])->middleware('throttle:40,1,rl7')->name('send');
    Route::post('/reset', [SupportChatController::class, 'reset'])->middleware('throttle:20,1,rl8')->name('reset');
});

// ---------- Guests ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1,rl9');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1,rl10');
    Route::get('/register/verify', [AuthController::class, 'showVerify'])->name('register.verify');
    Route::post('/register/verify', [AuthController::class, 'verify'])->middleware('throttle:10,1,rl11')->name('register.verify.check');
    Route::post('/register/resend', [AuthController::class, 'resendCode'])->middleware('throttle:5,1,rl12')->name('register.resend');
    Route::post('/register/cancel', [AuthController::class, 'cancelVerify'])->name('register.cancel');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Licence documents are private: owner and admin only (checked in the controller).
Route::get('/licenses/{profile}', [ProfileController::class, 'license'])
    ->middleware('auth')->name('licenses.show');

// Chat files and refund evidence are private: customer, provider and admin only (checked in the controller).
Route::middleware('auth')->group(function () {
    Route::get('/attachments/messages/{message}', [\App\Http\Controllers\AttachmentController::class, 'message'])->name('attachments.message');
    Route::get('/attachments/topups/{topup}', [\App\Http\Controllers\AttachmentController::class, 'topup'])->name('attachments.topup');
    Route::get('/attachments/refunds/{attachment}', [\App\Http\Controllers\AttachmentController::class, 'refund'])->name('attachments.refund');
});

// ---------- Customers and providers: chat, negotiation, deals ----------
Route::middleware(['auth', RoleMiddleware::class . ':customer,provider'])->group(function () {
    Route::get('/conversations', [ConversationController::class, 'index'])->name('conversations.index');
    Route::get('/conversations/{conversation}', [ConversationController::class, 'show'])->name('conversations.show');
    Route::get('/conversations/{conversation}/messages', [ConversationController::class, 'poll'])->name('conversations.poll');
    Route::post('/conversations/{conversation}/messages', [ConversationController::class, 'send'])->name('conversations.send');
    Route::post('/conversations/{conversation}/propose', [ConversationController::class, 'propose'])->name('conversations.propose');
    Route::post('/conversations/{conversation}/accept', [ConversationController::class, 'accept'])->name('conversations.accept');
    Route::post('/conversations/{conversation}/cancel', [ConversationController::class, 'cancel'])->name('conversations.cancel');

    // Servora wallet (customers and providers)
    Route::get('/wallet', [WalletController::class, 'index'])->name('wallet.index');
    Route::post('/wallet/topup', [WalletController::class, 'topup'])->middleware('throttle:20,1,rl13')->name('wallet.topup');
    Route::post('/wallet/bank', [WalletController::class, 'saveBank'])->name('wallet.bank');
    Route::post('/wallet/withdraw', [WalletController::class, 'withdraw'])->middleware('throttle:20,1,rl14')->name('wallet.withdraw');
    Route::post('/wallet/withdrawals/{withdrawal}/cancel', [WalletController::class, 'cancelWithdrawal'])->name('wallet.withdrawals.cancel');
});

// ---------- Customers only ----------
Route::middleware(['auth', RoleMiddleware::class . ':customer'])->group(function () {
    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');
    Route::delete('/account', [AccountController::class, 'destroy'])->middleware('throttle:5,1,rl15')->name('account.destroy');
    Route::post('/account/email', [AccountController::class, 'requestEmailChange'])->middleware('throttle:5,1,rl16')->name('account.email.request');
    Route::get('/account/email/verify', [AccountController::class, 'showEmailVerify'])->name('account.email.verify');
    Route::post('/account/email/verify', [AccountController::class, 'verifyEmailChange'])->middleware('throttle:10,1,rl17')->name('account.email.verify.check');
    Route::post('/account/email/resend', [AccountController::class, 'resendEmailCode'])->middleware('throttle:5,1,rl18')->name('account.email.resend');
    Route::post('/account/email/cancel', [AccountController::class, 'cancelEmailChange'])->name('account.email.cancel');
    Route::post('/conversations', [ConversationController::class, 'store'])->name('conversations.store');
    Route::post('/conversations/{conversation}/pay', [ConversationController::class, 'pay'])->name('conversations.pay');
    Route::post('/conversations/{conversation}/complete', [ConversationController::class, 'complete'])->name('conversations.complete');
    Route::post('/conversations/{conversation}/refund-request', [ConversationController::class, 'requestRefund'])->middleware('throttle:6,1,rl19')->name('conversations.refund.request');
    Route::get('/conversations/{conversation}/review', [ReviewController::class, 'create'])->name('reviews.create');
    Route::post('/conversations/{conversation}/review', [ReviewController::class, 'store'])->name('reviews.store');
});

// ---------- Providers only ----------
Route::middleware(['auth', RoleMiddleware::class . ':provider'])
    ->prefix('provider')->name('provider.')->group(function () {
        Route::get('/', [ProfileController::class, 'dashboard'])->name('dashboard');
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::get('/earnings', [ProfileController::class, 'earnings'])->name('earnings');
        Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::post('/skills', [ProfileController::class, 'storeSkill'])->name('skills.store');
        Route::delete('/skills/{skill}', [ProfileController::class, 'destroySkill'])->name('skills.destroy');
    });

// ---------- Admin only ----------
Route::middleware(['auth', RoleMiddleware::class . ':admin'])
    ->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/chats', [Admin\ChatController::class, 'index'])->name('chats.index');
        Route::get('/chats/{conversation}', [Admin\ChatController::class, 'show'])->name('chats.show');
        Route::get('/providers', [Admin\ProviderController::class, 'index'])->name('providers.index');
        Route::post('/providers/{profile}/verify', [Admin\ProviderController::class, 'verify'])->name('providers.verify');
        Route::post('/providers/{profile}/revoke', [Admin\ProviderController::class, 'revoke'])->name('providers.revoke');
        Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
        Route::post('/users/{user}/toggle', [Admin\UserController::class, 'toggle'])->name('users.toggle');
        Route::post('/users/{user}/make-admin', [Admin\UserController::class, 'makeAdmin'])->middleware('throttle:10,1,rl20')->name('users.make-admin');
        Route::post('/users/{user}/remove-admin', [Admin\UserController::class, 'removeAdmin'])->middleware('throttle:10,1,rl21')->name('users.remove-admin');
        Route::get('/payments', [Admin\PaymentController::class, 'index'])->name('payments.index');
        Route::post('/payments/{conversation}/refund/approve', [Admin\PaymentController::class, 'approveRefund'])->name('payments.refund.approve');
        Route::post('/payments/{conversation}/refund/reject', [Admin\PaymentController::class, 'rejectRefund'])->name('payments.refund.reject');
        Route::get('/support', [Admin\SupportController::class, 'index'])->name('support.index');
        Route::get('/support/{ticket}', [Admin\SupportController::class, 'show'])->name('support.show');
        Route::get('/support/{ticket}/messages', [Admin\SupportController::class, 'messages'])->name('support.messages');
        Route::post('/support/{ticket}/reply', [Admin\SupportController::class, 'reply'])->name('support.reply');
        Route::post('/support/{ticket}/close', [Admin\SupportController::class, 'close'])->name('support.close');
        Route::get('/flags', [Admin\FlagController::class, 'index'])->name('flags.index');
        Route::post('/flags/{flag}/dismiss', [Admin\FlagController::class, 'dismiss'])->name('flags.dismiss');
        Route::post('/flags/{flag}/confirm', [Admin\FlagController::class, 'confirm'])->name('flags.confirm');
        Route::get('/withdrawals', [Admin\WithdrawalController::class, 'index'])->name('withdrawals.index');
        Route::post('/withdrawals/{withdrawal}/approve', [Admin\WithdrawalController::class, 'approve'])->name('withdrawals.approve');
        Route::post('/withdrawals/{withdrawal}/reject', [Admin\WithdrawalController::class, 'reject'])->name('withdrawals.reject');
        Route::get('/topups', [Admin\TopupController::class, 'index'])->name('topups.index');
        Route::post('/topups/{topup}/approve', [Admin\TopupController::class, 'approve'])->name('topups.approve');
        Route::post('/topups/{topup}/reject', [Admin\TopupController::class, 'reject'])->name('topups.reject');
    });
