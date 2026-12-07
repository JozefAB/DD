<x-admin::layouts.anonymous>
    <x-slot:title>
        @lang('admin::app.users.sessions.title')
    </x-slot>

    <x-admin::layouts.auth-card>
        <x-slot:heading>
            @lang('admin::app.users.sessions.title')
        </x-slot>

        <x-admin::form :action="route('admin.session.store')">
            <div class="dd-admin-auth-fields">
                <x-admin::form.control-group>
                    <x-admin::form.control-group.label class="required">
                        @lang('admin::app.users.sessions.email')
                    </x-admin::form.control-group.label>

                    <x-admin::form.control-group.control
                        type="email"
                        id="email"
                        autocomplete="username"
                        name="email"
                        rules="required|email"
                        :label="trans('admin::app.users.sessions.email')"
                        :placeholder="trans('admin::app.users.sessions.email')"
                    />

                    <x-admin::form.control-group.error control-name="email" />
                </x-admin::form.control-group>

                <x-admin::form.control-group class="dd-admin-password relative w-full">
                    <x-admin::form.control-group.label class="required">
                        @lang('admin::app.users.sessions.password')
                    </x-admin::form.control-group.label>

                    <x-admin::form.control-group.control
                        type="password"
                        class="dd-admin-password-input"
                        id="password"
                        autocomplete="current-password"
                        name="password"
                        rules="required|min:6"
                        :label="trans('admin::app.users.sessions.password')"
                        :placeholder="trans('admin::app.users.sessions.password')"
                    />

                    <button
                        type="button"
                        class="dd-admin-password-toggle"
                        aria-label="{{ trans('shop::app.customers.login-form.show-password') }}"
                        aria-controls="password"
                        aria-pressed="false"
                        onclick="switchVisibility(this)"
                    >
                        <span class="icon-view" aria-hidden="true"></span>
                    </button>

                    <x-admin::form.control-group.error control-name="password" />
                </x-admin::form.control-group>
            </div>

            <div class="dd-admin-auth-actions">
                <a
                    class="dd-admin-auth-link"
                    href="{{ route('admin.forget_password.create') }}"
                >
                    @lang('admin::app.users.sessions.forget-password-link')
                </a>

                <button
                    type="submit"
                    class="primary-button"
                >
                    @lang('admin::app.users.sessions.submit-btn')
                </button>
            </div>
        </x-admin::form>
    </x-admin::layouts.auth-card>

    @push('scripts')
        <script>
            function switchVisibility(toggle) {
                const password = document.getElementById('password');
                const isVisible = password.type === 'password';

                password.type = isVisible ? 'text' : 'password';
                toggle.setAttribute('aria-pressed', String(isVisible));
                toggle.firstElementChild.classList.toggle('icon-view-close', isVisible);
            }
        </script>
    @endpush
</x-admin::layouts.anonymous>
