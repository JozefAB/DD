<x-admin::layouts.anonymous>
    <x-slot:title>
        @lang('admin::app.users.reset-password.title')
    </x-slot>

    <x-admin::layouts.auth-card>
        <x-slot:heading>
            @lang('admin::app.users.reset-password.title')
        </x-slot>

        <x-admin::form :action="route('admin.reset_password.store')">
            <x-admin::form.control-group.control
                type="hidden"
                name="token"
                :value="$token"
            />

            <div class="dd-admin-auth-fields">
                <x-admin::form.control-group>
                    <x-admin::form.control-group.label class="required">
                        @lang('admin::app.users.reset-password.email')
                    </x-admin::form.control-group.label>

                    <x-admin::form.control-group.control
                        type="email"
                        id="email"
                        name="email"
                        rules="required|email"
                        :label="trans('admin::app.users.reset-password.email')"
                        :placeholder="trans('admin::app.users.reset-password.email')"
                    />

                    <x-admin::form.control-group.error control-name="email" />
                </x-admin::form.control-group>

                <x-admin::form.control-group>
                    <x-admin::form.control-group.label class="required">
                        @lang('admin::app.users.reset-password.password')
                    </x-admin::form.control-group.label>

                    <x-admin::form.control-group.control
                        type="password"
                        id="password"
                        name="password"
                        rules="required|min:6"
                        :label="trans('admin::app.users.reset-password.password')"
                        :placeholder="trans('admin::app.users.reset-password.password')"
                        ref="password"
                    />

                    <x-admin::form.control-group.error control-name="password" />
                </x-admin::form.control-group>

                <x-admin::form.control-group>
                    <x-admin::form.control-group.label class="required">
                        @lang('admin::app.users.reset-password.confirm-password')
                    </x-admin::form.control-group.label>

                    <x-admin::form.control-group.control
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        rules="confirmed:@password"
                        :label="trans('admin::app.users.reset-password.confirm-password')"
                        :placeholder="trans('admin::app.users.reset-password.confirm-password')"
                        ref="password"
                    />

                    <x-admin::form.control-group.error control-name="password_confirmation" />
                </x-admin::form.control-group>
            </div>

            <div class="dd-admin-auth-actions">
                <a
                    class="dd-admin-auth-link"
                    href="{{ route('admin.session.create') }}"
                >
                    @lang('admin::app.users.reset-password.back-link-title')
                </a>

                <button type="submit" class="primary-button">
                    @lang('admin::app.users.reset-password.submit-btn')
                </button>
            </div>
        </x-admin::form>
    </x-admin::layouts.auth-card>
</x-admin::layouts.anonymous>
