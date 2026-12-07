<main class="dd-admin-auth">
    <section class="dd-admin-auth-window" aria-labelledby="dd-admin-auth-title">
        <div class="dd-admin-auth-brand">
            <x-admin::layouts.brand />
        </div>

        <h1 id="dd-admin-auth-title" class="dd-admin-auth-title">{{ $heading }}</h1>

        {{ $slot }}
    </section>
</main>
