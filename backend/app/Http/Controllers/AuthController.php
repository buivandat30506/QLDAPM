<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày ghi nhận đóng góp: 06/11/2026.
 * Module: Dùng chung – Nền tảng/Tài khoản/Tích hợp.
 * Chức năng: Đăng ký, đăng nhập/đăng xuất, khôi phục mật khẩu và chỉnh hồ sơ.
 */

namespace App\Http\Controllers;

use App\Models\User;
use App\Modules\Shared\Audit;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends Controller
{
    // Kiểm tra dữ liệu đăng ký, tạo tài khoản hành khách và phát hành xác minh email.
    public function register(Request $r)
    {
        // Chuẩn hóa email trước khi kiểm tra để tránh tạo hai tài khoản có cùng địa chỉ đăng nhập.
        $r->merge(['email' => strtolower(trim((string) $r->input('email')))]);
        $data = $r->validate(['name' => 'required|string|max:100', 'email' => 'required|email|max:190|unique:users',
            'password' => ['required', 'confirmed', PasswordRule::min(10)], 'consent' => 'accepted']);
        $user = DB::transaction(function () use ($data) {
            $u = User::create(['name' => $data['name'], 'email' => strtolower($data['email']), 'password' => $data['password']]);
            $u->forceFill(['role' => 'passenger', 'consented_at' => now()])->save();
            Audit::record('auth.register', (string) $u->id, null, 'passenger', $u->id);

            return $u;
        });
        event(new Registered($user));
        Auth::login($user);
        $r->session()->regenerate();

        return $r->expectsJson() ? response()->json($user, 201) : redirect('/email/verify');
    }

    // Xác thực thông tin đăng nhập và khởi tạo lại phiên theo chính sách truy cập.
    public function login(Request $r)
    {
        $r->merge(['email' => strtolower(trim((string) $r->input('email')))]);
        $credentials = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt($credentials)) {
            return back()->withErrors(['email' => 'Email hoặc mật khẩu không đúng.'])->onlyInput('email');
        }
        if ($r->user()->disabled_at) {
            Auth::logout();

            return back()->withErrors(['email' => 'Email hoặc mật khẩu không đúng, hoặc tài khoản đã bị khóa.'])->onlyInput('email');
        }
        $r->session()->regenerate();
        Audit::record('auth.login', (string) $r->user()->id, null, 'success', $r->user()->id);

        return $r->expectsJson() ? response()->json($r->user()) : self::authenticatedLanding($r);
    }

    // Chọn trang đích sau đăng nhập, ưu tiên luồng đặt vé đang dở.
    public static function authenticatedLanding(Request $r): RedirectResponse
    {
        $intended = $r->session()->pull('url.intended', '');
        if ($r->user()->role !== 'passenger') {
            return redirect('/staff');
        }
        $path = parse_url($intended, PHP_URL_PATH) ?: '';
        if (! $r->user()->hasVerifiedEmail() && preg_match('~^/email/verify/\d+/[a-f0-9]{40}$~D', $path)) {
            $query = parse_url($intended, PHP_URL_QUERY);

            return redirect($path.($query ? '?'.$query : ''));
        }
        // Chỉ tiếp tục đơn đặt chỗ đang soạn, không dùng lượt truy cập cũ để thay trang chủ.
        if ($r->session()->has('trip_draft') && $path === '/trip/passengers') {
            $query = parse_url($intended, PHP_URL_QUERY);

            return redirect('/trip/passengers'.($query ? '?'.$query : ''));
        }

        return redirect('/home');
    }

    // Kết thúc xác thực và hủy/tạo lại các dữ liệu phiên cần thiết.
    public function logout(Request $r)
    {
        Audit::record('auth.logout', (string) $r->user()->id, 'session', null, $r->user()->id);
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/');
    }

    // Gửi hướng dẫn đặt lại mật khẩu mà không tiết lộ email có tồn tại hay không.
    public function forgot(Request $r)
    {
        $r->merge(['email' => strtolower(trim((string) $r->input('email')))]);
        $r->validate(['email' => 'required|email']);
        Password::sendResetLink($r->only('email'));

        return back()->with('message', 'Nếu email tồn tại, hướng dẫn đặt lại mật khẩu đã được gửi.');
    }

    // Xác thực token đặt lại mật khẩu và cập nhật mật khẩu theo kết quả broker.
    public function reset(Request $r)
    {
        $r->merge(['email' => strtolower(trim((string) $r->input('email')))]);
        $r->validate(['email' => 'required|email', 'token' => 'required', 'password' => ['required', 'confirmed', PasswordRule::min(10)]]);
        $status = Password::reset($r->only('email', 'password', 'password_confirmation', 'token'), function (User $u, string $password) {
            $u->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60), 'must_change_password' => false])->save();
            event(new PasswordReset($u));
        });

        return $status === Password::PASSWORD_RESET ? redirect('/login')->with('message', 'Đã đặt lại mật khẩu.') : back()->withErrors(['email' => 'Liên kết không hợp lệ hoặc hết hạn.']);
    }

    // Kiểm tra và cập nhật thông tin hồ sơ người dùng.
    public function profile(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:100']);
        $r->user()->update($d);
        Audit::record('profile.updated', (string) $r->user()->id, null, 'updated', $r->user()->id);

        return back()->with('message', 'Đã lưu hồ sơ.');
    }

    // Kiểm tra mật khẩu hiện tại và lưu mật khẩu mới.
    public function password(Request $r)
    {
        $d = $r->validate(['current_password' => 'required|current_password', 'password' => ['required', 'confirmed', PasswordRule::min(10)]]);
        $r->user()->forceFill(['password' => Hash::make($d['password']), 'remember_token' => Str::random(60), 'must_change_password' => false])->save();
        $r->session()->regenerate();

        return back()->with('message', 'Đã đổi mật khẩu.');
    }
}
