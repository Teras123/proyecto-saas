<x-layouts::auth :title="__('Sign in')">
    <form action="{{ route('central.login.submit') }}" method="POST" class="flex flex-col space-y-6 mt-6">
        @csrf
        <flux:input id="email" label="Email" name="email" autocomplete="email" required autofocus placeholder="email@example.com" />

        <div class="flex items-center space-x-4 justify-end">
            <flux:link class="text-sm" :href="route('central.register')">
                {{ __('Not registered yet?') }}
            </flux:link>

            <flux:button id="submit-button" type="submit" variant="primary">{{ __('Login') }}</flux:button>
        </div>
    </form>
</x-layouts::auth>
