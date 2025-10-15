<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TFA | Clinic</title>
</head>
<body>
    <x-guest-layout>
        {{-- OTP Verification Form --}}
        <div class="max-w-md mx-auto p-6">
            <h2 class="text-2xl font-semibold text-gray-800 mb-4 text-center">OTP Verification</h2>
            <p class="text-sm text-gray-600 mb-6 text-center">
                Please enter the one-time password (OTP) sent to your email.
            </p>

            {{-- Success / Status Message --}}
            @if (session('status'))
                <p class="mb-4 text-sm text-green-600 text-center">
                    {{ session('status') }}
                </p>
            @endif

            {{-- OTP Error Message --}}
            @error('otp')
                <div class="mb-4 p-3 text-sm text-red-700 bg-red-100 border border-red-300 rounded-lg text-center">
                    {{ $message }}
                </div>
            @enderror

            {{-- Verify OTP --}}
            <form method="POST" action="{{ route('otp.submit') }}">
                @csrf
                <div class="mb-4">
                    <label for="otp" class="block font-medium text-sm text-gray-700">Enter OTP</label>
                    <input type="text" name="otp"
                        class="mt-2 p-3 border rounded-lg w-full text-lg tracking-widest text-center border-gray-300 focus:ring-blue-500"
                        placeholder="6-digit code" required>
                </div>

                <button type="submit"
                    class="w-full bg-blue-600 text-white py-2.5 rounded-lg hover:bg-blue-700 transition font-medium">
                    Verify
                </button>
            </form>

            <div class="mt-4 text-center space-y-2">
                {{-- Resend OTP --}}
                <form method="POST" action="{{ route('otp.resend') }}" id="resend-form">
                    @csrf
                    <p class="text-sm text-gray-600">
                        Didn’t receive the OTP?
                        <button id="resend-btn" type="submit"
                            class="text-blue-600 font-medium hover:underline hover:text-blue-700 ml-1">
                            Resend OTP
                        </button>
                    </p>
                    <p id="countdown" class="text-xs text-gray-500 mt-1 hidden"></p>
                </form>

                {{-- Cancel --}}
                <form method="POST" action="{{ route('otp.cancel') }}">
                    @csrf
                    <p class="text-sm text-gray-600">
                        Want to stop?
                        <button type="submit"
                            class="text-blue-600 font-medium hover:underline hover:text-blue-700 ml-1">
                            Cancel
                        </button>
                    </p>
                </form>
            </div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const resendBtn = document.getElementById("resend-btn");
    const countdownEl = document.getElementById("countdown");
    const cooldownSeconds = 60; // cooldown duration
    let timer = null;

    // Restore countdown from localStorage if exists
    const expireTime = localStorage.getItem("otp_resend_expire");
    if (expireTime) {
        let remaining = Math.floor((expireTime - Date.now()) / 1000);
        if (remaining > 0) {
            startCountdown(remaining);
        } else {
            localStorage.removeItem("otp_resend_expire");
        }
    }

    // Handle resend click
    document.getElementById("resend-form").addEventListener("submit", function () {
        const expireAt = Date.now() + cooldownSeconds * 1000;
        localStorage.setItem("otp_resend_expire", expireAt);
        startCountdown(cooldownSeconds);
    });

    // Handle cancel click → clear countdown storage
    const cancelForm = document.querySelector("form[action='{{ route('otp.cancel') }}']");
    if (cancelForm) {
        cancelForm.addEventListener("submit", function () {
            localStorage.removeItem("otp_resend_expire");
            if (timer) clearInterval(timer);
        });
    }

    function startCountdown(timeLeft) {
        // disable button
        resendBtn.disabled = true;
        resendBtn.classList.add("opacity-50", "cursor-not-allowed");
        countdownEl.classList.remove("hidden");

        if (timer) clearInterval(timer); // reset if already running

        timer = setInterval(() => {
            timeLeft--;
            countdownEl.textContent = `Please wait ${timeLeft}s before resending...`;

            if (timeLeft <= 0) {
                clearInterval(timer);
                countdownEl.classList.add("hidden");
                resendBtn.disabled = false;
                resendBtn.classList.remove("opacity-50", "cursor-not-allowed");
                localStorage.removeItem("otp_resend_expire");
            }
        }, 1000);
    }
});
</script>

        </div>
    </x-guest-layout>
</body>
</html>
