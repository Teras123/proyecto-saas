# Multi-tenant SaaS boilerplate v2

## License information

- Your license includes access to this codebase for one portal.archte.ch user.
- You may share the codebase with your entire team.
- You may use the codebase for an unlimited number of projects.
- **YOU MAY NOT REPUBLISH ANY PARTS OF THE CODE PUBLICLY**. Your repo will get removed if we contact GitHub, so make sure you keep all repos private! You'll also have your access revoked on our Portal and will not receive any future updates.

# Basic information

The boilerplate is an application skeleton. This means that it's not a package, but instead, a project that you download and use to build your application.

Think of this as `laravel new`, except it comes with many more features you'd have to normally build yourself.

## Installation

- `cp .env.example .env`
- `composer install`
- `npm install`
- `npm run build`
- `php artisan key:generate`
- `touch database/database.sqlite`
- `php artisan migrate`
- Or in one line: `cp .env.example .env && composer install && npm install && npm run build && php artisan key:generate && touch database/database.sqlite && php artisan migrate`

If you're using an RLS-based setup, also:
- Run `php artisan tenants:rls`
- Call `DB::statement('CREATE DATABASE "YOUR_TESTING_DB"')` in tinker to create the **database for tests** (substitute "YOUR_TESTING_DB" for the `DB_DATABASE` env variable's value found in `phpunit.xml`)

> Note: With Postgres RLS, you can use the included `docker-compose.yml` file.
See the [Postgres RLS -> Docker](#docker) section for instructions.

For Stripe to work correctly:
- Grab your Stripe test keys: https://dashboard.stripe.com/dashboard and add them to `.env` (`STRIPE_KEY` and `STRIPE_SECRET`)
- Create two products in Stripe: https://dashboard.stripe.com/products and add their price ids to `.env` (`STRIPE_PRICE_STARTER` and `STRIPE_PRICE_PRO`). The plans are defined in `config/saas.php`.
- Set up the Stripe webhook, see the [Billing -> Stripe webhook](#stripe-webhook) section. **In production, `STRIPE_WEBHOOK_SECRET` must be set**.

Confirm everything works by running `php artisan test`.

To serve the app, just run `php artisan serve`. Make sure to visit on `localhost:8000` — not 127.0.0.1.

> Helpful note: `localhost` supports subdomains which works great for local development with `artisan serve`, however some browsers (looking at you Safari) don't seem to like localhost subdomains, so if you run into issues it's recommended to use Chrome or a proper setup with `.test` domains like [Laravel Herd](https://herd.laravel.com/).

You can create a central admin user using `php artisan app:create-admin`.

## AI guidelines

We generally discourage using AI to *set up* Tenancy for Laravel because it involves security-sensitive configuration work that you need to get right, so it's best done by hand even as LLMs get good at day-to-day development.

Luckily, since this boilerplate is already fully set up for you, it's a great starting point even for development that's heavily LLM driven.

To make that a smoother experience for you, we've curated the most important guidelines for Tenancy apps into `.ai/guidelines` based on common mistakes, things that are crucial to get right, and best practices for writing idiomatic code. The guidelines are universal for all Tenancy setups while remaining concise (~13,000 Claude tokens). With these guidelines, you should get better code and less context and token use due to agents not having to look through source code as much. If you'd like, you can trim the parts that talk about things you do not use (such as RLS in multi-database setups) but since the guidelines are fairly small that shouldn't be needed.

To set them up for your AI agents with Laravel Boost, follow the [Laravel Boost](https://laravel.com/framework/docs/boost) instructions:
```sh
composer require laravel/boost --dev # install the dependency
php artisan boost:install # this should include the Tenancy guidelines in your AGENTS.md/CLAUDE.md
# if the AGENTS file is outdated, run:
# php artisan boost:update
```

## The onboarding flow

When you visit the central domain, you can either register or login as a tenant. This doesn't use Laravel authentication — tenants aren't authenticable users in our setup. Instead, we use a more appropriate & simple implementation.

### Registration

The user enters his details:

- company name
- full name
- domain (or slug when using path identification)
- email
- password

We create a Tenant instance and store the data on the tenant temporarily. An owner user will
be created using the data. Next, we generate a route that takes the tenant to his home page and
impersonates the first user in the tenant's database (the owner).

While registering, we:

- create the tenant's database (unless you're using a single database setup)
- migrate the database
- create an owner user, with the credentials from the tenant (full name, email, password) -- this will be the first user in the database
- seed the database with three sample posts

This is all synchronous, no queue worker is necessary. This process can take a few seconds, so if you want
to speed it up, you can use the pending tenants feature to pre-create tenants. Registering will then effectively
just update the pre-created tenant (see the package docs for more information about pending tenants).

After the user registers, they will be taken to the tenant's app and logged in as the first user (= the owner of the tenant).

### Login

A user enters their email address. Based on the email, we find the correct tenant and redirect the user to the tenant's application's login screen with the email filled in.

Note that this only works with the **owner's** email address. Not *any* user's email address. We're not using resource syncing here -- we're only keeping track of the organization owners.

The intention is that regular users know they use "yourapp.theircompany.com" (or "theircompany.yourapp.com" if they don't set up their own domain).
They don't necessarily know about yourapp.com and therefore they don't log in there.

On the other hand, tenant *owners* are familiar with yourapp.com, it's where they signed up and "created their application", so the login feature
helps them find their domain using their email.

This somewhat relates to how your application's branding is set up, we cover this in [our book](https://portal.archte.ch/book).

## Project structure

The project is structured to distinguish between three separate contexts:
- **central**: Includes things like your public marketing page and tenant onboarding
- **admin**: Part of the central app but worth thinking of as a separate thing in some contexts.
  This includes the admin panel where *your staff* (not your customers) can log in and **manage tenants**.
- **tenant**: What tenants interact with. In their mind this is basically what your application is.
  Odds are, this is where the bulk of your code will be: it's where the actual business logic of your app
  goes. It's where you will build your app, it's what you will customize the most. In contrast, you may
  end up not changing the central/admin contexts very much -- the purpose of this boilerplate is to make
  all these things fully integrated for you and provide you with a decently feature-rich central app so
  you can focus on building your actual app in the tenant context.

It's worth spending a bit of time on the central/admin distinction. If you read the docs for the package
(Tenancy for Laravel), you will see that we only talk about the central and tenant app. And as mentioned
above, the admin context is very clearly *part of* the central app.

So why the distinction? We feel it provides slightly more descriptive vocabulary for communicating things
related to your application's structure. **Central** would refer to the *customer-facing* central app, and
**admin** would refer to the *"back office"* logic your staff uses for managing your customers.

There is some inconsistency in how we structure things, but we think it's a good trade-off.

Namely, *directories* are generally structured as: `{Tenant, Central, Central/Admin}`, with admin being contained
within central. On the other hand, routes follow a naming system of: `{tenant., central., admin.}`. It would be needlessly
verbose to type `central.admin...`.

We also sometimes talk about two different types of "admins" (see the *Authentication* section for more information).

To make things clear, we usually mean `App\Models\Central\Admin` by "admin" -- that's the only user class in the central app.
That's the user type you (and your staff) will be using to access the central admin panel to manage tenants.

In the tenant app, there is `App\Models\Tenant\User`, which *may* be an "admin of a tenant" -- the user that can access the
"admin panel" / settings screens of the tenant. But to make this distinction more clear, we typically refer to this user as
the owner. An owner is distinguished from a regular user by the fact that the owner is the *first* user in the tenant
(out of the box, this typically means the lowest id in the tenant, however **do not rely on that** and use the
`tenant()->isAdmin()` / `$user->isOwner()` methods instead since some DB engines can reorder rows in queries that are not
explicitly ordered).

So the term admin may refer to both central users and admins of tenants, but to make things more clear we prefer saying:
- **admin** for a central user of type `App\Models\Central\Admin`
- **user** for a regular tenant user (`App\Models\Tenant\User`)
- **owner** for a tenant user that is the first user (`App\Models\Tenant\User`) within their respective tenant, corresponds to the user that registered the tenant

### Controllers

Controllers follow this structure:
- `App\Http\Controllers\Central`
    - `App\Http\Controllers\Central\Admin`
- `App\Http\Controllers\Tenant`

We recommend sticking to it to keep a clean separation between code that operates in the central context and code
that operates in the tenant context (= in tenant-specific databases, or using tenant_id scoping in RLS setups).

### Routes

Central route names are prefixed with `central.` and tenant routes with `tenant.`.
Admin panel route names are prefixed with `admin.` even though the admin panel is in the
central app. Think of it as three contexts: central, tenant and admin. This is described
in more detail above in the *Project structure* section.

Again, sticking with this is recommended. The exception would be if your central app is very thin and your tenant app is very big,
then you can make your life a bit easier and just prefix central route names and keep tenant routes unprefixed.

#### Frontend route generation with Ziggy

Vue components use Ziggy's `route()` helper for generating route URLs.

**Route name prefixing (optional)**

In path identification setups, all tenant routes are prefixed with `tenant.`, meaning you'd
call e.g. `route('tenant.posts.index')` in Vue. This is the approach used throughout the
boilerplate: all route calls explicitly include the `tenant.` prefix.

> Note: Tenant routes also require the tenant parameter, but because Ziggy respects
> `URL::defaults()`, and `UrlGeneratorBootstrapper` adds the tenant parameter
> to `URL::defaults`, we don't have to think about passing it to the `route()` calls manually.

As an alternative to manual prefixing, path identification setups include an optional automatic
prefixing override (disabled by default). When enabled, the `window.route` `<script>` block in the blade
layout file (`app.blade.php`) prefixes the passed route name with `tenant.` when
`window.tenancyInitialized` is true (and the name isn't prefixed with `tenant.` already). With it
enabled, you can write `route('posts.index')` in your Vue components without thinking
about the prefix.

We keep the override disabled by default because using prefixes explicitly makes the intention
of the `route()` calls clear, and it's less 'magical'. The override is useful if you prefer not to
write `tenant.` on every `route()` call you add, or if you're using packages which do not allow
customizing `route()` calls in their Vue files. It can also be useful with universal routes,
since the route name will only be prefixed in tenant context.

To enable automatic `route()` prefixing, uncomment the `if (window.tenancyInitialized)` block in
the `app.blade.php` layout file. That's the only place you need to change. Because the custom `ZiggyVue`
plugin delegates to `window.route`, enabling it there enables prefixing in both `<script>` and
`<template>` tags. You can then drop the explicit `tenant.` prefixes from your `route()` calls.

For more information, see [Tenancy docs](https://v4.tenancyforlaravel.com/integrations/inertia/#frontend-route-generation).

### Views

This directory structure roughly applies to each setup:
- `central`
    - `central.*` - files used exclusively in the central app
    - `central.admin.*` - files used exclusively in the custom admin panel
- `tenant.*` - files used exclusively in the tenant app
- `components`
    - `components.central.*` - components used exclusively in the central app
    - `components.tenant.*` - components used exclusively in the tenant app
    - `components.*` - components used in both contexts + starter kit files
- `layouts.*`

### Models

Models follow a similar structure to controllers:
- `App\Models\Central\*`
- `App\Models\Tenant\*`

### Middleware

In domain identification setups, we're using the `InitializeTenancyByDomainOrSubdomain` middleware.
In path identification setups, we're using the `InitializeTenancyByPath` middleware.

### Tenancy setup

We use only one central domain. This is so that we can use named routes, generate domains from subdomains, and a few other things.
If you **really** need multiple central domains, you may change the implementation, but really consider if you need it.
Also note that in our implementation, we read the one central domain from the `APP_URL` environment variable
(e.g. if `APP_URL` is "https://saas.test", your central domain will be "saas.test").

Next, we use a seeder — `TenantDatabaseSeeder`. Feel free to disable seeding in the `TenantCreated` pipeline in `TenancyServiceProvider`.

Speaking of seeding and `TenancyServiceProvider`, there's also a job for creating the tenant owner: `CreateTenantAdmin` in that same pipeline.

To keep things simple, we *always* use the `central` connection. That way it can be hardcoded in things like validation rules.
Notably, this means that if you change `DB_CONNECTION` in `phpunit.xml` (as people commonly do), it will not actually change
the default/central connection, it will change the *definition* of that connection.

For illustration, the connection definitions in `config/database.php` are changed like this:
```php
'connections' => [
   'central' => [
       'sqlite' => [...]
       'mysql' => [...]
       'mariadb' => [...]
       'pgsql' => [...]
       'sqlsrv' => [...]
   ][env('DB_CONNECTION', 'sqlite')],

   // Place additional connection definitions here
],
```

## User interface

The boilerplate uses either Jetstream, or the Laravel starter kits that were introduced in 2025 (both Livewire and Vue versions).
Jetstream setups with teams have teams in the tenant apps.

Each page is designed to match the respective starter kit's UI style. But of course,
feel free to change things as you like. The point of this is to give you a starting point
from which you can work on your app.

### Starter kit layouts

Both Vue and Livewire starter kit setups have separate layouts for the central
and the tenant app. The "main" layout files are:
- `CentralLayout.vue`/`AppLayout.vue` with Vue (separate central x tenant layouts)
- `layouts/app.blade.php` with Livewire (a single file for both contexts)

You can choose which layout should be used by the main layout file(s) similarly
to how you'd do that in a base starter kit project:
- With Vue, the layouts (AppSidebar/AppHeader, CentralSidebar/CentralHeader) can be
configured by modifying the imports in the "main" layout files (e.g. in AppLayout, you can change AppHeaderLayout to AppSidebarLayout, same for CentralLayout).
- With Livewire, we use a single blade component (resources/views/layouts/app.blade.php) where you can configure the underlying layout `$type` ('header'/'sidebar') for the central and the tenant app by editing the variables in the @php block. The current context determines which layout is used.

## Custom admin panel

We offer a custom admin panel (accessible from the central app) inside which admins can
manage tenants. You can create tenants, update their details, or delete them.
You can also manage the tenant's domains (in domain identification setups) and billing
(address, credit, see the tenant's subscription status...).

Only admin users can use the admin panel. To create an admin, use the `php artisan app:create-admin` command.

## Filament admin panel

> This section only applies to setups with Filament.

The Filament admin panel is available in both the central app (for managing tenants) and the tenant app (for managing users and posts).

> Note: Even in Filament setups, our custom auth page is used. You can still use Filament's auth page (see the "Using Filament's login view" section).

To access the *central* Filament admin panel, navigate to the /admin/login page by clicking the "Admin login" button in the central landing page's navigation.
There, you'll need to enter your admin user's credentials. You can either use our custom `app:create-admin` command (preferred), or Filament's `filament:make-user`
(not recommended because of inaccurate terminal output on success, but effectively, they're the same -- more on that below).

**Tenant panel (path identification setups)**

> Note: This only applies for path identification setups. The TenantPanel override isn't
included in setups with domain identification.

Because we use routes prefixed with 'tenant.' in the tenant app, and the default
`Filament\Panel` doesn't know about that, it generates the route names without
the 'tenant.' prefix. This causes inconsistencies in the tenant admin panel, most notably,
the navlinks of visited resources are never displayed as active.

To address this issue, we override the default `Filament\Panel` with
`App\Filament\Tenant\Overrides\TenantPanel` in `TenantAdminPanelProvider`.
`TenantPanel` overrides the `generateRouteName()` method so that the generated
route names are prefixed with 'tenant.'.

**Route considerations**

In the central app, *outside of the admin panel*, you navigate to the admin panel via the
`admin.tenants.index` route (e.g. using the 'Tenants' button in the central app's
navigation). This route *redirects* you to the `filament.admin.resources.tenants.index` route
(= the Filament page that lists all records of the tenant resource in the central app).

We primarily use this redirect for better maintainability, so that we don't have to use
`filament.admin.resources.tenants.index` in Filament setups, and `admin.tenants.index` in
custom admin panel setups -- we use the `admin.tenants.index` route in all setups, for all
links that should get you to the central admin panel. Since this is kind of an internal thing, feel
free to change the `admin.tenants.index` links to use `filament.admin.resources.tenants.index` directly.

For similar reasons, we have the `admin.logout` route. We use that for logging out *outside of
the admin panel*, and for logout buttons in the admin panel, Filament uses its own logout route
(`filament.admin.auth.logout`).

The `admin.logout` route has the '/logout' URI. Normally, we'd use '/admin/logout',
but that would conflict with the `filament.admin.auth.logout` route that the admin panel
itself uses for logging out.

**Setting current panel using FilamentTestingBootstrapper**

When testing tenant resource pages, e.g. the Post index table using
`Livewire::test(ListPosts::class)`, you would get route generation exceptions
like 'Route \[filament.**admin**.resources.posts.index\] not defined.' Notice the 'admin' part
of the invalid route name: that's the ID of the central panel, not the tenant panel (which is
`tenant_admin` in our case). This shows that the central panel is used for generating the
route names instead of the tenant panel.

When a Filament table is rendered, the **current panel** (or the default one if the current one
isn't set) is used for generating the route base names e.g. for the edit/view links on each row
of the table (using `Resource::getRouteBaseName()`).

The current panel is `null` by default. Panel routes use the `panel:{panelId}` middleware which
sets the current panel to the panel of the visited route. But Filament pages are tested using
`Livewire::test()` which doesn't **visit** any panel route, therefore nothing sets the current panel
in tests.

`Filament::getCurrentOrDefaultPanel()` defaults to the first registered panel for which you
called `default()` in a panel provider. If your central `AdminPanelProvider` calls
`$panel->default()` (by default, it does), `Resource::getRouteBaseName()` will generate route
names for tenant resources as if they were central.

This problem is solved by `FilamentTestingBootstrapper` which makes tenant panel the current
panel while initializing tenancy.

### Filament's make-user command

As mentioned before, our custom `app:create-admin` is recommended for creating admin users.

The `filament:make-user` command will prompt you to select which panel you want to create the
admin user for. The central panel (`admin`), or the tenant panel (`tenant_admin`).

The `tenant_admin` option doesn't matter since
- if you go with this option, you'll get an exception because you're attempting to create a
user in the `users` table, which doesn't exist in the central context
- you'd need to run the command in the context of a specific tenant
- even if you managed to run this in tenant context and create a user using this command,
only the first user in the tenant database will be considered admin anyway
(see `User::canAccessPanel()`)

And with the `admin` option, you'll get incomplete output:
> Success! admin@admin.test may now log in at .

The login link won't get generated because the Filament login route doesn't exist -- the
`/admin/login` path is already occupied by our custom login route (we chose to use the custom
route to keep the authentication -- design and functionality -- consistent with the
Jetstream/starter kit auth), so Filament doesn't register its own login route (`filament.admin.auth.login`).

To use Filament's command for creating a user (though we don't think there's much reason), you
would need to bring back the Filament login route: see the section below for more details.

Specifically, follow all the steps in the following section except for the last step: instead of
just adding `->login()` to `AdminPanelProvider`, import `App\Http\Controllers\Central\Admin\AuthController`
and add `->login([AuthController::class, 'show'])`.

That way, our custom login page will still be used instead of the Filament one, but it will be registered
by Filament and the `filament:make-user` command will now work as expected.

(Though if you'd prefer using Filament's login screen then that's fine too and you can just follow the
following section exactly as it's written -- that will make the command also work.)

We don't use this setup by default due to the added complexity of slightly confusing route redirects
with the only direct benefit being that `filament:make-user` shows proper output when we already have
`app:create-admin`.

### Using Filament's login view

Instead of using Filament's auth route and page, we use a custom login route (`/admin/login`)
with a custom view (see previous section). If you prefer Filament's auth page, follow these steps:

Comment out or delete the `/admin/login` route that's currently in `routes/web.php`. Filament already
tries to register the `/admin/login` route; the one in `routes/web.php` conflicts with it, so unless you
delete the route, Filament won't properly register its own `/admin/login` route (named `filament.admin.auth.login`).

Instead of that route, add
- `Route::redirect('/admin/filament/login', '/admin/login')->name('login');` if you're using Livewire
- or `Route::get('/admin/filament/login', fn () => Inertia::location(route('filament.admin.auth.login')))->name('login');` if you're using Inertia.

> Note: The 'login' route is in a group that prefixes the route name with 'admin.', so the full route name should be 'admin.login'.

The `/admin/filament/login` *path* does not actually matter, the key here is to just create a route named `admin.login`
that takes the user to the login screen (in this case a redirect to the Filament login page on `/admin/login` = `filament.admin.auth.login`)
because we reference `admin.login` in many places throughout the boilerplate, so such a route needs to exist.

Then, in AdminPanelProvider, add `->login()` to the panel's configuration (in the `panel()` method).

This will make your app use Filament's login screen.

## Tenant admin panel

The tenant app has some "admin screens" that are available to the tenant owner.

In Filament-based setups, this is essentially a Filament-based admin panel with simple CRUD for
posts (which are included to demonstrate the data separation) and users.

In setups without Filament, these are handwritten pages for managing users.

Both types of setups also have access to the "settings pages" which are used to configure
the tenant, manage domains, set up billing, etc.

Owners can also delete posts of regular users. Owner users cannot be deleted.

## Domains

The Tenancy package provides us with a lightweight layer for identifying tenants using domains.

In this boilerplate, we took it a step further and implemented the following concepts:

### Primary domains

Each tenant has one primary domain. This domain is used for generating tenant routes.
You can use the following helper to generate tenant routes, with beautiful syntax:

```php
$tenant->route('tenant.home');

// Don't forget that you can use tenant() to get the current tenant
tenant()->route('tenant.home');
```

### Fallback domains

Each tenant can add any number of custom third-party domains. They can also make them primary.
But in case something goes wrong, we need a fallback domain on which the application
will be guaranteed to be accessible.

The fallback domain is a subdomain on your central domain.

**Note about frontend views using fallback domain props**

In some views/components (Blade files or Vue files) we use the fallback domain as a prop.

Sometimes, those props store just the *subdomain* portion (e.g. the `acme` in `acme.yourapp.com`)
and other times they store the *full hostname* (`acme.yourapp.com`). The two values are used for different purposes.

To cleanly differentiate between the two types of props, we follow this convention:
- `fallbackSubdomain` for just the subdomain portion (`acme`)
- `fallbackDomain` for the full hostname (`acme.yourapp.com`)

Remembering this can make it easier to understand some of the frontend components -- you can expect what the prop
contains based on the name. Some components use both of these props.

### Domain management

In the domain management part of the Application Settings page, you can:
- create new domains
- make domains primary
- change the fallback domain
- delete existing domains
- request or revoke SSL certificates for the domains (only if the hosting platform is configured, more details in a later section)

Primary domains or fallback domains **cannot** be removed. If you're visiting a fallback domain and change it, you'll be redirected to the new fallback domain.

This logic is handled in domain controllers (Admin\DomainController and Tenant\DomainController) in Vue setups and in Livewire components in Livewire setups.

Domain management logic is reusable. It's extracted to DomainManager + the domain controllers/components. The domain management works the same in the tenant
app (settings page) and the admin panel (in Jetstream, tenant edit page, in starter kit setups, the "Domains" subpage on the tenant edit page). Filament also
uses the DomainManager methods.

To customize domain management in Livewire setups, you can just update the tenant domain management components since the admin panel components extend them.

## SaaS config file

The `config/saas.php` file stores some config keys related to boilerplate functionality.
Currently, it stores the trial length, your subscription plans, your reserved domains,
and countries (used for billing).

The plans are stored as `price ID => display name`. Don't remove a price from the plans while subscriptions still use it,
e.g. when replacing it with a new price created in Stripe. First move those subscriptions to the new price using
[Cashier's `swap()`](https://laravel.com/framework/docs/13.x/billing#changing-prices), otherwise the app shows "Legacy plan (price ID)" instead of the plan name.

Feel free to add your own config keys to the file.

## Tenant app

The tenant part of the app contains a very slim sample app so that you can see the
data separation in action and get a sense of how the tenant app should be structured and tested.

Right now, the tenant app contains controllers, models, migrations, and views for a
very simple blog-type application. You can create posts, view an index of posts,
and view each post individually.

### Settings

Apart from the blog-type logic (and the Jetstream/starter kit features), there are also two setting screens.
You can navigate to them using the menu shown by clicking your profile on the top right corner of the screen.

On the user settings screen, any user can update their name, email, and password.

On the application settings screen, the owner can:

- change the application name
- manage the application's billing (note: in new starter kit-based setups, this is a separate subpage)
- manage the application's domains (in setups with domain identification, also note: in starter kits, this is a separate subpage)

## Authentication

We have two separate authenticable models. One for the central app and one for the tenant app.

In the central app, the `Admin` model is the authenticable user. In tenant app, it's `User`.

This brings the issue of "what model will `auth()->user()` return?". There are two solutions to this problem.

1. Switch the model used by the `web` auth guard using a bootstrapper.
2. Use separate auth guards. This is the cleaner solution in our opinion. It's what the boilerplate uses. If you go to `config/auth.php`, you'll see this:

    ```php
    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],

        'admin' => [
            'driver' => 'session',
            'provider' => 'admins',
        ],
    ```

    We have an `admin` auth guard for the central app. And a `web` auth guard for the tenant app. Lower in the same config file, you can see how the `users` and
    `admins` user providers are configured.

If you want to use authentication in central routes, be sure to specify the `admin` auth guard (`auth:admin` middleware).

Note: Tenant authentication routes are registered in a route group with a `tenant.` name prefix, so you should use `tenant.register`, not `register`.

### Passkeys (Livewire starter kit setups)

> Passkeys are only included in Livewire starter kit setups. If you're using any other setup,
you can skip this section.

Passkeys (WebAuthn) come from Fortify and are configured in `config/fortify.php` under `passkeys`.
Fortify passes those values to the `laravel/passkeys` package on boot, so they override any
published `config/passkeys.php`. Keep in mind that browsers only allow passkeys on HTTPS pages and on `localhost`
(including subdomains like `acme.localhost`), so e.g. a Herd site has to be secured with `herd secure`.

`App\Bootstrappers\PasskeysBootstrapper` sets the relying party ID and the allowed origins to the current
request's domain and origin, so `relying_party_id` and `allowed_origins` in `config/fortify.php` have no effect
in the tenant app. With path identification, it also makes logging in with a passkey redirect to the tenant
dashboard (Fortify's passkey config points to the central app). It also makes user handles tenant-specific,
so that with path identification, registering a passkey in one tenant doesn't replace the passkey of the user
with the same ID in another tenant. See the bootstrapper's docblock for more details.

Since passkeys are bound to a domain:
- With domain identification, a passkey created on one of the tenant's domains (e.g. its subdomain)
  can't be used on its other domains (e.g. its custom domain).
- With path identification, the browser also offers passkeys that the user created in other tenants,
  since all tenants share the central domain. Logging in with those fails.

## Testing

An important part of this boilerplate is the test suite.

There are two types of tests:

1. Central tests. These happen in your central app. They also may create tenants, but not necessarily.
2. Tenant tests. These happen PURELY in your tenant app. They don't make requests to the central app.

For central tests, it's simple. You write tests like you're used to. If you need to create a tenant in the tests, you may use `$this->createTenant()`
or the `CreateTenantAction` or create the model directly. Then you can `tenancy()->initialize($tenant)` if you need to.
Though keep in mind that you should probably `tenancy()->end()` too so that the test cleanup happens properly.

For tenant tests, we do some nice magic.

- We create a tenant and initialize tenancy
- We force the app URL to that tenant's URL (using `RootUrlBootstrapper`, configured in `TenancyServiceProvider`'s `overrideUrlInTenantContext()`)

The magical thing about forcing the URLs and hostnames is that you can use:

```php
$this->get('posts')->assertSee('foo');
```

**as if tenancy didn't exist at all!** You don't have to think about it for one second.

Normally, you'd have to make a request to `http://tenant.localhost/posts`. While that's fine once in a while, having to
think of that constantly would be annoying.

### Note about the testing setup

> This only applies in multi-database (non-RLS) setups.

The testing setup we use in this version of the boilerplate is extremely fast, though at a cost: it's more complicated than many common setups.

This means the setup can be a bit hard to understand and, more importantly, fragile in the sense that one wrongly implemented test can affect state that
persists across tests, making the whole testing setup behave strangely, with debugging being difficult.

For this reason, we highly recommend: running tests *often* as you're writing them, keeping them passing, and when you notice that the tests started failing,
try to isolate the problematic test by running *other* tests using `--filter` or individual test files/directories. That way you'll know which tests are
causing problems and you can debug them in isolation. It's important to note that a "bad test" can be passing when executed on its own, it can instead make
*tests executed AFTER it* fail by interfering with the "global state" that handles test preparation and cleanup in a multi-tenant environment.

The test suite also includes a few tests of the testing setup itself, in `tests/Feature/Boilerplate/Tenant/TestSetupTest.php`. Changes that
break the testing setup aren't always immediately apparent (e.g. data written in one test showing up in another), and these tests catch that.

Despite this quirk, we strongly believe the testing setup we've chosen for this boilerplate is the right choice for 99%+ of applications, as multi-tenant
tests can genuinely be extremely slow, especially on some machines and with some ways of writing tests, making development frustrating in the long term.

This is fundamentally a trade-off and we highly recommend following the advice above to get the most value out of the testing setup: test often, isolate tests
if you run into issues, and be aware of seemingly passing tests breaking the testing setup itself.

### Browser testing

The boilerplate includes Pest browser tests. They use the testing setup described above.

Central tests reside in `tests/Browser/Central` and tenant tests reside in
`tests/Browser/Tenant`. They run along with the other tests, including in parallel (`php artisan test -p`).

Browser tests are slower than the other tests. All of them are in the `browser` group, so you can exclude them from a test run
with `--exclude-group=browser`, or run only them with `--group=browser`.

You can write the browser tests as you're used to, but you should be aware of a few quirks.

#### Visit helpers

Instead of the Pest's stock `visit()` helper, central tests use `centralVisit()` and tenant tests
use `tenantVisit()`.

The helpers are used like the stock `visit()`, including chaining methods such as `->on()->mobile()`
or `->inDarkMode()`:
```php
// Central test
centralVisit('/admin/login')
    ->type('#email', 'admin@email.test')
    ->type('#password', 'password')
    ->click('#login-button')
    ->assertPathIs('/admin/tenants');

// Tenant test
tenantVisit('/posts/create')
    ->type('#title', 'Foobar post')
    ->type('#body', 'Body of foobar post.')
    ->click('#submit-button')
    // Redirected to the show post page
    ->assertPathIsNot('/posts/create')
    ->assertPathIs('/posts/*')
    ->assertSeeIn('#post-title', 'Foobar post')
    ->assertSeeIn('#post-body', 'Body of foobar post.');
```

Both use the stock `visit()` method with some context-specific additions
(e.g. set the host using `withHost()` -- it's `127.0.0.1` by default).
More on that below.

**Central visit**

In `centralVisit()`, the Host is set to the central domain. That's because central routes
are registered on the central domain specifically (in your `routes/web.php`,
you can see that all the routes are registered in the `Route::domain($centralDomain)` group),
and if we kept the default host, central routes would not be accessible by the tests since
they use `127.0.0.1` by default.

**Tenant visit**

In domain identification setups, `tenantVisit()` sets the Host to the primary domain of the
testing tenant to make the `visit()` method visit the app of the testing tenant.

In path identification setups, customizing Host is not necessary. `tenantVisit()` just prepends
the passed path with the testing tenant's slug.

`tenantVisit()` also logs in as the tenant's admin user. You can pass the `user` argument to log in as a different user.

#### Submitting forms

Tests submit forms by clicking the submit button. When a form has more than one test (e.g. a success
test and a validation error test), one of them presses Enter in a field instead (`->keys('#field', 'Enter')`),
so the form is tested with both ways of submitting it.

### Billing tests

Tests that test the Stripe integration are only executed when `STRIPE_KEY` is set. Use test mode keys, since these
tests create real Stripe customers, subscriptions and invoices.

Tests that need a Stripe customer create it explicitly, using `$this->createTenant(createStripeCustomer: true)` or
`tenant()->createOrGetStripeCustomer()`. Stripe customers created inside tests are tracked and deleted in `tearDown()`.

## Billing

Cashier Stripe is used for billing.

A user may configure billing on the "Application Settings" page/"Billing" subpage (depends on setup).

The user first needs to add a payment card, then they can select a subscription, and then they can download invoices.
They will be shown the upcoming payment along with the current state of their subscription.

By default, 14 days of trial are used. See the SaaS config section of this document.

The code related to billing is located in Livewire components included in the `tenant/settings/application`
view in the Livewire starter kit setup, or in the `tenant/settings/Billing.vue` page in Vue starter kit-based setups
(you'll be able to find the files in the other setups too, since they have a similar structure).
Another part is in the `CreateTenantAction` where we create the tenant as a Stripe customer.

The billing is relatively lightweight and even if you need to change most of the implementation
(e.g. migrate to Mollie or Paddle) it should be pretty straightforward.

One thing to keep in mind is that we made the `Tenant` model the Cashier customer in `TenancyServiceProvider`.

The tenant's email is also its Stripe customer's email, and the `Tenant` model updates it in Stripe when it changes
(including when the owner changes their email, which is synced to the tenant). Stripe rejects some emails that Laravel's
plain `email` validation rule accepts, such as `john@gmailcom`, so the forms that set the tenant's or the owner's email
use `email:strict`. If you add your own forms that set these emails, use `email:strict` in them too.

We realize that some apps using this boilerplate will not actually be SaaS apps with a standard billing
setup. You may be handling billing manually or not use it at all if you're building an internal app.

For this reason, we don't impose a heavy billing implementation. Tenants don't need to subscribe to a plan
during registration (that feature is optional and steps for adding it are documented near the bottom of this
document). The boilerplate just works even if you don't configure Stripe keys. That said, to remove billing
from your app, you can start by removing the `CheckSubscription` middleware from tenant routes. That way
an expiring trial will not affect a tenant. Then, you can simply remove routes and navigation links related
to billing pages. Whether you actually remove those pages, remove Cashier config, remove the `Billable` trait
from the tenant, uninstall Cashier and so on is up to you.

### Stripe webhook

Cashier keeps the local subscriptions in sync with Stripe using a webhook (see [Cashier docs](https://laravel.com/framework/docs/13.x/billing#handling-stripe-webhooks)).
Without it, the app never finds out about changes made in Stripe. For example, when a renewal payment fails,
the tenant would keep using the app without paying, and a payment confirmed on Cashier's payment page
wouldn't activate the subscription.

Cashier registers the webhook route (`/stripe/webhook`), so you only need to create the webhook in Stripe:
- In production, run `php artisan cashier:webhook`. It creates a webhook for your `APP_URL` with all the events
  Cashier handles. Then set `STRIPE_WEBHOOK_SECRET` in `.env` to the webhook's signing secret, which you'll find
  in the Stripe dashboard (Developers -> Webhooks).
- Locally, Stripe can't reach your app, so use the [Stripe CLI](https://docs.stripe.com/stripe-cli) to forward
  the events to it:
  ```
  stripe listen --forward-to localhost:8000/stripe/webhook --events customer.subscription.created,customer.subscription.updated,customer.subscription.deleted,customer.updated,customer.deleted,payment_method.automatically_updated,invoice.payment_action_required,invoice.payment_succeeded
  ```
  Then set `STRIPE_WEBHOOK_SECRET` in `.env` to the webhook signing secret it prints.

**`STRIPE_WEBHOOK_SECRET` must be set in production.** [Cashier only verifies that incoming webhooks come from Stripe
when the secret is set](https://laravel.com/framework/docs/13.x/billing#verifying-webhook-signatures).
Without it, Cashier processes any request sent to `/stripe/webhook`, so anyone who knows
a tenant's Stripe customer ID could, for example, activate the tenant's subscription without paying.
A wrong secret makes every webhook request fail with a 403, so locally, use the secret printed by
`stripe listen`, not the one from the dashboard.

### Failed payments and plan changes

A tenant whose subscription is past due (a renewal payment failed) or incomplete (the first payment was declined or
needs confirmation, e.g. 3D Secure) loses access to routes using the `CheckSubscription` middleware -- the owner is
redirected to the billing page, and other users see the "subscription expired" page.

While the subscription is past due or incomplete, choosing the current plan sends the owner to Cashier's payment page,
which the subscription banner also links to. The card used there isn't saved as the tenant's default payment method,
even if "Remember payment method" is ticked, so future payments still use the default card. That's why the banner also
tells the owner to update their payment method if their card was declined. Choosing a different plan shows an error
until the payment is completed, since the unpaid subscription still exists and we don't want the customer to pay for a
different plan than the one they owe for.

> Stripe tries to [update *expired* cards automatically](https://docs.stripe.com/payments/cards/overview#automatic-card-updates),
> so an expired card doesn't always mean a failed renewal.

How long a subscription stays past due depends on your Stripe settings ("Revenue recovery" -> "Retries" in the Stripe
dashboard). By default, Stripe considers a subscription active when its most recent invoice is settled, retries a failed
payment up to 8 times within 2 weeks, and cancels the subscription if all retries fail. Once it's canceled, the owner
can choose any plan, including the old one, and a new subscription is created. Stripe stops trying to collect the old
subscription's unpaid invoice, and the app doesn't require it to be paid. The boilerplate follows these defaults, so
check them in your account (older Stripe accounts may have different ones).

If you change these settings, you may need to adjust the billing integration:
- **Leaving the subscription past due when all retries fail:** the owner can't switch plans until they pay, however long
  that takes. The subscription also keeps renewing in the meantime, and Stripe charges each new renewal invoice about an
  hour after creating it. During that hour, there's no payment to complete yet, so the subscription banner doesn't link
  to the payment page, and choosing the current plan asks the owner to try again later.
- **Marking the subscription as unpaid when all retries fail:** Cashier doesn't consider unpaid subscriptions active, so
  choosing a plan would create a second subscription next to the unpaid one.

Plan changes use Cashier's `swap()` with Stripe's default proration. When both plans have the same billing interval, the
new plan applies immediately, but the price difference for the rest of the billing period is only charged at the next
renewal. So a customer who upgrades from a $10 plan to a $20 plan early in the billing period uses the $20 plan for
nearly all of it while having paid $10, and pays the remaining ~$10 at the next renewal. Canceling doesn't avoid this:
subscriptions are canceled at the end of the billing period, and Stripe charges the remaining difference in a final
invoice.

To charge the difference right away instead, use `swapAndInvoice()`. Switching between plans with different billing
intervals (e.g. monthly and yearly) is always charged right away, since it starts a new billing period. In both cases,
if the payment fails or needs confirmation, the subscription is still switched to the new plan, but it becomes past due,
so the tenant loses access until the owner completes the payment. The app sends them to the payment page for that.

### Billing management details

Billing management **in the tenant app** allows the owner to
- see their subscription status (the subscription banner)
- see their invoices and download them as PDF files (drafts aren't shown and can't be downloaded,
since they aren't final yet)
- update their billing address
- update their payment method
- manage their subscription plan (subscribe, update, cancel, resume)

**In the admin panel**, admins can
- see the tenant's subscription status
- update the tenant's billing address
- adjust the tenant's credit balance

The subscription status and billing address parts are the same in both contexts. The components and logic are reused,
following the same patterns as described in the domain management section.

### Credit balance

Admins can give tenants discounts (or the opposite) for their subscriptions in the form of credit.
Say, a tenant has a $10/monthly plan. An admin gives the tenant a $20 credit. The tenant will
effectively have two months of the plan for free.

If the admin gives tenant a debit, e.g. -$20, the tenant will need to pay extra $20 for
the next invoice.

To adjust a tenant's credit, visit the tenant's billing page in the admin panel. Then, simply
submit the credit/debit value into the Adjust credit input.

### Invoices

We use Stripe invoices because we store customer info (billing address etc) on Stripe, so that's the most straightforward way of generating invoices.

If you'd like to use the Cashier way of generating invoices, feel free to change this.

## Reused components

Some "application management" components (used in the tenant's Application Settings and the
central admin panel, in setups that don't use Filament) are used in both the tenant context
and the central context. We generally discourage making the tenant key (tenant ID) accessible
on the frontend (in the tenant context) or otherwise disclosing it to the tenant. For this
reason, the `tenantId` prop is nullable and in the tenant context the tenant is determined
using `tenant()` on the backend, while in the central context the tenant ID is passed directly.
This way the tenant ID won't be accessible to users that aren't your internal staff.

## Platform integrations

> Note: Platform integrations aren't included in single database (RLS) path identification
setups - there's simply no reason for including them there.

You can automate adding databases and domains to your hosting platform, as well as enable
requesting and revoking certificates via the application. Ploi and Laravel Forge are
integrated out of the box (Ploi is the platform used by default).

> Note: While adding a custom domain, there's a check in the validation where we verify if the custom domain actually
> points to your app -- `gethostbyname($value) === gethostbyname('tenancyipcheck.' . $centralDomain)` (see `app/Rules/ValidCustomDomain.php` for more details).
> In this check, `$centralDomain` is prefixed with 'tenancyipcheck.' because your central domain might be proxied through Cloudflare.
> Wildcard `*` subdomain records cannot be proxied by default, so we're using the subdomain prefix to get the actual server IP.
> If you would like to proxy `*` subdomains to hide your server's IP, you may need another solution for HTTPS certificate, such as [Cloudflare for SaaS](https://www.cloudflare.com/saas/).

### Ploi

> Note: If you haven't set up a Ploi site before, watch this video: [Deploying SaaS boilerplate to Ploi](https://www.youtube.com/watch?v=FUm5vnHnZNQ)

To make the Ploi integration work in your app, you can simply add your Ploi token, site
and server to `.env` (the `PLOI_*` environment variables).

**Production setup: subdomains**

Say your central domain is `acme.com`. You want to add an alias for `*.acme.com` in the site's aliases (Manage tab on the left).

Then, you want to open the SSL tab and create a certificate for both `acme.com` and `*.acme.com`:
```
acme.com,*.acme.com
```

You will need to use a supported DNS provider for the wildcard certificate. We recommend Cloudflare, it's free.
Though as mentioned above, you can only enable proxy for the domain itself (`@`) not `*` wildcard subdomains
which also need to point to your server in domain identification setups.

**Production setup: customer domains & tenant DB management**

Open your `.env` file and set the Ploi environment variables. You can read the server & site from the URL in your Ploi dashboard. In our case:
> /panel/servers/**9690**/sites/**19533**

So `PLOI_SERVER=9690` and `PLOI_SITE=19533`.

Your `PLOI_TOKEN` can be generated here: https://ploi.io/profile/api-keys

If you set this up, the integration will work as follows:
1. when you add a custom domain, Ploi will be listening to that domain on port 80
2. when you click *Request certificate*, Ploi will generate a certificate and start listening on 443 as well
3. when you click *Revoke certificate*, the previous step will be reversed

When customers add their own domains, you want them to add a `CNAME` or `ALIAS` record pointing at their fallback subdomain.

Ploi lets your app know that a certificate was issued or revoked by sending a request to the `/ploi/webhook/*` tenant routes.
These webhooks aren't authenticated -- secure them as you see fit.

**Database backups**

> Note: With Ploi, custom S3 providers (Hetzner, Cloudflare R2...) might not fully work for DB backups.
> Creating the backups works fine, but restoring them does not work (Ploi can't find the
> DB backup while restoring in our testing). AWS S3 works perfectly fine though.

To set up database backups, create a database backup configuration **in your Ploi's Profile tab**.
Then, copy the ID of this configuration (e.g. in https://ploi.io/profile/backup-configurations/**12345**/edit, 12345 is the DB backup config ID)
and use it in `.env` as a value for `PLOI_BACKUP_CONFIGURATION`.

Then, take a look at the Ploi section in `config/services.php`. The backup parameters will be used when creating a backup for a newly created tenant database.

If no backup configuration ID is provided, backups are not created. ("Backups" here is referring to a "backup setting" for a specific tenant database, rather
than the actual backed up data -- that's how this is structured in Ploi's dashboard.)

### Laravel Forge

For the Forge integration to work, set the `FORGE_*` variables in `.env` to match
your server's and site's details -- token, server ID, site ID and organization.

- `FORGE_TOKEN` - generate it in https://forge.laravel.com/profile/api
- `FORGE_SERVER` and `FORGE_SITE` - open up your Forge site and copy these from the "Details" section ("Server ID" and "Site ID")
- `FORGE_ORGANIZATION` - when you open up your Forge dashboard, the URL should look like this: https://forge.laravel.com/**foo-bar**. The **foo-bar** part is your organization's name
- `FORGE_CENTRAL_DATABASE_ID` (optional) - your central database's Forge ID, used for database backups (see **Databases and backups** below). If it's not set, the ID is fetched from Forge and cached for a day

Then, switch from Ploi to Forge:
- in `AppServiceProvider`, uncomment the `App\ForgeManager` import and the commented
`$this->app->bind(...)` line (you can also comment out the Ploi things in the provider now)
- in `bootstrap/app.php`, uncomment the `$schedule->command('forge:check-certificates')`
line (see the **Domains and SSL certificates** section)
- in `bootstrap/app.php`, uncomment the `$schedule->command('forge:sync-databases')`
line (see the **Databases and backups** section)

**Databases and backups**

> Note: If you're using the PostgreSQL schema manager, skip this section (and keep the
> `forge:sync-databases` schedule line commented out). Tenant "databases" are schemas inside
> your central database, and Forge's database list only tracks actual databases, so tenant
> databases will never get acknowledged. Nothing errors -- the sync requests just never find
> anything, tenants never get a `forge_database_id`, and the database delete listener never
> does anything -- but it's all useless requests. Instead of setting `FORGE_BACKUP_CONFIGURATION`,
> just create a backup configuration with your central database in the Forge UI -- its backups
> include all tenant schemas along with their data.

Since acknowledging databases on Forge is asynchronous, we need to poll for the IDs of
acknowledged databases and store them on tenants, so that we can use the DB IDs later
without sending additional requests. The `forge:sync-databases` does that: it stores the Forge
database ID in the tenant's `data->forge_database_id` column (works as `$tenant->forge_database_id`
thanks to our VirtualColumn package), and if `FORGE_BACKUP_CONFIGURATION` is set in your `.env`, it
updates your database backup config to include your central database and all synced tenant databases.

To set up database backups on the Forge side, first, you'll have to create a
database backup configuration on Forge. "Storage" -> "Backups" tab on your Forge server,
then click "Add backup configuration". You can create the configuration however you want --
you just have to select at least one database, otherwise, the config can't be created.
Since our Forge integration will update the database list, you can choose whichever you want,
it'll get overridden later. So think of this more like a "template" DB backup configuration --
our integration fills in the actual database list (your central database and your tenant DBs).

> Note: the backup configuration form has an "Include future databases" toggle, which might look
> like it makes this section unnecessary. It doesn't: it only covers databases created through Forge
> itself, not ones created directly via the database engine and synced into Forge afterward, which
> is how tenant databases always get there. You still need the integration code above to keep the
> database list up to date.

On the same page, ("Storage" -> "Backups"), you'll see the new backup configuration. Click
that config's menu, copy its ID and use it as the value for `FORGE_BACKUP_CONFIGURATION` in
your `.env`.

Now, make sure Forge's scheduler is running (optionally also the queue worker, if you want to
queue the `AddDatabaseToPlatform` job in `TenancyServiceProvider`, you can set `shouldBeQueued`
to `true`). With that, you're good to go, after a tenant gets created, its database will be added
to the backup config after it's acknowledged.

Note that the backup config always includes your **central database**, not just tenant databases.
Forge won't let a backup configuration be empty or delete a database that's the only one it
references, so keeping the central database in the list guarantees tenant databases (even the last
one) can always be removed cleanly when a tenant is deleted -- and your central data gets backed up
too, which you'd likely want anyway. If you'd prefer to back up your central and tenant databases with
separate configurations (e.g. different schedules), you'll need to keep some other database
permanently in the tenant backup config (see `ForgeManager::updateBackupConfiguration()`).

**Domains and SSL certificates**

Say your central domain is `acme.com`. You want to add `*.acme.com` in the Forge site's
"Domains" tab.

Then, you want to add a SSL certificate for `*.acme.com`. Lower in the Domains tab,
click the Add certificate button, select your preferred way of adding the certificate
(e.g. Let's Encrypt).

Next, in the Custom domain dropdown, select `*.acme.com`.
Certificates for domains starting with `*` require adding `CNAME` verification records in your
DNS provider's config (Forge will instruct you about this).
Once these verification records are set up properly, Forge will allow you to add the certificate.

Note that you won't need to always add the `CNAME` verification records. That's
only the case for certificates with the DNS-01 verification method. We recommend using
HTTP-01 for customer domains (which is the default in our Forge integration) --
you won't need any verification records that way. Of course, feel free to customize this
in ForgeManager's `requestCertificate()` method (search for "verification_method").

The domains are added to Forge with ["www_redirect_type"](https://forge.laravel.com/docs/sites/domains#www-redirect-types)
set to "none". You can also customize that in ForgeManager's `addDomain()` method (search for "www_redirect_type").

Similarly to how database IDs are stored on tenants, when a domain is added to Forge, the ID of
the created Forge domain record is stored in the domain's `forge_id` column. The other domain
and certificate methods in `ForgeManager` use the stored ID directly, so they don't have to
page through the site's domains on Forge just to look the ID up by name. Domains without a stored ID (e.g.
domains added before the boilerplate used the `forge_id`-storing approach) are looked up by
name once and the found ID is stored. If a stored ID turns out to be stale (the domain no
longer exists on Forge, e.g. because it was deleted manually), it gets cleared so the next
attempt falls back to the name lookup again.

> Note: `addDomain()` stores the `forge_id` with `updateQuietly()`, not `update()`. It runs inside
> the domain's `DomainCreated` event, before Eloquent syncs the model's "original" attributes, so a
> plain `update()` would trigger the `Domain::updating` "domains can't be renamed" guard. Writing an
> internal platform ID isn't a domain change made by the user, so bypassing the model events here is
> intentional.

The `forge_id` column is added by the `add_forge_id_to_domains_table` migration, which is
included in all domain identification setups regardless of the platform you use.

> Note: If you decide not to use Forge, the nullable `forge_id` column is simply unused, so
> keeping it is harmless. If you're certain you won't be using Forge, you can just delete the migration.

Unlike with Ploi which uses webhooks for certificate updates, you'll need to schedule
the `forge:check-certificates` command for your app to get updates about your pending
certificates (as mentioned in the "Databases and backups" section, make sure Forge's scheduler
is running) -- uncomment the `$schedule->command('forge:check-certificates')` line in
`bootstrap/app.php`. The command attempts to get info about the certificate status of all domains
with the `certificate_status` of 'pending' from Forge. If the certificate exists and its status
is 'installed', the domain's certificate status will be updated to 'issued'. If the
certificate doesn't exist, the certificate status will be updated to 'revoked'.

### Custom platforms

You can use another platform by creating a manager class that implements the `App\PlatformManager` interface.
Then, bind the custom manager to `PlatformManager` in `AppServiceProvider`.

You'll also likely want to add config keys to `config/services.php` for the platform's
token, etc. For more info, see the config file and the platform managers.

### Deploy script examples

In the deploy script examples, the commented-out lines are the ones most people
*probably* won't need.

`queue:restart`/`$RESTART_QUEUES` is commented out because by default, you don't have to run a
queue worker for the application to work (since the onboarding flow is synchronous).

The `tenants:rls` line is necessary if your setup uses Postgres RLS. It creates RLS
policies for the tables in your database. It also creates the RLS user if it doesn't exist yet.

Also, when using RLS, you can remove `tenants:migrate`.

**Ploi**

```sh
cd /home/ploi/your.site

php artisan down # enter maintenance mode

git pull origin main
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
php artisan optimize
php artisan migrate --force
php artisan tenants:migrate --force # remove when using RLS
# php artisan tenants:rls # uncomment when using RLS
# php artisan queue:restart

npm ci || npm install
npm run build

echo "" | sudo -S service php8.5-fpm reload

php artisan up # leave maintenance mode

echo "🚀 Application deployed!"
```

**Laravel Forge**

```sh
$CREATE_RELEASE()

cd $FORGE_RELEASE_DIRECTORY

$FORGE_COMPOSER install --no-dev --no-interaction --prefer-dist --optimize-autoloader
$FORGE_PHP artisan optimize
$FORGE_PHP artisan storage:link
$FORGE_PHP artisan migrate --force
$FORGE_PHP artisan tenants:migrate --force # remove when using RLS
# $FORGE_PHP artisan tenants:rls # uncomment when using RLS

npm ci || npm install
npm run build

$ACTIVATE_RELEASE()

# $RESTART_QUEUES()
```

## Jetstream

### Enabling additional Jetstream features

You can enable additional Jetstream features in the `config/jetstream.php` file.

### Auth guards

> Note: For related information, see the Authentication section above.

By default, most of the tenant routes use the `auth:sanctum` guard. This is just for consistency with vanilla Jetstream.
If you don't use any of the API functionality that Sanctum provides, you can just use `auth:web` instead.

**Sanctum guard considerations**

The 'sanctum' guard is a `RequestGuard`. The guard first attempts to authenticate the request using the guards configured in `config('sanctum.guard')`,
and if none of these guards are able to authenticate the request, Sanctum will use the bearer token.

When you send a request to a route with the `auth:sanctum` middleware, the Sanctum guard
becomes the current auth guard. This can cause issues with authentication because `RequestGuard`
doesn't have the `login()` method, e.g. in the tests:
```php
// Auth guard is 'web' (SessionGuard)
auth()->login($user1);

// This succeeds, but the auth guard becomes 'sanctum' (RequestGuard, lacks methods like login())
$this->post(route('tenant.posts.delete', ['post' => $post1]));

// Throws exception: 'Method Illuminate\Auth\RequestGuard::login does not exist.'
// You have to use $this->actingAs() instead of auth()->login().
auth()->login($user2);
```

So instead of `auth()->login()`, we use `$this->actingAs()` because that doesn't rely on the
auth guard having the `login()` method -- its effect is the same regardless of the guard.

As mentioned before, if you don't use any of the API functionality that Sanctum provides,
you can just use `auth:web`. That way, both `auth()->login()` and `$this->actingAs()`
will work.

### Jetstream's auth session middleware

The routes that use `auth:sanctum` also use the `config('jetstream.auth_session')`
middleware (by default, that's `Laravel\Jetstream\Http\Middleware\AuthenticateSession`)
for consistency with the default Jetstream setup.

However, `AuthenticateSession` causes issues with switching authenticated users.
The middleware stores the hashed password of the first authenticated user in the session
(`password_hash_sanctum` key), and when attempting to authenticate as another user,
their hashed password will be compared to the one stored in session. If the hashed passwords
differ, the middleware logs out the user and redirects to the login page.

That's why in some tests (e.g. in the `PostsTest` file), we use `session()->flush()` before
authenticating as another user to clear the session.

The same happens with impersonation. Impersonating a user while you're logged in to the tenant app
as a different user, or logging in as a different user after you stop impersonating, redirects to
the login page. The next login attempt works, because the middleware flushes the session when it
logs the user out.

> If you run into these issues with impersonation, you can avoid them by forgetting the
> `password_hash_sanctum` session key (`session()->forget('password_hash_sanctum')`) in `ImpersonationController`,
> at the start of `impersonate()` and after `UserImpersonation::stopImpersonating()` in `stopImpersonating()`.

## Postgres RLS

In setups using RLS, don't forget to run `php artisan tenants:rls` after adding or updating migrations to generate the RLS policies for the new or updated tables.

The RLS policies are forced, so to access RLS-scoped tables in the central context (e.g. the `sessions`
table), the central database user has to be a superuser or have the `BYPASSRLS` attribute. With a default
Postgres install (and the included `docker-compose.yml` -- more on that below), the central user is `postgres`,
which is a superuser. If your central user is neither (e.g. on Laravel Cloud), uncomment the
`CreateUserWithRLSPolicies::$forceRls = false;` line in `TenancyServiceProvider::boot()` and run
`php artisan tenants:rls --force`. Then RLS won't apply to the central user, since it owns the tables.

### Sessions

RLS setups use the `database` session driver. Since all tenants share a single database (and
therefore a single `sessions` table), that table is scoped by RLS.

Session scoping is set up as described in [the session scoping docs](https://v4.tenancyforlaravel.com/session-scoping/#database-session-driver-with-rls-single-database).

### Docker

The `docker-compose.yml` file makes it easy to spin up a Postgres server. You can just
1. Uncomment `DB_PORT` and `DB_PASSWORD` in your `.env` file
2. Start the Postgres server using `docker compose up -d`
3. Create the database using `php artisan migrate`
4. Create the RLS policies using `php artisan tenants:rls`
5. Call `DB::statement('CREATE DATABASE "YOUR_TESTING_DB"')` in tinker to create the **database for tests**
   (substitute "YOUR_TESTING_DB" for the `DB_DATABASE` env variable's value found in `phpunit.xml`)

### Jetstream migrations

Some Jetstream tables don't have real foreign key constraints (`user_id` column on `teams` table, `current_team_id` column on `users` table).
The RLS policies don't get properly created for all tenant tables.

Because of that, we give these columns comment constraints (e.g. `$table->foreignId('current_team_id')->nullable()->comment('rls teams.id')`)
The comment constraints allow the RLS policies to get generated correctly while preserving the default behavior.

## Upgrading

Unlike version 1, this boilerplate is not a single GitHub repository.

Instead, it's a generated codebase. Future versions may have _different changes in the same commits_ as past versions.

This is because there are simply too many possible setups for this boilerplate to be a single repository. Instead,
we maintain a project that generates these boilerplates.

For this reason, downloads are available as .zip files. This makes updating a little more complicated, though still
manageable.

For comparison: In version 1, you'd typically keep a git remote for the boilerplate repo in addition to your own project. That way
you could merge in changes from the boilerplate repo, or rebase on them. Conflicts were still possible, but you could
directly pull in changes from the boilerplate remote.

In version 2, there is no git remote you can use, however the process is ultimately not too different.

Here are some ways you can handle updates, based your on git workflow preferences:

> Please note these are *suggestions* rather than copypasteable instructions.
> Always handle updates with care.

### Applying a diff

(In the following examples I use simple diffs, but you can use patches if you prefer.)

Assuming the following directory structure:
```
- parent/
    - your_current_project/
    - new_version/
```

(`new_version` being an unzipped, newer version of the same boilerplate setup.)

```bash
# Check out the boilerplate tag in your project (this is just the last commit *before* your first commit)
(cd your_current_project && git checkout boilerplate)

# Remove the git history from the new version
rm -rf new_version/.git

# Copy the git history from your project into the new version
cp -R your_current_project/.git new_version/.git

# Now we're comparing the latest points in both versions of the boilerplate
# by using the new_version *code* but the your_current_project *history*

# Create a diff of the changes
(cd new_version && git diff) > changes.diff

cd your_current_project

# Checkout the development branch of your project
git checkout master

# Apply the changes
git apply changes.diff
```

It's recommended to preview and potentially clean up the diff before applying it.
You may encounter conflicts if the boilerplate code has been significantly changed
in your project.

### Rebasing

This approach is similar to the previous one, but instead of applying a diff *as a
new commit*, we rebase your changes on top of the new boilerplate code.

```bash
# Check out the boilerplate tag in your project
(cd your_current_project && git checkout boilerplate)

# Remove the git history from the new version
rm -rf new_version/.git

# Copy the git history from your project into the new version
cp -R your_current_project/.git new_version/.git

# Now we're comparing the latest points in both versions of the boilerplate
# by using the new_version *code* but the your_current_project *history*

# Create a diff of the changes
(cd new_version && git diff) > changes.diff

cd your_current_project

# Difference from the previous approach: we remain on the boilerplate tag
# Instead, we create a new branch based on that tag
git checkout -b boilerplate-update

# Apply the changes
git apply changes.diff

# Rebase master on the boilerplate-update branch
git checkout master
git rebase boilerplate-update
```

One more note: You don't need to use the `rm -rf .git` approach, there are other
ways to do these diffs but this is the simplest one, even if a bit hacky.

## Credit card details on tenant registration

By default, we let tenants register first and then collect payment information later. This section outlines
at a high level how to collect payment details (and select a subscription plan) on the registration page.

To achieve that:
- Initialize Stripe and add the Stripe card element
- Add an element for selecting a subscription plan
- Grab the credit card details from that element and create the payment method
- On the backend, save the tenant's payment method and the subscription plan

Note that the examples below are for Livewire setups. In Inertia setups, things may be a little different.

### RegisterTenantController

In `RegisterTenantController`'s `show()` method, pass `config('cashier.key')` and `config('saas.plans')` to the register view.
Then, in `submit()`, add validation for `paymentMethodId` and `subscriptionPlanId` fields.
After creating the tenant, update the payment method and create the subscription:
```diff
 public function show()
 {
     return view('central.register', [
         'centralDomain' => config('tenancy.identification.central_domains')[0],
+        'stripeKey' => config('cashier.key'),
+        'plans' => config('saas.plans'),
     ]);
 }

 public function submit(Request $request)
 {
     $data = $request->validate([
         // ...
+        'paymentMethodId' => 'required|string',
+        'subscriptionPlanId' => ['required', Rule::in(array_keys(config('saas.plans')))],
     ]);

     // ...
     $tenant = (new CreateTenantAction)($data, $domain);
+
+    $tenant->updateDefaultPaymentMethod($data['paymentMethodId']);
+
+    $this->setSubscriptionPlan($tenant, $data['subscriptionPlanId']);

     // Impersonate the admin user created by the CreateTenantAdmin job
     return redirect($tenant->impersonationUrl($tenant->getAdmin()->id, queryParameters: ['login_only' => 1]));
 }
+
+ protected function setSubscriptionPlan(Tenant $tenant, string $id): void
+ {
+     $subscription = $tenant->newSubscription('default', $id);
+
+     if (config('saas.trial_days') && $tenant->onGenericTrial()) {
+         $subscription->trialUntil($tenant->trial_ends_at);
+     }
+
+     $subscription->create($tenant->defaultPaymentMethod()->asStripePaymentMethod());
+ }
```

### The register view

In the register view, you'll need to include and initialize Stripe. In the form element, add a placeholder element for the credit card details
form, and an element for selecting the subscription plan (e.g. a radio button for each plan).

The register form will also need an ID, e.g. `id="register-form"`, so that using JS, you can add a 'submit' listener to the form,
and using the listener, create the payment method from the submitted credit card details:
```js
<script>
    const stripe = Stripe('{{ $stripeKey }}');
    const elements = stripe.elements();
    const cardElement = elements.create('card', options);
    cardElement.mount('#card-element');

    const form = document.getElementById('register-form');
    const cardHolderName = document.getElementById('card-holder-name');

    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const { paymentMethod, error } = await stripe.createPaymentMethod({
            type: 'card',
            card: cardElement,
            billing_details: {
                name: cardHolderName.value
            }
        });

        const hiddenInput = document.createElement('input');
        hiddenInput.setAttribute('type', 'hidden');
        hiddenInput.setAttribute('name', 'paymentMethodId');
        hiddenInput.setAttribute('value', paymentMethod.id);
        form.appendChild(hiddenInput);
        form.submit();
    });
</script>
```

This is a simplified version of the payment method form on the billing page (`resources/views/livewire/tenant/payment-method.blade.php`,
or the `PaymentMethod.vue` component in Inertia setups). For the parts left out here, such as loading Stripe.js,
styling the card element (`options`), or error handling, check that form and implement them the same way.

**Important:** Make sure you have your Stripe keys set in `.env` for Stripe to initialize properly.
