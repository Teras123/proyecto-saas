# Tenancy for Laravel v4 guidelines

These guidelines are for agents working in Laravel applications that use stancl/tenancy 4.x.

Note about memorized info: Tenancy v4 works similarly to v3, but v3 content is much more abundant online and therefore likely present in training data. Main differences include a much larger feature set in v4 and, importantly in this context, some classes being moved around (different namespaces) or renamed.

## Accessing source code and documentation

Use the code in `vendor/stancl/tenancy/src` as the authoritative source, many classes have very detailed docblocks on both the class and individual methods. If present, use the `tenancy-docs` skill to access and easily search v4 docs locally.

If the skill isn't available, you can access v4 docs at https://v4.tenancyforlaravel.com.

Separately, there's exclusive content for sponsors (also referred to as "sponsor docs") which aims to provide step-by-step, largely copypasteable guides for dealing with things that commonly come up in the context of apps using Tenancy. This covers things like complete onboarding flows, hosting platform integrations, performant testing setups, and some admin panel integrations. If the `tenancy-docs` skill is present, it can describe how to access these (they will also be installed locally if the user has access).

Finally, there's a first-party book called _Multi-Tenant Laravel in Production_. You will likely not have access to it unless the user has given you a path to it. You shouldn't try to access it in 99% of situations, but if you're running in circles trying to solve some complex Tenancy problem, you can consider fetching https://portal.archte.ch/book-previews/preview.pdf to read the Table of Contents in case that issue was addressed in the book and ask the user if they have access to this book.

Docs pages are referenced as "docs: `foo`", which the `tenancy-docs` skill will tell you how to access if present, otherwise that's `https://v4.tenancyforlaravel.com/foo`.

## Basics

If you read "see `tenancy.foo`", that typically references `config/tenancy.php`.

Basic terminology:
- Tenant: the Tenant model, often `App\Models\Tenant`, but can be named differently, see `tenancy.models.tenant`. This is the unit of separation within the package. Typically, tenants have their own users and similar data.
- Tenant key: usually the `id` of a tenant but not necessarily. It's analogous to Eloquent's `getKeyName()` / `getKey()`, we use `getTenantKeyName()` / `getTenantKey()` to allow using different keys than primary keys for interacting with Tenancy, bit like there's `getRouteKeyName()`. You should just use `id` if that's what's used in the code, the `getTenantKey()` methods are typically only used in Tenancy itself. This bullet point only serves to describe what is meant by a tenant key.
- Context: you can be in the central context (`tenant() === null`) or the tenant context (`tenant() !== null` -- context of a specific tenant). Based on that, things like the database connection, cache prefixes, and many other things (described below) can be adjusted.
- Setups: Tenancy is highly configurable so an app can use a multi-database multi-domain setup, with a specific database driver, or it can use single-database tenancy with path identification, or many other combinations of things. There's typically one setup that dominates the application clearly but sometimes you can see multiple identification methods used at the same time in one app. An app always uses a single database setup.

General guidelines:
- The idea behind Tenancy is that it's set up once and it scopes the application to tenants automatically, without any manual scoping code being needed. Therefore, most work in an application that uses Tenancy *doesn't have to write Tenancy-related code*, it's just regular Laravel code, but you should always be conscious of Tenancy. For any query, route, job, or side effect you write, you should be able to say which context it runs in, what keeps it scoped to that context, and what happens if the process later switches tenants. You don't need to dig into Tenancy docs or src for basic work -- understanding of the code and what these guidelines say should be sufficient -- but you should know when to confirm things in those sources when working on things that require more care, such as anything that touches context boundaries or is directly related to data scoping.
- Use idiomatic code, don't write overly low level code that tries to interact with *what Tenancy tries to abstract away* when it's not needed, makes future changes difficult, or otherwise only contributes complexity.
- These guidelines are universal for apps that use Tenancy, so some sections describe setups this app doesn't use. Those sections are background that helps you understand how Tenancy works, not something to act on here. The guidelines can mention how some things can be found, like "to find what identification approach the app uses, see ...". That doesn't mean you should act on that each conversation, only when it's relevant and something you need to know. Don't use up context with preemptive discovery when it's unnecessary.

## How Tenancy works

Tenancy automatically scopes Laravel features (DB, cache, filesystem, ...) to the "current tenant" when tenancy is initialized: `tenancy()->initialize($tenant)`. The `initialize()` method itself sets the current tenant `tenant()` and fires off some events that lead to *Tenancy Bootstrappers* being executed which are the classes that are responsible for actually scoping those components of Laravel (or sometimes components of third-party packages) to the current tenant.

`tenancy()->end()` is used to revert back to the central context.

## Identification

To know what `$tenant` to pass into `tenancy()->initialize()`, a tenant has to be identified. On requests, this is done using HTTP middleware, such as `InitializeTenancyByDomain`. Identification refers to this process of identifying a tenant from a request.

The following identification middleware exist:
- `InitializeTenancyByDomain`: looks up the request's hostname among tenant domains (the `domains` table, or the tenant's own `domain` column for tenant models implementing `SingleDomainTenant`).
- `InitializeTenancyBySubdomain`: for hostnames that are subdomains of a domain in `tenancy.identification.central_domains`, takes the first part (`acme.yourapp.com` -> `acme`) and looks that up among tenant domains.
- `InitializeTenancyByDomainOrSubdomain`: uses subdomain identification for subdomains of central domains and domain identification for any other hostname. Used when tenants can have both a subdomain and a custom domain.
- `InitializeTenancyByPath`: reads the `{tenant}` route parameter (the tenant key by default), so tenant routes have to be registered with that parameter. The parameter is removed before the controller runs.
- `InitializeTenancyByRequestData`: reads the tenant from the `X-Tenant` header, the `tenant` query parameter, or the `tenant` cookie, in that order (names configurable in `tenancy.identification.resolvers`). Typically used for APIs.
- `InitializeTenancyByOriginHeader`: works like `InitializeTenancyByDomainOrSubdomain`, but uses the domain from the `Origin` header, for frontends on tenant domains calling a shared API.

When no tenant is found, the middleware throws an exception (e.g. `TenantCouldNotBeIdentifiedOnDomainException`), unless the middleware class's static `$onFail` closure handles it differently. `PreventAccessFromUnwantedDomains` and `ScopeSessions` live in the same namespace and are usually applied alongside identification middleware, but they don't identify tenants.

Identification taking place in middleware means that by the time your controller action is reached, the app is already in tenant context.

Sometimes this simple middleware approach isn't enough though, depending on how the controller is structured, and services injected in the controller constructor could be initialized too early -- when the app is still in the central context. To deal with this situation, *early identification* may be used (docs: `early-identification`, the bottom line is that Tenancy is initialized earlier in the middleware stack). To determine if the app is using early identification, look for identification middleware in the HTTP Kernel middleware stack (nowadays that's typically in `bootstrap/app.php`). Alternatively identification middleware can be part of the `tenant` route flag middleware, more info below.

## Initialization

Most of the time you don't initialize tenancy yourself: identification middleware does it on requests, queued jobs dispatched in the tenant context run in that tenant's context (see Queued jobs), and commands using the `TenantAwareCommand` and `HasTenantOptions` traits run their `handle()` once for each tenant (all of them, or the ones passed with `--tenants`). `php artisan tenants:run` does the same for an existing command.

To access the current tenant:

```php
tenant();                  // the current tenant, or null in the central context
tenant('plan');            // an attribute of the current tenant
tenancy()->initialized;    // similar to tenant() !== null
```

To run code in a different context, use:

```php
$tenant->run(fn () => ...);                                // run code as a tenant
tenancy()->central(fn () => ...);                          // run code in the central context
tenancy()->runForMultiple($tenants, fn ($tenant) => ...);  // run code for each tenant
```

- These return to the previous context when the callback finishes. If the callback throws, `run()` and `runForMultiple()` still return to the previous context, but `central()` stays central.
- Prefer them over calling `initialize()` and `end()` manually. `end()` always reverts to the central context, not to the tenant that was active before.
- `runForMultiple(null, ...)` runs the callback for every tenant.
- Calling `initialize()` with the tenant that's already active doesn't run bootstrappers again. If you've changed the current tenant's attributes and the bootstrappers need to pick that up, call `tenancy()->reinitialize()`.
- Don't return Eloquent models (or collections) from `run()` and `runForMultiple()` callbacks. Model instances keep `$connection = 'tenant'` which can trigger exceptions when they're e.g. passed to a view and serialized via `toArray()` because model serialization logic can try to read the connection for some settings. Return arrays or scalars instead.

## Database setup

Tenancy supports three ways of separating tenant data:
- single-database tenancy using model traits (typically referred to as "single database"). Eloquent model traits apply global scopes to models related to tenants.
- multi-database tenancy. Each tenant has its own DB. Bootstrapper changes default connection to `tenant`. Scoping doesn't leak into code.
- single-database tenancy using PostgreSQL RLS (referred to as "RLS"). Ends up working very similarly to multi DB -- scoping moved from app layer to DB layer -- without needing a separate DB per tenant. Also uses a `tenant` connection that's scoped using RLS policies and a specific pgsql user. More complex machinery involved than in multi DB but simpler DB representation.

### Single-database

Models with a `tenant_id` column use the `BelongsToTenant` trait. Models that belong to those models (and therefore indirectly by one level to tenants) use `BelongsToPrimaryModel` and implement `getRelationshipToPrimaryModel()`. Models deeper than that aren't scoped: with `Tenant → Post → Comment → Vote`, `Vote::all()` returns every tenant's votes, so reach such models through a scoped parent or give them their own `tenant_id`.

The traits only add a global scope to Eloquent queries on those models, so:
- Raw `DB::` queries aren't scoped.
- Validation rules that query tables directly aren't scoped, so `Rule::unique('posts', 'slug')` checks every tenant's posts. Scope them with a `where` clause: `Rule::unique('posts', 'slug')->where('tenant_id', tenant()->getTenantKey())`. Alternatively, add the `HasScopedValidationRules` trait to the tenant model and use `tenant()->unique('posts', 'slug')` and `tenant()->exists(...)`, which add that `where` for you.
- A value that's unique per tenant needs a composite unique index, e.g. on `tenant_id` and `slug`.
- `BelongsToTenant` fills in `tenant_id` when a model is created in the tenant context. In the central context, set it yourself.
- `withoutTenancy()` removes the scope, for code that deliberately works across tenants.

### Multi-database

`DatabaseTenancyBootstrapper` creates a database connection named `tenant` and makes it the default connection. It's built from a *template connection*, an ordinary entry in `config/database.php` (the central connection unless configured otherwise), with the tenant's database name swapped in. Models and queries that name a different connection explicitly are unaffected.

- `tenant` is a reserved connection name, don't define a connection with that name yourself.
- Use the `CentralConnection` trait on models that always live in the central database. `TenantConnection` on tenant models makes using them outside the tenant context fail loudly, instead of quietly querying a central table with the same name.
- Refer to the central connection through `config('tenancy.database.central_connection')` rather than hardcoding its name unless there's a dedicated `central` connection (it's recommended to have one for convenience).
- Use separate model classes for central and tenant data when their schemas or behavior differ, e.g. a central `Admin` model and a tenant `User` model for their respective users.
- Tenant migrations go in `database/migrations/tenant/`, central migrations stay in `database/migrations/`. Migrations published by third-party packages need the same decision.
- Tenant commands such as `tenants:migrate` run for **all tenants** unless you pass `--tenants=<key>` (repeated, or an array in `Artisan::call()`) or `--skip-tenants=<key>`. Deploy scripts run `tenants:migrate` after the central `migrate`. The sponsor docs cover deploying to specific platforms (Ploi, Forge, Laravel Cloud).
- Don't write SQL that joins across tenant databases.

For keeping tenants down while they're migrated, see docs: `maintenance-mode`. For placing tenants on other database servers or giving each tenant its own database user, see docs: `customizing-databases` and `database-managers`.

#### Resource syncing

Resource syncing keeps copies of a record, usually a user, in the central database and in tenant databases, linked by a global ID (docs: `resource-syncing`). In an app that uses it:
- Syncing runs on Eloquent model events, so query builder writes (`User::where(...)->update()`, `insert()`, `upsert()`) and `saveQuietly()` leave the other copies stale.
- Save central synced models in the central context.

### RLS

`PostgresRLSBootstrapper` switches to a `tenant` connection that logs in as a restricted database role and sets a session variable to the current tenant's key. A policy on each scoped table hides rows that don't belong to that tenant. The central connection uses a privileged role that sees every row.

- Run `php artisan tenants:rls` after every schema change, locally and when deploying, even if the migration step failed. Policies and grants are generated from the current schema, so until the command runs, new or changed tables can be unscoped.
- RLS filters reads, but doesn't fill ownership columns on insert. Use `FillsCurrentTenant` on models, and a column default on tables written without Eloquent, such as `sessions`.
- Before setting up RLS, changing policies or roles, or writing a migration that alters or drops a column a policy depends on, read docs: `postgres-rls`.

## Determining what setup this application uses

When you need to know how the app is set up:
- Database setup: look at `tenancy.bootstrappers`. `DatabaseTenancyBootstrapper` means multi-database, `PostgresRLSBootstrapper` means RLS. If neither is enabled, the app is single-database, and you should check which models actually use the scoping traits rather than assume they all do.
- Identification: look at the middleware actually applied in `routes/tenant.php`, on other routes, and in `bootstrap/app.php`. `tenancy.identification.default_middleware` doesn't tell you what every route uses.
- What's scoped: look at the enabled bootstrappers and their settings in `config/tenancy.php`, e.g. which cache stores and disks they cover. Then check which stores, disks, ... the app actually uses, since anything the bootstrappers don't cover isn't scoped.

Tenancy is configured in three places:
- `config/tenancy.php`.
- Public static properties on package classes, set in `TenancyServiceProvider::boot()`. There are dozens, so search the package for `public static` before extending a class (or better yet, see the static property index on the `configuration` page of docs if available).
- The published `TenancyServiceProvider` itself which wires up the tenant lifecycle using events and can be a common place for configuring Tenancy-related logic.

## Tenants

The app's tenant model usually extends `Stancl\Tenancy\Database\Models\Tenant`.

- Any attribute without its own column is stored in the `data` JSON column (`VirtualColumn`), so tenant settings don't need a migration. To add a real column, write a migration *and* add the column to `getCustomColumns()` (keeping the parent's list), otherwise values will keep going into `data`.
- The tenant model has `$guarded = []`, so mass assignment can set the internal `tenancy_*` attributes that the package reads, e.g. `tenancy_db_host` or `tenancy_db_name`, which would point the tenant at another database. Never pass request data straight to the tenant model (`Tenant::create($request->all())`, or `$tenant->update()` with loose validation rules), build the attribute array from named, validated fields.
- Tenant keys are UUIDs by default and become part of database names. Never let user input choose a tenant key or database name: generate them in code, and keep user-editable slugs and domains in separate columns.
- Read and write the package's internal attributes with `getInternal('db_name')` and `setInternal()` instead of relying on how they're stored.

When a tenant is created, the `TenancyServiceProvider` runs a configurable job pipeline: by default create the database, migrate it, optionally seed it, then any jobs you add. (Actual code in this app may differ.)
- A retry starts again from the first job, so every job you add must be safe to run twice (no second invitation email, double charge, or repeated external API call).
- A job that returns `false` stops the pipeline, and the jobs after it don't run.

Deleting a tenant runs similar pipelines. They delete its domains and database by default, but the jobs that remove its files, `Jobs\RemoveStorageSymlinks` and then `Jobs\DeleteTenantStorage`, are commented out until you enable them. Since this cleanup (and resolver cache invalidation) runs from model events, change and delete tenants and domains through Eloquent models, one model at a time. `Tenant::query()->delete()` skips the events, so the tenants' databases, domains, and files are never cleaned up, use `Tenant::cursor()->each->delete()` or similar.

See docs: `event-system` for the pipelines, and docs: `pending-tenants` for keeping a pool of tenants created in advance so that signup doesn't wait for provisioning. For complete signup flows, see the sponsor docs pages `sponsors/synchronous-onboarding-flow` and `sponsors/queued-onboarding-flow`.

## Routing

The published `TenancyServiceProvider` loads `routes/tenant.php` after the app's other route files and gives its routes the `tenant` route flag. Identification middleware is applied inside that file, normally in one group together with `web`, `PreventAccessFromUnwantedDomains`, and `ScopeSessions`. New tenant routes go inside that group so that they get all of that middleware. Central routes stay in `routes/web.php` and `routes/api.php`. The app may have moved away from this default, so check its route files.

Route flags are middleware groups the package registers empty and uses as labels on routes:
- `tenant` and `central` mark tenant and central routes. If you see a `tenant` middleware group on a route, check if it's defined in the app codebase, since the developer may have put identification middleware into it. If the group is empty, it's just a route flag.
- `universal` routes run centrally when no tenant is identified and in the tenant context when one is.
- `clone` marks central routes that should get a tenant copy (see Path identification below).
- Routes without a flag use `tenancy.default_route_mode` (`RouteMode::CENTRAL` by default). This matters in apps that use early identification: with `RouteMode::TENANT`, an unflagged route is a tenant route, so give new routes the right flag.

If early identification is not used, there's no need to use route flags, they don't do anything. Respect whatever existing code does.

After changing domains, middleware, route names, or registration order, check `php artisan route:list`. Don't use route cache in development.

### Domain and subdomain identification

- Restrict central routes to the domains in `tenancy.identification.central_domains`. `PreventAccessFromUnwantedDomains` on tenant routes returns a 404 when a tenant route is requested on a central domain.
- Don't register routes per tenant (e.g. a `Route::domain()` group for each tenant's domain). Tenant routes are registered once, and identification finds the tenant on each request.
- For HTTPS certificates on customer-provided domains, see the sponsor docs pages `sponsors/customer-https-certificates-with-ploi` and `sponsors/laravel-forge-integration`.

### Path identification

Path identification (`/{tenant}/posts`) is the only identification method that changes how routes are registered, which affects route names, URL generation, and routes registered by third-party packages. All tenants also share one domain, and therefore one session cookie (see Authentication and sessions).
- `/posts` and `/{tenant}/posts` are separate routes, an optional `/{tenant?}` prefix doesn't work. Tenant routes go in `routes/tenant.php`. A central route that should also exist in tenants gets the `clone` flag (rather than `universal`), and `CloneRoutesAsTenant` registers a copy with the `{tenant}` prefix and the `tenant.` name prefix. The copy keeps the original's middleware.
- Controller actions don't declare a `$tenant` argument, since the first parameter is removed before the controller runs.
- `PathTenantResolver` in `tenancy.identification.resolvers` configures the route parameter name (`tenant`), the column tenants are looked up by (the tenant key by default, can be e.g. `slug` instead), the name prefix of tenant routes (`tenant.`), and extra columns allowed in route binding fields like `{tenant:slug}`.
- With `UrlGeneratorBootstrapper` enabled, the tenant parameter is filled in automatically, so `route('tenant.posts.index')` doesn't need it. `TenancyUrlGenerator::$overrides` (specific names) or `$prefixRouteNames` (all names) make central route names resolve to their tenant versions in the tenant context, which is how package code calling `route('foo')` gets URLs to tenant routes (`tenant.foo`) -- useful for third-party package integrations. With `$prefixRouteNames`, pass `['central' => true]` to get a central URL.
- Route name overrides don't reach JavaScript (Ziggy), so frontend code uses `tenant.` route names but can also automate this (see docs: `integrations/inertia`). Wayfinder is not supported currently.
- A third-party package's routes need cloning and their names overriding. docs: `integrations/livewire` is an example, and docs: `route-cloning` and `bootstrappers/url-generator` cover the setup.

### Authentication and sessions

Users live inside tenants: in each tenant's database in multi-database apps, or in a table with a `tenant_id` in single-database apps. Keep the tenant and user models separate even if each tenant has only one user.

- When the same person needs an account in several tenants, use resource syncing: a central user model synced to a user model in each of their tenants (docs: `resource-syncing`).
- Central users, such as admins of the central app or the central side of synced users, should be a separate model with its own auth guard, pinned to the central database using `CentralConnection`.
- Central login with a handoff into a tenant, and admin tools that log in as a tenant user, are usually built on the `UserImpersonation` feature (docs: `features/user-impersonation`, and the sponsor docs page `sponsors/central-sso-like-authentication`). The feature only issues and redeems tokens, so before issuing one, check that the user is allowed to log in as that tenant user, e.g. that the central user is attached to that tenant.

Laravel's session stores the logged-in user's ID, and in multi-database apps the same ID belongs to a different user in each tenant. If a session created in tenant A is used in tenant B, the visitor is logged in as B's user with that ID. Make sure the session store the app actually uses is scoped:
- `database` driver, multi-database: sessions are stored in each tenant's database. Also enable `DatabaseSessionBootstrapper` (after `DatabaseTenancyBootstrapper`). Without it, switching between tenants can fail, and if `SESSION_CONNECTION` is set, sessions aren't scoped at all, since that pins them to one connection.
- `database` driver, single-database: Laravel's session handler doesn't use Eloquent, so the traits don't scope it. Use a session driver that is scoped instead, typically the same store the app uses for cache (e.g. `redis` with `tenancy.cache.scope_sessions`).
- `database` driver, RLS: the `sessions` table needs a policy and an ownership column filled on insert, see docs: `session-scoping`.
- `redis`, `memcached`, `dynamodb`, `apc`: `CacheTenancyBootstrapper` with `tenancy.cache.scope_sessions`.
- `file`: `FilesystemTenancyBootstrapper` with `tenancy.filesystem.scope_sessions`.
- `cookie`: can't be scoped, use another driver.

The `ScopeSessions` middleware records the tenant key in the session and returns 403 when a session created in another tenant is used. With domain identification, that only happens when someone forges the session cookie. With path identification, all tenants share one session cookie, so if the session store isn't scoped, the 403 shows up as soon as a user switches tenants.

## Bootstrappers

Each bootstrapper enabled in `tenancy.bootstrappers` scopes one part of Laravel (or of a third-party package). Anything without a bootstrapper behaves the same in every context.
- Cache: `CacheTenancyBootstrapper` prefixes keys of the stores listed in `tenancy.cache.stores` (by default only the default store), so stores added later aren't covered. File caches are scoped by the filesystem bootstrapper, `database` caches by `DatabaseCacheBootstrapper`. Use `global_cache()` for values shared by all tenants. A prefix only changes key names, so `Cache::flush()` and `php artisan cache:clear` still empty a shared store such as Redis for every tenant.
- Redis: direct Redis calls (the `Redis` facade or an injected connection) are shared between tenants unless `RedisTenancyBootstrapper` is enabled and the connection is listed in `tenancy.redis.prefixed_connections`. It requires the phpredis extension.
- Logs are shared between tenants unless `LogChannelBootstrapper` is enabled.
- Broadcasting: read docs: `broadcasting` before any websocket work, since channel names, the authorization route, and the Echo client all have to agree.
- `TenantConfigBootstrapper`, `MailConfigBootstrapper`, and `BroadcastingConfigBootstrapper` copy tenant attributes into config. A tenant that lacks a mapped attribute keeps the central value, so a tenant without its own SMTP settings sends mail through the central mailer. Note that the maps go in opposite directions:

```php
TenantConfigBootstrapper::$storageToConfigMap   = ['tenant_attribute' => 'config.key'];
MailConfigBootstrapper::$credentialsMap         = ['config.key' => 'tenant_attribute'];
BroadcastingConfigBootstrapper::$credentialsMap = ['config.key' => 'tenant_attribute'];
```

### Making a service tenant-aware

Changing config, e.g. with `TenantConfigBootstrapper`, is only enough when code reads the config each time it needs a value. A service that reads a value once, e.g. in its constructor or on first use, and stores it keeps whatever was in effect at that point: the central value, or the value of the tenant that was active then, which sticks for every later tenant in the same process. The fix is to change the config and also discard or reconfigure the cached instance, which is what a custom bootstrapper does. `app()->forgetInstance()` only affects future resolution, so objects already holding the old instance, including facades that cached it, keep it. Before writing a bootstrapper, read "Writing custom bootstrappers" in docs: `bootstrappers`.

### Integrating a package

- Decide whether the package's data and features belong centrally, in tenants, or both, and place its migrations accordingly.
- Check whether its models pin a database connection, which context each route it registers needs (login, password reset, OAuth callbacks, Livewire's update route, uploads, broadcast authorization), whether its controllers use constructor injection, what it caches, how it generates URLs, and how its queued listeners behave.
- Use the first-party integrations where they exist (`Integrations\FortifyRouteBootstrapper`, `Integrations\ScoutPrefixBootstrapper`), and read the package's page under `integrations/` in the docs if it has one (Livewire, Inertia, Sanctum, Passport, and others do).
- The sponsor docs cover admin panels: `sponsors/filament-in-tenant-app`, `sponsors/universal-filament`, and `sponsors/universal-central-and-tenant-nova`.

## Filesystem

- In the tenant context, `storage_path()` points to the tenant's own directory (`storage/tenant<key>`) by default.
- Only disks listed in `tenancy.filesystem.disks` are scoped, and a `scoped` (Laravel feature) disk also needs its underlying disk listed.
- When `tenancy.filesystem.asset_helper_override` is on, `asset()` points to the tenant's files in the tenant context, so application assets need `global_asset()`, and Vite needs the `ViteBundler` feature.
- Authorize access to private tenant files. Anyone with the URL can access a file in a public location, even if its path is hard to guess. Tenant keys should be non-enumerable/randomly generated, but anything truly private still needs auth.

See docs: `bootstrappers/filesystem` for disk configuration, serving tenant files in the browser, and the asset helpers.

## Queued jobs

- `QueueTenancyBootstrapper` records the current tenant on jobs dispatched in the tenant context and initializes that tenant when the job runs. A job dispatched centrally runs centrally, even if it has a tenant ID property, unless it switches context itself.
- The queue's own storage must be reachable from every context: a `database` queue needs its `connection` set to the central connection, and a Redis queue needs a Redis connection that isn't prefixed per tenant (docs: `bootstrappers/queue` shows both).
- One worker process handles many tenants' jobs one after another, so don't assume a fresh application per tenant. Don't keep tenant-specific state in static properties or in services that no bootstrapper resets, and never register service providers or bindings conditionally per tenant: nothing undoes the registration when the tenant changes, so the next tenant inherits it. Tenant-specific behavior should be data (settings, feature flags) that code registered for every tenant reads at runtime.
- To dispatch a central job from the tenant context, send it to a queue connection whose config has `'central' => true`.
- Jobs, commands, and scheduled tasks have no request hostname, so URLs generated in them use `APP_URL`, the central domain, and e.g. a queued email links to the central app. To fix this, enable `RootUrlBootstrapper` and set `RootUrlBootstrapper::$rootUrlOverride` to a closure that returns the tenant's root URL; the published `TenancyServiceProvider` has a commented-out example. Don't assume a tenant's first `Domain` record is a complete hostname, with subdomain identification it may hold only the subdomain.

## Testing

The sponsor docs page `sponsors/frictionless-testing-setup` covers setting up tests for an app using Tenancy.

Never call `Event::fake()` without arguments. It disables the listeners that initialize tenancy and sync resources. Fake specific events instead, as in `Event::fake([OrderShipped::class])`.

HTTP tests share the test's container, so after a request to a tenant route the test stays in that tenant's context, unless `IdentificationMiddleware::$terminateTenancy` is enabled in tests.

## Helpers

```php
tenant(): ?Tenant                               // the current tenant, null in the central context
tenant(string $key): mixed                      // an attribute of the current tenant, e.g. tenant('plan')
tenancy(): Tenancy (singleton w/ tenancy state) // initialize(), end(), run(), central(), see Initialization
tenancy()->dropRLSPolicies(string $table): int  // in migrations: a column used by a policy can't be dropped before its policies. Only used in RLS setups.
global_cache(): mixed                           // like cache(), but shared by all tenants
global_asset(string $path): string              // like asset(), but never pointing to tenant files
tenant_asset(?string $path): string             // URL of a file in the current tenant's storage, see TenantAssetController (`bootstrappers/filesystem` docs)
tenant_route(string $domain, string $route, array $parameters = []): string  // route() URL on a given tenant domain, e.g. for links from the central app
```

## Commands

```
tenancy:install   tenants:list   tenants:run   tenant:tinker
tenants:migrate   tenants:rollback   tenants:migrate-fresh   tenants:seed   tenants:dump
tenants:rls   tenants:link   tenants:down   tenants:up
tenants:pending-create   tenants:pending-clear   tenants:purge-impersonation-tokens
```

All support `--help`, many of these commands have side effects so be careful when executing them.

## Diagnosing problems

These are the first things to check, but the cause may be elsewhere. Inspect the actual connection, context, and config before loosening any scoping.
- `Call to a member function prepare() on null`, or errors while serializing a model: a model left the context it was loaded in (see Initialization), or a session handler holds a purged connection.
- Central data appears in the tenant context: was tenancy initialized? Which connection does the model use? Is this query path scoped at all?
- Login doesn't stick, or switching tenants returns 403: the real session store and connection, `ScopeSessions` with an unscoped store, the guard, path vs domain identification.
- A config change has no effect, or tenant B uses tenant A's credentials: a service cached the value (see Making a service tenant-aware), or `initialize()` didn't re-run bootstrappers because that tenant was already active.
- `TenantIsPendingException` during identification: the tenant is pending, i.e. created in advance and not yet handed to a customer (`tenancy.pending.exclude_from_identification`).
- Emails or notifications link to the central domain: the URL was generated in a job or command (see Queued jobs).
- Tenant files appear centrally: the disk isn't in `tenancy.filesystem.disks`, or a `scoped` disk's base disk isn't.
- Jobs run for the wrong tenant, or for none: where the job was dispatched, whether the queue connection is central and unprefixed, and the worker setup.
- Missing required parameter for `{tenant}`: `UrlGeneratorBootstrapper` isn't enabled, or the URL was generated before tenancy was initialized.
- Central routes unreachable, or `route()` generates the wrong URL: domains, registration order, duplicate names, route flags, URL generator overrides (see docs: `routing` and related pages).
- `__PHP_Incomplete_Class` from the tenant resolver cache: Laravel's cache unserialization allowlist (`cache.serializable_classes`) must include the tenant model and its loaded relations, or allow caching all classes.
- `unrecognized configuration parameter "my.current_tenant"` (RLS): the query ran on a connection without the tenant variable, e.g. the central role lacks `BYPASSRLS` while RLS is forced, or the query used `tenant::read`/`tenant::write` or a reconnected PDO that uses the tenant connection but has no variable set.

## Names from older material

| Old or incorrect | Correct in v4 |
|---|---|
| `tenancy.central_domains`, `tenancy.tenant_model`, `tenancy.domain_model`, `tenancy.id_generator` | `tenancy.identification.central_domains`, `tenancy.models.tenant`, `tenancy.models.domain`, `tenancy.models.id_generator` |
| `PreventAccessFromCentralDomains` | `PreventAccessFromUnwantedDomains` |
| `Features\UniversalRoutes` | The `universal` route flag; there is no feature class |
| `Features\TenantConfig` | `Bootstrappers\TenantConfigBootstrapper` (the feature is deprecated) |
| `CacheTenancyBootstrapper` scoping by cache tags | It now scopes by key prefix; the tag-based version is `CacheTagsBootstrapper` |
| `TenantAssetsController` | `TenantAssetController` |
| `tenancy.filesystem.asset_helper_tenancy` | `tenancy.filesystem.asset_helper_override` |
| `Stancl\Tenancy\Contracts\TenantWithDatabase` | `Stancl\Tenancy\Database\Contracts\TenantWithDatabase` |
| `QueueTenancyBootstrapper::$forceRefresh` | No longer exists, the old behavior moved to `PersistentQueueTenancyBootstrapper` |
