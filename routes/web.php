<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\EventSponsorController;
use App\Http\Controllers\Admin\PartnerController;
use App\Http\Controllers\Admin\TeamMemberController;
use App\Http\Controllers\Admin\PublicationController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\FinanceController;
use App\Http\Controllers\Admin\DonationController;
use App\Http\Controllers\Admin\CommitteeController;
use App\Http\Controllers\Admin\SlideController;
use App\Http\Controllers\Admin\MembershipListController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\OnlinePaymentController;
use App\Http\Controllers\DocumentLibraryController;
use App\Http\Controllers\Admin\DocumentController;
use App\Http\Controllers\Admin\MeetingMinutesController;
use App\Http\Controllers\Admin\BallotController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\RsvpController;
use App\Http\Controllers\Admin\MembershipDocumentController;
use App\Http\Controllers\Admin\BroadcastController;
use App\Http\Controllers\Admin\MeetingController;
use App\Models\Event;
use App\Models\TeamMember;
use App\Models\Committee;
use App\Models\Publication;
use Illuminate\Database\QueryException;

// ── Public pages ─────────────────────────────────────────────────────────────
Route::get('/', function () {
    try {
        $heroSlides = \App\Models\Slide::active()->where('location', 'hero')->orderBy('sort_order')->get();
        $aboutSlides = \App\Models\Slide::active()->where('location', 'about')->orderBy('sort_order')->get();
    } catch (\Exception $e) {
        $heroSlides = \App\Models\Slide::where('location', 'hero')->orderBy('sort_order')->get();
        $aboutSlides = \App\Models\Slide::where('location', 'about')->orderBy('sort_order')->get();
    }
    $whatsOn = \App\Support\WhatsOn::forHome();

    $partners = \App\Models\Partner::forHome();

    return view('index', compact('heroSlides', 'aboutSlides', 'whatsOn', 'partners'));
});
Route::view('/about', 'about');
Route::view('/contact', 'contact');
Route::view('/contact-us', 'contact'); // legacy
Route::view('/newsletter', 'newsletter')->name('newsletter');
Route::view('/privacy', 'privacy')->name('privacy');
Route::view('/terms-of-use', 'terms')->name('terms');

Route::get('/events', function () {
    try {
        $events = Event::published()->latest('event_date')->get()->groupBy('category');
    } catch (QueryException $e) {
        $events = collect();
    }

    $meetings = \App\Support\WhatsOn::meetings();

    return view('events', compact('events', 'meetings'));
});
Route::get('/events/{event}', function (Event $event) {
    abort_unless($event->status === 'published', 404);

    return view('event', compact('event'));
})->whereNumber('event')->name('events.show');

Route::get('/team', function () {
    try {
        $members    = TeamMember::where('is_active', true)->orderBy('sort_order')->get();
        $committees = Committee::active()->with(['members' => fn ($q) => $q->current()])->orderBy('sort_order')->get();
    } catch (QueryException $e) {
        $members    = collect();
        $committees = collect();
    }

    return view('team', compact('members', 'committees'));
});

Route::get('/publications', function () {
    $publications = Publication::published()->latest()->get();
    return view('publications', compact('publications'));
});

Route::get('/publications/helina-2025', function () {
    return view('helina.index', [
        'abstracts' => \App\Support\HelinaAbstracts::all(),
        'countries' => \App\Support\HelinaAbstracts::countries(),
    ]);
})->name('helina.index');
Route::get('/publications/helina-2025/{number}', function (int $number) {
    $abstract = \App\Support\HelinaAbstracts::find($number) ?? abort(404);
    [$prev, $next] = \App\Support\HelinaAbstracts::neighbours($number);

    return view('helina.show', compact('abstract', 'prev', 'next'));
})->whereNumber('number')->name('helina.show');

Route::get('/membership', function () {
    return view('membership');
});

Route::post('/membership', [MembershipController::class, 'store'])
    ->middleware('throttle:membership-submit')
    ->name('membership.store');

// Membership verification (QR on cards/letters, or number + surname lookup)
Route::get('/documents', [DocumentLibraryController::class, 'index'])->name('documents.index');
Route::get('/documents/{document}/download', [DocumentLibraryController::class, 'download'])->name('documents.download');

// Online payments (PayGate PayWeb3)
Route::get('/pay', [OnlinePaymentController::class, 'form'])->name('pay.form');
Route::post('/pay', [OnlinePaymentController::class, 'start'])->middleware('throttle:10,1')->name('pay.start');
Route::match(['get', 'post'], '/pay/return', [OnlinePaymentController::class, 'return'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])->name('pay.return');
Route::post('/pay/notify', [OnlinePaymentController::class, 'notify'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])->name('pay.notify');
Route::get('/pay/result/{reference}', [OnlinePaymentController::class, 'result'])
    ->middleware('throttle:public-lookup')->where('reference', 'HIAS-[A-Z0-9]{12}')->name('pay.result');

Route::get('/letters/verify', [\App\Http\Controllers\LetterVerificationController::class, 'form'])->name('letters.lookup');
Route::post('/letters/verify', [\App\Http\Controllers\LetterVerificationController::class, 'lookup'])->middleware('throttle:public-lookup')->name('letters.lookup.post');
Route::get('/letters/verify/{token}', [\App\Http\Controllers\LetterVerificationController::class, 'show'])->middleware('throttle:public-lookup')->where('token', '[A-Za-z0-9]{32}')->name('letters.verify');
Route::get('/verify', [VerificationController::class, 'form'])->name('verify.form');
Route::post('/verify', [VerificationController::class, 'lookup'])->middleware('throttle:public-lookup')->name('verify.lookup');
Route::get('/verify/{token}', [VerificationController::class, 'show'])->middleware('throttle:public-lookup')
    ->where('token', '[A-Za-z0-9]{20,40}')->name('verify.show');

// Meeting RSVP (link from invitation email)
Route::get('/rsvp/{token}', [RsvpController::class, 'show'])->middleware('throttle:public-lookup')
    ->where('token', '[A-Za-z0-9]{20,40}')->name('rsvp.show');
Route::post('/rsvp/{token}/vote/{ballot}', [RsvpController::class, 'vote'])->middleware('throttle:30,1')->name('rsvp.vote');
Route::post('/rsvp/{token}', [RsvpController::class, 'update'])->middleware('throttle:public-lookup')
    ->where('token', '[A-Za-z0-9]{20,40}')->name('rsvp.update');

// ── Admin Auth ────────────────────────────────────────────────────────────────
// Daily jobs for hosts without a scheduler: an external cron service calls
// /cron/<CRON_SECRET> once a day. Unknown or empty secrets get a 404.
Route::get('/cron/{secret}', function (string $secret) {
    $expected = (string) config('services.cron.secret');
    abort_if($expected === '' || ! hash_equals($expected, $secret), 404);

    \Illuminate\Support\Facades\Artisan::call('members:remind');

    return response(\Illuminate\Support\Facades\Artisan::output(), 200, ['Content-Type' => 'text/plain']);
})->middleware('throttle:10,1')->name('cron.run');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])
        ->middleware('throttle:admin-login')
        ->name('login.post');
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('two-factor', [AuthController::class, 'showTwoFactor'])->name('two-factor');
    Route::post('two-factor', [AuthController::class, 'twoFactor'])->middleware('throttle:6,1')->name('two-factor.verify');
    Route::get('forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,15')->name('password.email');
    Route::get('reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('reset-password', [AuthController::class, 'reset'])->middleware('throttle:10,15')->name('password.update');

    // Protected admin routes
    Route::middleware('admin')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::resource('partners', PartnerController::class)->except(['show']);
        Route::resource('events', EventController::class)->except(['show']);
        Route::post('events/{event}/toggle', [EventController::class, 'toggle'])->name('events.toggle');
        Route::post('events/{event}/sponsors', [EventSponsorController::class, 'store'])->name('events.sponsors.store');
        Route::delete('events/{event}/sponsors/{sponsor}', [EventSponsorController::class, 'destroy'])->scopeBindings()->name('events.sponsors.destroy');
        Route::resource('team', TeamMemberController::class)->except(['show']);
        Route::post('team/{team}/toggle', [TeamMemberController::class, 'toggle'])->name('team.toggle');
        Route::resource('publications', PublicationController::class)->except(['show']);
        Route::post('publications/{publication}/toggle', [PublicationController::class, 'toggle'])->name('publications.toggle');
        Route::resource('slides', SlideController::class)->except(['show']);
        Route::get('slides/{slide}', [SlideController::class, 'show'])->name('slides.show');
        Route::post('slides/{slide}/toggle', [SlideController::class, 'toggle'])->name('slides.toggle');

        // Committees
        Route::resource('committees', CommitteeController::class);
        Route::get('committees/{committee}/members/create',  [CommitteeController::class, 'memberCreate'])->name('committees.members.create');
        Route::post('committees/{committee}/members',        [CommitteeController::class, 'memberStore'])->name('committees.members.store');
        Route::get('committees/{committee}/members/{member}/edit',   [CommitteeController::class, 'memberEdit'])->name('committees.members.edit');
        Route::put('committees/{committee}/members/{member}',        [CommitteeController::class, 'memberUpdate'])->name('committees.members.update');
        Route::delete('committees/{committee}/members/{member}',     [CommitteeController::class, 'memberDestroy'])->name('committees.members.destroy');

        Route::get('membershiplist', [MembershipListController::class, 'index'])->name('membershiplist.index');
        Route::get('membershiplist/pdf', [MembershipDocumentController::class, 'listPdf'])->name('membershiplist.pdf');
        Route::get('members/{member}/card', [MembershipDocumentController::class, 'card'])->name('members.card');
        Route::get('members/{member}/letter', [MembershipDocumentController::class, 'letter'])->name('members.letter');
        Route::post('members/{member}/send-documents', [MembershipDocumentController::class, 'send'])->name('members.send-documents');

        // Broadcasts
        Route::get('broadcasts', [BroadcastController::class, 'index'])->name('broadcasts.index');
        Route::get('broadcasts/create', [BroadcastController::class, 'create'])->name('broadcasts.create');
        Route::post('broadcasts', [BroadcastController::class, 'store'])->name('broadcasts.store');
        Route::get('broadcasts/{broadcast}', [BroadcastController::class, 'show'])->name('broadcasts.show');

        // Meetings / AGM: invitations, RSVPs, check-in, badges
        Route::resource('meetings', MeetingController::class);
        Route::post('meetings/{meeting}/invite', [MeetingController::class, 'invite'])->name('meetings.invite');
        Route::get('meetings/{meeting}/desk', [MeetingController::class, 'desk'])->name('meetings.desk');
        Route::post('meetings/{meeting}/scan', [MeetingController::class, 'scan'])->name('meetings.scan');
        Route::get('meetings/{meeting}/badges', [MeetingController::class, 'badges'])->name('meetings.badges');
        Route::get('meetings/{meeting}/attendance', [MeetingController::class, 'attendance'])->name('meetings.attendance');
        Route::get('meetings/{meeting}/voting', [BallotController::class, 'index'])->name('meetings.voting');
        Route::get('meetings/{meeting}/voting/results', [BallotController::class, 'resultsPdf'])->name('meetings.voting.results');
        Route::post('meetings/{meeting}/ballots', [BallotController::class, 'store'])->name('meetings.ballots.store');
        Route::post('meetings/{meeting}/ballots/{ballot}/status', [BallotController::class, 'status'])->name('meetings.ballots.status');
        Route::post('meetings/{meeting}/ballots/{ballot}/tallies', [BallotController::class, 'tallies'])->name('meetings.ballots.tallies');
        Route::delete('meetings/{meeting}/ballots/{ballot}', [BallotController::class, 'destroy'])->name('meetings.ballots.destroy');
        Route::post('meetings/{meeting}/proxies', [BallotController::class, 'storeProxy'])->name('meetings.proxies.store');
        Route::delete('meetings/{meeting}/proxies/{proxy}', [BallotController::class, 'destroyProxy'])->name('meetings.proxies.destroy');
        Route::get('meetings/{meeting}/agenda', [MeetingMinutesController::class, 'agendaPdf'])->name('meetings.agenda');
        Route::get('meetings/{meeting}/minutes', [MeetingMinutesController::class, 'edit'])->name('meetings.minutes.edit');
        Route::put('meetings/{meeting}/minutes', [MeetingMinutesController::class, 'update'])->name('meetings.minutes.update');
        Route::get('meetings/{meeting}/minutes/pdf', [MeetingMinutesController::class, 'pdf'])->name('meetings.minutes.pdf');
        Route::post('meetings/{meeting}/minutes/publish', [MeetingMinutesController::class, 'publish'])->name('meetings.minutes.publish');
        Route::post('meetings/{meeting}/invitations/{invitation}/resend', [MeetingController::class, 'resend'])->name('meetings.resend');
        Route::post('meetings/{meeting}/invitations/{invitation}/rsvp', [MeetingController::class, 'setRsvp'])->name('meetings.rsvp');
        Route::post('meetings/{meeting}/invitations/{invitation}/checkin', [MeetingController::class, 'toggleCheckIn'])->name('meetings.checkin');

        Route::get('members', [MemberController::class, 'index'])->name('members.index');
        Route::get('members/export', [MemberController::class, 'export'])->name('members.export');
        Route::get('members/create', [MemberController::class, 'create'])->name('members.create');
        Route::post('members', [MemberController::class, 'store'])->name('members.store');
        Route::post('members/delete-spam', [MemberController::class, 'deleteSpam'])->name('members.delete-spam');
        Route::get('members/{member}', [MemberController::class, 'show'])->name('members.show');
        Route::get('members/{member}/edit', [MemberController::class, 'edit'])->name('members.edit');
        Route::put('members/{member}', [MemberController::class, 'update'])->name('members.update');
        Route::post('members/{member}/approve', [MemberController::class, 'approve'])->name('members.approve');
        Route::post('members/{member}/reject', [MemberController::class, 'reject'])->name('members.reject');
        Route::post('members/{member}/verify-payment', [MemberController::class, 'verifyPayment'])->name('members.verify-payment');
        Route::post('members/{member}/payments', [MemberController::class, 'storePayment'])->name('members.payments.store');
        Route::post('members/{member}/payments/{payment}/verify', [MemberController::class, 'verifyMemberPayment'])->name('members.payments.verify');
        Route::post('members/{member}/payments/{payment}/reject', [MemberController::class, 'rejectMemberPayment'])->name('members.payments.reject');
        Route::get('members/{member}/export-data', [MemberController::class, 'exportData'])->name('members.export-data');
        Route::post('members/{member}/anonymise', [MemberController::class, 'anonymise'])->name('members.anonymise');
        Route::delete('members/{member}', [MemberController::class, 'destroy'])->name('members.destroy');

        // Settings
        Route::resource('documents', DocumentController::class)->except(['show']);
        Route::get('documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');

        // Finance
        Route::get('payments', [FinanceController::class, 'payments'])->name('payments.index');
        Route::get('payments/export', [FinanceController::class, 'exportPayments'])->name('payments.export');
        Route::get('payments/{payment}/receipt', [FinanceController::class, 'paymentReceipt'])->name('payments.receipt');
        Route::post('payments/{payment}/email-receipt', [FinanceController::class, 'emailPaymentReceipt'])->name('payments.email-receipt');
        Route::get('finance/report', [FinanceController::class, 'report'])->name('finance.report');
        Route::get('finance/report/pdf', [FinanceController::class, 'reportPdf'])->name('finance.report.pdf');
        Route::get('finance/report/csv', [FinanceController::class, 'reportCsv'])->name('finance.report.csv');
        Route::resource('donations', DonationController::class)->except(['show']);
        Route::get('donations/{donation}/receipt', [DonationController::class, 'receipt'])->name('donations.receipt');
        Route::post('donations/{donation}/email-receipt', [DonationController::class, 'emailReceipt'])->name('donations.email-receipt');

        // My account & user management
        Route::get('account', [\App\Http\Controllers\Admin\AccountController::class, 'show'])->name('account');
        Route::put('account/profile', [\App\Http\Controllers\Admin\AccountController::class, 'updateProfile'])->name('account.profile');
        Route::put('account/password', [\App\Http\Controllers\Admin\AccountController::class, 'updatePassword'])->name('account.password');
        Route::post('account/two-factor', [\App\Http\Controllers\Admin\AccountController::class, 'enableTwoFactor'])->middleware('throttle:10,1')->name('account.2fa.enable');
        Route::post('account/two-factor/codes', [\App\Http\Controllers\Admin\AccountController::class, 'regenerateCodes'])->name('account.2fa.codes');
        Route::delete('account/two-factor', [\App\Http\Controllers\Admin\AccountController::class, 'disableTwoFactor'])->name('account.2fa.disable');
        Route::delete('account/two-factor/devices/{device}', [\App\Http\Controllers\Admin\AccountController::class, 'removeDevice'])->name('account.2fa.devices.destroy');
        Route::get('users', [\App\Http\Controllers\Admin\UserController::class, 'index'])->name('users.index');
        Route::post('users', [\App\Http\Controllers\Admin\UserController::class, 'store'])->name('users.store');
        Route::put('users/{user}', [\App\Http\Controllers\Admin\UserController::class, 'update'])->name('users.update');
        Route::post('users/{user}/toggle', [\App\Http\Controllers\Admin\UserController::class, 'toggle'])->name('users.toggle');
        Route::post('users/{user}/reset-link', [\App\Http\Controllers\Admin\UserController::class, 'sendReset'])->name('users.reset-link');
        Route::post('users/{user}/reset-2fa', [\App\Http\Controllers\Admin\UserController::class, 'resetTwoFactor'])->name('users.reset-2fa');
        Route::delete('users/{user}', [\App\Http\Controllers\Admin\UserController::class, 'destroy'])->name('users.destroy');
        Route::post('users-security', [\App\Http\Controllers\Admin\UserController::class, 'security'])->name('users.security');
        // Letters: write on the letterhead, issue with a reference, keep a register
        Route::get('letters', [\App\Http\Controllers\Admin\LetterController::class, 'index'])->name('letters.index');
        Route::get('letters/create', [\App\Http\Controllers\Admin\LetterController::class, 'create'])->name('letters.create');
        Route::post('letters', [\App\Http\Controllers\Admin\LetterController::class, 'store'])->name('letters.store');
        Route::post('letters/preview', [\App\Http\Controllers\Admin\LetterController::class, 'preview'])->name('letters.preview');
        Route::get('letters/templates', [\App\Http\Controllers\Admin\LetterTemplateController::class, 'index'])->name('letters.templates.index');
        Route::post('letters/templates', [\App\Http\Controllers\Admin\LetterTemplateController::class, 'store'])->name('letters.templates.store');
        Route::put('letters/templates/{template}', [\App\Http\Controllers\Admin\LetterTemplateController::class, 'update'])->name('letters.templates.update');
        Route::delete('letters/templates/{template}', [\App\Http\Controllers\Admin\LetterTemplateController::class, 'destroy'])->name('letters.templates.destroy');
        Route::get('letters/signatories', [\App\Http\Controllers\Admin\LetterSignatoryController::class, 'index'])->name('letters.signatories.index');
        Route::post('letters/signatories', [\App\Http\Controllers\Admin\LetterSignatoryController::class, 'store'])->name('letters.signatories.store');
        Route::put('letters/signatories/{signatory}', [\App\Http\Controllers\Admin\LetterSignatoryController::class, 'update'])->name('letters.signatories.update');
        Route::delete('letters/signatories/{signatory}', [\App\Http\Controllers\Admin\LetterSignatoryController::class, 'destroy'])->name('letters.signatories.destroy');
        Route::get('letters/{letter}', [\App\Http\Controllers\Admin\LetterController::class, 'show'])->name('letters.show');
        Route::get('letters/{letter}/edit', [\App\Http\Controllers\Admin\LetterController::class, 'edit'])->name('letters.edit');
        Route::put('letters/{letter}', [\App\Http\Controllers\Admin\LetterController::class, 'update'])->name('letters.update');
        Route::delete('letters/{letter}', [\App\Http\Controllers\Admin\LetterController::class, 'destroy'])->name('letters.destroy');
        Route::post('letters/{letter}/issue', [\App\Http\Controllers\Admin\LetterController::class, 'issue'])->name('letters.issue');
        Route::get('letters/{letter}/pdf', [\App\Http\Controllers\Admin\LetterController::class, 'pdf'])->name('letters.pdf');
        Route::post('letters/{letter}/email', [\App\Http\Controllers\Admin\LetterController::class, 'email'])->middleware('throttle:20,1')->name('letters.email');
        Route::post('letters/{letter}/void', [\App\Http\Controllers\Admin\LetterController::class, 'void'])->name('letters.void');
        Route::post('letters/{letter}/duplicate', [\App\Http\Controllers\Admin\LetterController::class, 'duplicate'])->name('letters.duplicate');

        // Email: compose, sent log and SMTP connection
        Route::get('email', [\App\Http\Controllers\Admin\EmailController::class, 'index'])->name('email.index');
        Route::get('email/compose', [\App\Http\Controllers\Admin\EmailController::class, 'create'])->name('email.create');
        Route::post('email/send', [\App\Http\Controllers\Admin\EmailController::class, 'send'])->middleware('throttle:20,1')->name('email.send');
        Route::get('email/settings', [\App\Http\Controllers\Admin\EmailController::class, 'settings'])->name('email.settings');
        Route::put('email/settings', [\App\Http\Controllers\Admin\EmailController::class, 'updateSettings'])->name('email.settings.update');
        Route::post('email/settings/test', [\App\Http\Controllers\Admin\EmailController::class, 'test'])->middleware('throttle:10,1')->name('email.settings.test');
        Route::get('system-check', [\App\Http\Controllers\Admin\SystemCheckController::class, 'index'])->name('system-check');
        Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::get('settings/{group}', [SettingsController::class, 'group'])->name('settings.group');
        Route::put('settings/{group}', [SettingsController::class, 'update'])->name('settings.update');
    });
});

Route::fallback(function () {
    return redirect('/');
});