<x-layouts::app type="header" :title="__('Landing')">
    <div class="text-center dark:text-white leading-loose">
        <h1 class="font-bold text-4xl">Awesome SaaS</h1>
        <p>This is a sample landing page. Of course, replace it completely.</p>
        <p>It's meant to guide you towards the onboarding flow &mdash; the registration feature and the login feature.</p>
    </div>

    <div class="flex justify-center mt-6">
        <flux:link :href="route('central.login')">
            <flux:button type="button" variant="primary">Login</flux:button>
        </flux:link>

        <flux:link :href="route('central.register')" class="ml-2">
            <flux:button type="button" variant="primary">Register</flux:button>
        </flux:link>
    </div>
</x-layouts::app>
