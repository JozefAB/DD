<x-admin::layouts.anonymous>
    <x-slot:title>
        @lang('admin::app.users.forget-password.create.page-title')
    </x-slot>

    <x-admin::layouts.auth-card>
        <x-slot:heading>
            @lang('admin::app.users.forget-password.create.title')
        </x-slot>

        <x-admin::form :action="route('admin.forget_password.store')">
            <div class="dd-admin-auth-fields">
                <x-admin::form.control-group>
                    <x-admin::form.control-group.label class="required">
                        @lang('admin::app.users.forget-password.create.email')
                    </x-admin::form.control-group.label>

                    <x-admin::form.control-group.control
                        type="email"
                        id="email"
                        name="email"
                        rules="required|email"
                        :value="old('email')"
                        :label="trans('admin::app.users.forget-password.create.email')"
                        :placeholder="trans('admin::app.users.forget-password.create.email')"
                    />

                    <x-admin::form.control-group.error control-name="email" />
                </x-admin::form.control-group>
            </div>

            <div class="dd-admin-auth-actions">
                <a
                    class="dd-admin-auth-link"
                    href="{{ route('admin.session.create') }}"
                >
                    @lang('admin::app.users.forget-password.create.sign-in-link')
                </a>

                <button type="submit" class="primary-button">
                    @lang('admin::app.users.forget-password.create.submit-btn')
                </button>
            </div>
        </x-admin::form>
    </x-admin::layouts.auth-card>
</x-admin::layouts.anonymous>
