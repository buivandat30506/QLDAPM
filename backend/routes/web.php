<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày ghi nhận đóng góp: 07/11/2026.
 * Module: Module 1 – Quản lý cốt lõi/Khai thác.
 * Chức năng: Đăng ký route HTTP/API, callback và middleware của các luồng ứng dụng.
 */

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\CabinController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MockPaymentController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\PassengerDeskController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\TravelDocumentController;
use App\Http\Controllers\TripController;
use App\Http\Controllers\WorkspaceController;
use App\Modules\Customer\EmailVerification;
use App\Modules\Shared\Access;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('landing');
Route::get('/flights', [PortalController::class, 'flights'])->name('flights.search');
Route::get('/home', [HomeController::class, 'index'])->name('home');
Route::get('/plan', [ReservationController::class, 'plan']);
Route::get('/trip/select', [TripController::class, 'select']);
Route::get('/trip/passengers', [TripController::class, 'passengers']);
Route::post('/trip/passengers', [TripController::class, 'store'])->middleware('throttle:20,1,trip-details');
Route::get('/health/ready', [PortalController::class, 'health'])->middleware('throttle:60,1');
Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth', ['mode' => 'login'])->name('login');
    Route::view('/register', 'auth', ['mode' => 'register']);
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1,login');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::view('/forgot-password', 'auth', ['mode' => 'forgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'forgot'])->middleware('throttle:3,1');
    Route::get('/reset-password/{token}', fn (Request $r, string $token) => view('auth', ['mode' => 'reset', 'token' => $token, 'email' => $r->query('email')]))->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->middleware('throttle:5,1');
});
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::view('/email/verify', 'verify')->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $r) {
        $r->fulfill();
        DB::table('email_verifications')->where('user_id', $r->user()->id)->delete();

        return AuthController::authenticatedLanding($r)->with('message', 'Đã xác minh email.');
    })->middleware('signed')->name('verification.verify');
    Route::post('/email/verification-notification', function (Request $r) {
        $sent = app(EmailVerification::class)->issue($r->user());

        return back()->with('message', $sent ? 'Đã gửi mã và liên kết xác minh.' : 'Vui lòng chờ ít nhất 60 giây trước khi gửi lại mã.');
    })->middleware('throttle:3,1');
    Route::post('/email/verify-otp', function (Request $r) {
        $d = $r->validate(['code' => 'required|string|regex:/^[0-9]{6}$/']);
        if (! app(EmailVerification::class)->verify($r->user(), $d['code'])) {
            return back()->withErrors(['code' => 'Mã không đúng, đã hết hạn hoặc vượt số lần thử. Vui lòng kiểm tra email hoặc yêu cầu mã mới.']);
        }
        $r->session()->regenerate();

        return AuthController::authenticatedLanding($r)->with('message', 'Đã xác minh email.');
    })->middleware('throttle:6,1');
    Route::view('/profile', 'profile');
    Route::post('/profile', [AuthController::class, 'profile']);
    Route::post('/profile/password', [AuthController::class, 'password'])->middleware('throttle:5,1');
    Route::middleware(['role:passenger', 'verified'])->group(function () {
        Route::post('/reservations', [ReservationController::class, 'store'])->middleware('throttle:20,1');
        Route::get('/reservations/{id}', [ReservationController::class, 'show'])->whereUuid('id');
        Route::post('/reservations/{id}/pay', [ReservationController::class, 'pay'])->middleware('throttle:10,1')->whereUuid('id');
        Route::post('/reservations/{id}/cancel', [ReservationController::class, 'cancel'])->whereUuid('id');
        Route::get('/journeys', [PortalController::class, 'journeys']);
        Route::post('/bookings', [PortalController::class, 'hold'])->middleware('throttle:20,1');
        Route::get('/journeys/{id}', [PortalController::class, 'show']);
        Route::post('/journeys/{id}/pay', [PortalController::class, 'pay'])->middleware('throttle:10,1');
        Route::post('/journeys/{id}/cancel', [PortalController::class, 'cancel']);
        Route::post('/journeys/{id}/checkin', [PortalController::class, 'checkin']);
    });
    Route::get('/staff', [PortalController::class, 'staff'])->middleware('role:'.implode(',', array_diff(Access::ROLES, ['passenger'])));
    Route::post('/staff/boarding', [PortalController::class, 'board'])->middleware(['role:airport_agent', 'throttle:60,1']);
    Route::post('/admin/users/{id}/role', [PortalController::class, 'role'])->middleware('role:admin');
});
// API nội bộ vẫn dùng phiên đăng nhập và cơ chế bảo vệ CSRF của giao diện web.
Route::prefix('api/v1')->middleware('throttle:60,1')->group(function () {
    Route::get('/flights', [PortalController::class, 'flights']);
    Route::middleware(['auth', 'verified', 'role:passenger'])->group(function () {
        Route::get('/reservations', [ReservationController::class, 'index']);
        Route::post('/reservations', [ReservationController::class, 'store']);
        Route::get('/reservations/{id}', [ReservationController::class, 'show'])->whereUuid('id');
        Route::post('/reservations/{id}/pay', [ReservationController::class, 'pay'])->whereUuid('id');
        Route::post('/reservations/{id}/cancel', [ReservationController::class, 'cancel'])->whereUuid('id');
        Route::get('/bookings', [PortalController::class, 'journeys']);
        Route::post('/bookings', [PortalController::class, 'hold']);
        Route::get('/bookings/{id}', [PortalController::class, 'show']);
        Route::post('/bookings/{id}/pay', [PortalController::class, 'pay']);
        Route::post('/bookings/{id}/cancel', [PortalController::class, 'cancel']);
        Route::post('/bookings/{id}/checkin', [PortalController::class, 'checkin']);
    });
    Route::post('/boarding', [PortalController::class, 'board'])->middleware(['auth', 'role:airport_agent']);
});

Route::middleware(['auth', 'verified', 'throttle:90,1'])->group(function () {
    Route::get('/workspace/catalog/routes/new', [\App\Http\Controllers\RouteManagementController::class, 'create']);
    Route::post('/workspace/catalog/routes', [\App\Http\Controllers\RouteManagementController::class, 'store']);
    Route::get('/workspace/catalog/routes/{id}', [\App\Http\Controllers\RouteManagementController::class, 'show'])->whereNumber('id');
    Route::post('/workspace/catalog/routes/{id}/changes', [\App\Http\Controllers\RouteManagementController::class, 'propose'])->whereNumber('id');
    Route::post('/workspace/catalog/routes/{id}/changes/{change}/approve', [\App\Http\Controllers\RouteManagementController::class, 'approve'])->whereNumber(['id','change']);
    Route::get('/workspace/planning', [\App\Http\Controllers\SchedulePlanningController::class, 'index']);
    Route::get('/workspace/planning/crew-assignments', [\App\Http\Controllers\CoreDependenciesController::class, 'crew']);
    Route::get('/workspace/operations/ground-tasks', [\App\Http\Controllers\CoreDependenciesController::class, 'ground']);
    Route::get('/workspace/operations/flights', [\App\Http\Controllers\FlightOperationsController::class,'index']);
    Route::get('/workspace/operations/flights/{id}', [\App\Http\Controllers\FlightOperationsController::class,'show'])->whereNumber('id');
    Route::post('/workspace/planning/checks/{token}/continue', [\App\Http\Controllers\SchedulePlanningController::class, 'continueCheck'])->whereUuid('token');
    Route::post('/workspace/planning/plans/{id}/archive', [\App\Http\Controllers\SchedulePlanningController::class, 'archivePlan'])->whereNumber('id');
    Route::get('/workspace/planning/plans/new', [\App\Http\Controllers\SchedulePlanningController::class, 'planForm']);
    Route::post('/workspace/planning/plans', [\App\Http\Controllers\SchedulePlanningController::class, 'savePlan']);
    Route::get('/workspace/planning/plans/{id}', [\App\Http\Controllers\SchedulePlanningController::class, 'planShow'])->whereNumber('id');
    Route::get('/workspace/planning/plans/{id}/edit', [\App\Http\Controllers\SchedulePlanningController::class, 'planForm'])->whereNumber('id');
    Route::post('/workspace/planning/plans/{id}', [\App\Http\Controllers\SchedulePlanningController::class, 'savePlan'])->whereNumber('id');
    Route::post('/workspace/planning/plans/{id}/preview', [\App\Http\Controllers\SchedulePlanningController::class, 'preview'])->whereNumber('id');
    Route::post('/workspace/planning/plans/{id}/generate', [\App\Http\Controllers\SchedulePlanningController::class, 'generate'])->whereNumber('id');
    Route::get('/workspace/planning/flights/new', [\App\Http\Controllers\SchedulePlanningController::class, 'newFlight']);
    Route::post('/workspace/planning/flights', [\App\Http\Controllers\SchedulePlanningController::class, 'createFlight']);
    Route::get('/workspace/planning/flights/{id}', [\App\Http\Controllers\SchedulePlanningController::class, 'showFlight'])->whereNumber('id');
    Route::post('/workspace/planning/flights/{id}/changes', [\App\Http\Controllers\SchedulePlanningController::class, 'proposeEdit'])->whereNumber('id');
    Route::post('/workspace/planning/changes/{id}/approve', [\App\Http\Controllers\SchedulePlanningController::class, 'approveEdit'])->whereNumber('id');
    Route::post('/workspace/planning/batch', [\App\Http\Controllers\SchedulePlanningController::class, 'batch']);
    Route::get('/workspace/infrastructure-reference/{purpose}', [\App\Http\Controllers\InfrastructureReferenceController::class, 'index'])->whereIn('purpose', ['baggage','ground','flight']);
    Route::get('/api/v1/infrastructure-reference/{purpose}', [\App\Http\Controllers\InfrastructureReferenceController::class, 'index'])->whereIn('purpose', ['baggage','ground','flight']);
    Route::post('/workspace/ground-equipment/{id}/location', [\App\Http\Controllers\InfrastructureReferenceController::class, 'location'])->whereNumber('id');
    Route::post('/workspace/infrastructure-allocations', [\App\Http\Controllers\InfrastructureScheduleController::class, 'store']);
    Route::get('/workspace/catalog/infrastructure/new', [\App\Http\Controllers\InfrastructureController::class, 'createForm']);
    Route::get('/workspace/catalog/infrastructure/import', [\App\Http\Controllers\InfrastructureImportController::class, 'form']);
    Route::get('/workspace/catalog/infrastructure/import/template', [\App\Http\Controllers\InfrastructureImportController::class, 'template']);
    Route::post('/workspace/catalog/infrastructure/import/preview', [\App\Http\Controllers\InfrastructureImportController::class, 'preview']);
    Route::post('/workspace/catalog/infrastructure/import', [\App\Http\Controllers\InfrastructureImportController::class, 'store']);
    Route::post('/workspace/catalog/infrastructure/items', [\App\Http\Controllers\InfrastructureController::class, 'store']);
    Route::get('/workspace/catalog/infrastructure/items/{id}', [\App\Http\Controllers\InfrastructureController::class, 'show'])->whereNumber('id');
    Route::post('/workspace/catalog/infrastructure/items/{id}/changes', [\App\Http\Controllers\InfrastructureController::class, 'propose'])->whereNumber('id');
    Route::get('/api/v1/airport-infrastructure', [\App\Http\Controllers\InfrastructureController::class, 'index']);
    Route::get('/workspace/catalog/airports/{airport}', [\App\Http\Controllers\AirportController::class, 'show'])->where('airport', '[A-Z]{3}');
    Route::post('/workspace/catalog/airports/{airport}/status', [\App\Http\Controllers\AirportController::class, 'status'])->where('airport', '[A-Z]{3}');
    Route::post('/workspace/catalog/airports/{airport}/changes', [\App\Http\Controllers\AirportController::class, 'proposeAirport'])->where('airport', '[A-Z]{3}');
    Route::post('/workspace/catalog/airports/{airport}/changes/preview', [\App\Http\Controllers\AirportController::class, 'previewAirport'])->where('airport', '[A-Z]{3}');
    Route::get('/workspace/catalog/infrastructure/{source}/{id}', [\App\Http\Controllers\AirportController::class, 'resource'])->whereIn('source', ['resources', 'areas'])->whereNumber('id');
    Route::post('/workspace/catalog/infrastructure/resources/{id}/changes', [\App\Http\Controllers\AirportController::class, 'proposeResource'])->whereNumber('id');
    Route::get('/workspace/fleet-cabin', [CabinController::class, 'show']);
    Route::post('/workspace/fleet-cabin', [CabinController::class, 'propose']);
    Route::get('/workspace/{section}', [WorkspaceController::class, 'index']);
    Route::post('/workspace/actions/{action}', [WorkspaceController::class, 'dispatch']);
    Route::get('/baggage/{id}', [WorkspaceController::class, 'trace'])->whereNumber('id');
    Route::get('/workspace/reports/{id}/export', [WorkspaceController::class, 'export'])->whereNumber('id');
    Route::get('/api/v1/workspace/{section}', [WorkspaceController::class, 'index']);
    Route::post('/api/v1/actions/{action}', [WorkspaceController::class, 'dispatch']);
    Route::get('/api/v1/baggage/{id}', [WorkspaceController::class, 'trace'])->whereNumber('id');

    // Các màn hình M1, M2 và M3 dùng chung phiên đăng nhập và chính sách CSRF với bàn làm việc hiện có.
    Route::get('/modules/{module}', [ModuleController::class, 'index'])->whereIn('module', ['m1', 'm2', 'm3']);
    Route::post('/modules/{module}/actions/{action}', [ModuleController::class, 'action'])->whereIn('module', ['m1', 'm2', 'm3']);
    Route::get('/api/v1/modules/{module}', [ModuleController::class, 'index'])->whereIn('module', ['m1', 'm2', 'm3']);
    Route::post('/api/v1/modules/{module}/actions/{action}', [ModuleController::class, 'action'])->whereIn('module', ['m1', 'm2', 'm3']);
});

Route::middleware(['auth', 'verified', 'throttle:20,1'])->group(function () {
    Route::post('/workspace/master/import', [WorkspaceController::class, 'importMaster']);
    Route::get('/workspace/master/export/{entity}', [WorkspaceController::class, 'exportMaster']);
});

Route::middleware(['auth', 'verified', 'throttle:60,1'])->group(function () {
    Route::post('/journeys/{id}/transfer-report', [PaymentController::class, 'report'])->middleware('role:passenger')->whereUuid('id');
    Route::post('/journeys/{id}/refund-destination', [PaymentController::class, 'destination'])->middleware('role:passenger')->whereUuid('id');
    Route::post('/staff/payments/confirm-refund', [PaymentController::class, 'settleRefund'])->middleware('role:finance');
    Route::post('/staff/payments/confirm-transfer', [PaymentController::class, 'decide'])->middleware('role:finance');
    Route::get('/staff/payments', [PaymentController::class, 'review'])->middleware('role:finance');
    Route::get('/payments/mock/{id}', [MockPaymentController::class, 'show'])->middleware('role:passenger')->whereUuid('id');
    Route::post('/payments/mock/{id}', [MockPaymentController::class, 'pay'])->middleware('role:passenger')->whereUuid('id');
    Route::get('/payments/{provider}/return', [PaymentController::class, 'returned'])->middleware('role:passenger')->whereIn('provider', ['vnpay', 'momo']);
    foreach (['airports' => 'airport', 'routes' => 'route', 'aircraft' => 'aircraft', 'crew' => 'crew', 'schedules' => 'schedule', 'maintenance-orders' => 'work_order', 'resource-allocations' => 'allocate', 'ground-tasks' => 'ground_task', 'disruptions' => 'disruption', 'baggage-tags' => 'bag_tag', 'baggage-events' => 'bag_scan', 'support-cases' => 'support', 'telemetry' => 'telemetry', 'devices' => 'device', 'fare-classes' => 'fare_class'] as $resource => $action) {
        Route::post('/api/v1/'.$resource, [WorkspaceController::class, 'dispatch'])->defaults('action', $action);
    }
});

Route::get('/payments/vnpay/ipn', [PaymentController::class, 'vnpay'])->middleware('throttle:120,1');
Route::post('/payments/momo/ipn', [PaymentController::class, 'momo'])->middleware('throttle:120,1');

Route::middleware(['auth', 'verified', 'throttle:60,1,business-actions'])->group(function () {
    Route::post('/workspace/business/{action}', [BusinessController::class, 'action']);
    Route::post('/api/v1/business/{action}', [BusinessController::class, 'action']);
    Route::get('/reservations/{id}/details', [BusinessController::class, 'edit'])->whereUuid('id');
    Route::post('/reservations/{id}/details', [BusinessController::class, 'saveEdit'])->whereUuid('id');
    Route::get('/api/v1/reservations/{id}/details', [BusinessController::class, 'edit'])->whereUuid('id');
    Route::post('/api/v1/reservations/{id}/details', [BusinessController::class, 'saveEdit'])->whereUuid('id');
    Route::post('/journeys/{id}/baggage', [BusinessController::class, 'baggage'])->whereUuid('id');
    Route::post('/api/v1/bookings/{id}/baggage', [BusinessController::class, 'baggage'])->whereUuid('id');
    Route::get('/workspace/passenger-revisions/{id}', [BusinessController::class, 'revision'])->whereUuid('id');
    Route::get('/manifests/{id}', [BusinessController::class, 'manifest'])->whereUuid('id');
    Route::get('/api/v1/manifests/{id}', [BusinessController::class, 'manifest'])->whereUuid('id');
    Route::get('/recovery-offers/{id}', [BusinessController::class, 'recoveryOffer'])->whereUuid('id');
    Route::post('/recovery-offers/{id}/exchange', [BusinessController::class, 'recoveryExchange'])->whereUuid('id');
    Route::post('/api/v1/recovery-offers/{id}/exchange', [BusinessController::class, 'recoveryExchange'])->whereUuid('id');
    Route::get('/api/v1/recovery-offers/{id}', [BusinessController::class, 'recoveryOffer'])->whereUuid('id');
});

Route::middleware(['auth', 'verified', 'throttle:60,1'])->group(function () {
    Route::get('/support/{id}', [WorkspaceController::class, 'conversation'])->whereNumber('id');
    Route::get('/api/v1/support-cases/{id}', [WorkspaceController::class, 'conversation'])->whereNumber('id');
});

Route::middleware(['auth', 'verified', 'throttle:60,1'])->group(function () {
    Route::get('/workspace/recovery/{id}', [WorkspaceController::class, 'recovery'])->whereUuid('id');
    Route::get('/api/v1/flight-changes/{id}', [WorkspaceController::class, 'recovery'])->whereUuid('id');
    Route::post('/api/v1/flight-changes', [WorkspaceController::class, 'dispatch'])->defaults('action', 'resource_propose');
});

Route::middleware(['auth', 'verified', 'throttle:60,1'])->group(function () {
    Route::get('/staff/passengers', [PassengerDeskController::class, 'index'])->middleware('role:airport_agent');
    Route::post('/staff/passengers/{id}/checkin', [PassengerDeskController::class, 'checkin'])->middleware('role:airport_agent')->whereUuid('id');
    Route::get('/journeys/{id}/ticket', [TravelDocumentController::class, 'show'])->whereUuid('id');
    Route::get('/journeys/{id}/boarding-pass', [TravelDocumentController::class, 'show'])->whereUuid('id')->defaults('kind', 'boarding-pass');
    Route::get('/admin/users', [AccountController::class, 'index'])->middleware('role:admin');
    Route::post('/admin/users', [AccountController::class, 'create'])->middleware('role:admin');
    Route::get('/admin/connections', [AccountController::class, 'connections'])->middleware('role:admin');
    Route::post('/admin/users/{id}/access', [AccountController::class, 'access'])->middleware('role:admin')->whereNumber('id');
});
