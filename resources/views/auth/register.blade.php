<x-guest-layout>
    <form method="POST" action="{{ route('register') }}">
        @csrf

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Phone (WhatsApp) -->
        <div class="mt-4">
            <x-input-label for="phone" :value="__('رقم الواتساب (اختياري)')" />
            <x-text-input id="phone" class="block mt-1 w-full" type="tel" name="phone" :value="old('phone')" placeholder="07701234567" autocomplete="tel" dir="ltr" />
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>

        <!-- WhatsApp consent -->
        <div class="mt-4 flex items-start gap-3 rounded-xl border border-gray-200 p-3 dark:border-gray-700">
            <input id="whatsapp_opt_in" type="checkbox" name="whatsapp_opt_in" value="1" @checked(old('whatsapp_opt_in', true))
                   class="mt-1 rounded text-sheinPink focus:ring-sheinPink">
            <label for="whatsapp_opt_in" class="text-sm leading-6 text-gray-600 dark:text-gray-300">
                أوافق على تلقّي تحديثات الطلبات ورسالة الترحيب عبر واتساب. يمكنني إلغاء ذلك في أي وقت.
            </label>
        </div>
        <x-input-error :messages="$errors->get('whatsapp_opt_in')" class="mt-2" />

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <a class="underline text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 dark:focus:ring-offset-gray-800" href="{{ route('login') }}">
                {{ __('Already registered?') }}
            </a>

            <x-primary-button class="ms-4">
                {{ __('Register') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
