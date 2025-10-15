<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class OtpController extends Controller
{
    public function show()
    {
        $user = auth()->user();

        // If OTP is already verified, redirect based on role
        if ($user->is_otp_verified) {
            return redirect()->route(match ($user->role) {
                'admin', 'super_admin', 'doctor', 'nurse' => 'admin.dashboard',
                'user', 'student' => 'user.dashboard',
                default => 'dashboard',
            });
        }

        // Otherwise, show the OTP form
        return view('auth.otp-verify');
    }

    public function verify(Request $request)
    {
        $request->validate(['otp' => 'required|numeric']);

        $user = auth()->user();

        if (
            $user->otp_code === $request->otp &&
            now()->lt($user->otp_expires_at)
        ) {
            $user->is_otp_verified = true;
            $user->otp_code = null;
            $user->otp_expires_at = null;
            $user->save();

            return redirect()->intended(match ($user->role) {
                'admin', 'super_admin', 'doctor', 'nurse' => route('admin.dashboard'),
                'user', 'student' => route('user.dashboard'),
                default => '/dashboard',
            });
        }

        return back()->withErrors(['otp' => 'Invalid or expired OTP']);
    }

    public function resend(Request $request)
    {
        $user = auth()->user();

        // Check cooldown from session (60s)
        $lastResend = session('last_otp_resend');
        if ($lastResend && now()->lt($lastResend->addSeconds(60))) {
            $wait = $lastResend->addSeconds(60)->diffInSeconds(now());
            return back()->withErrors(['otp' => "Please wait {$wait} seconds before resending OTP."]);
        }

        // Generate new OTP
        $otp = rand(100000, 999999);
        $user->otp_code = $otp;
        $user->otp_expires_at = now()->addMinutes(5); // 5 min expiry
        $user->save();

        // Save last resend time in session
        session(['last_otp_resend' => now()]);

        // Send OTP via email
        \Mail::raw("Your new OTP code is: {$otp}", function ($message) use ($user) {
            $message->to($user->email)
                    ->subject('Your OTP Code');
        });

        return back()
        ->with('status', 'A new OTP has been sent to your email.')
        ->with('cooldown', 60); 

    }



    public function cancel(Request $request)
    {
        $user = auth()->user();

        // Clear OTP-related fields
        $user->otp_code = null;
        $user->otp_expires_at = null;
        $user->is_otp_verified = false;
        $user->save();

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'OTP verification canceled. Please log in again.');
    }

}
