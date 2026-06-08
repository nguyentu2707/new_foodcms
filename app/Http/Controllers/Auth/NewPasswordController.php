<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    /**
     * Hiển thị giao diện đặt lại mật khẩu.
     */
    public function create(Request $request): View
    {
        return view('auth.reset-password', ['request' => $request]);
    }

    /**
     * Xử lý yêu cầu thiết lập mật khẩu mới.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // Tại đây chúng tôi thử đặt lại mật khẩu của người dùng. Nếu thành công,
        // chúng tôi cập nhật mật khẩu mới trên đối tượng user và lưu lại vào
        // cơ sở dữ liệu. Ngược lại, chúng tôi trả về lỗi tương ứng.
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user) use ($request) {
                $user->forceFill([
                    'password' => Hash::make($request->password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        // Nếu mật khẩu được đặt lại thành công, chúng tôi sẽ chuyển hướng người dùng
        // trở lại trang đăng nhập với thông báo thành công. Nếu có lỗi, chúng tôi
        // chuyển hướng họ quay lại trang trước đó cùng thông báo lỗi.
        return $status == Password::PASSWORD_RESET
                    ? redirect()->route('login')->with('status', __($status))
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => __($status)]);
    }
}
