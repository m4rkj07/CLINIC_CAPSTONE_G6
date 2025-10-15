<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="{{ asset('logo/bcplogin.png') }}">
    <title>Login | Clinic</title>
</head>
<body>
    <x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex flex-col mt-4 w-full">
            <!-- Links -->
            <div class="mb-2 flex flex-col space-y-1">
                
                <a class="text-sm rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"  
                    href="{{ route('password.request') }}"
                    style="color: #1447e6 !important;">
                    {{ __('Forgot your password?') }}
                </a>
                
            </div>
        
            <!-- Login Button -->
            <div class="flex justify-end w-full">
                <x-primary-button class="w-auto px-6 py-2">
                    {{ __('Log in') }}
                </x-primary-button>
            </div>
        </div> 
    </form>
</x-guest-layout>

</body>
</html>