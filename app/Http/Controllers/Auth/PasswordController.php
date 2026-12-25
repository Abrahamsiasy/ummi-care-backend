<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\StaffService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function change(): View
    {
        return view('auth.change-password');
    }

    public function update(Request $request, StaffService $staff): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:10', 'confirmed'],
        ]);
        $staff->changePassword($request->user(), $data['password']);

        return redirect()->route('dashboard')->with('success', __('staff.password_changed'));
    }

    public function requestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function email(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);
        Password::sendResetLink($request->only('email'));

        return back()->with('success', __('staff.reset_link_sent'));
    }

    public function resetForm(string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => request('email')]);
    }

    public function reset(Request $request, StaffService $staff): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) use ($staff): void {
                $staff->changePassword($user, $password);
            },
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', __('staff.password_changed'))
            : back()->withErrors(['email' => __($status)]);
    }
}
