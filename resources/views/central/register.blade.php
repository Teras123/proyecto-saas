<x-layouts::auth :title="__('Sign up')">
    <form action="{{ route('central.register.submit') }}" method="POST" class="flex flex-col space-y-6 mt-6">
        @csrf
        <flux:input id="company" label="Company" name="company" :value="old('company')" autocomplete="organization" required autofocus placeholder="Company" />
        <flux:input id="name" label="Full name" autocomplete="name" name="name" :value="old('name')" required :placeholder="__('Full name')" />
        <x-input-addon id="domain" label="Domain" addonText=".{{ $centralDomain }}" name="domain" :value="old('domain')" footerText="You'll be able to add a custom branded domain after you sign up." placeholder="subdomain" />
        <flux:input id="email" label="Email address" autocomplete="email" name="email" type="email" :value="old('email')" required placeholder="email@example.com" />
        <flux:input id="password" label="Password" autocomplete="new-password" name="password" type="password" required viewable placeholder="Password" />
        <flux:input id="password_confirmation" label="Confirm password" autocomplete="new-password" :value="old('password_confirmation', '')" name="password_confirmation" type="password" required viewable placeholder="Confirm password" />

        <div class="flex items-center space-x-4 justify-end">
            <flux:link class="text-sm" :href="route('central.login')">
                {{ __('Already registered?') }}
            </flux:link>

            <flux:button id="submit-button" type="submit" variant="primary">{{ __('Register') }}</flux:button>
        </div>
    </form>
</x-layouts::auth>
