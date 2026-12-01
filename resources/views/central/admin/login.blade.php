<x-layouts::auth :title="__('Admin login')">
    <form action="{{ route('admin.login.submit') }}" method="POST" class="flex flex-col space-y-6 mt-6">
        @csrf
        <flux:input id="email" label="Email" name="email" autocomplete="email" required autofocus placeholder="email@example.com" value="{{ old('email') }}" />

        <flux:input id="password" label="Password" name="password" autocomplete="new-password" type="password" required viewable placeholder="Password" />

        <div class="flex items-center space-x-4 justify-end">
            <flux:button id="login-button" type="submit" variant="primary">{{ __('Login') }}</flux:button>
        </div>
    </form>
</x-layouts::auth>
