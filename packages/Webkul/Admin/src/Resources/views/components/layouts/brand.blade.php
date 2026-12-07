@if ($logo = core()->getConfigData('general.design.admin_logo.logo_image'))
    <img
        class="dd-admin-logo"
        src="{{ Storage::url($logo) }}"
        alt="{{ trans('studio::app.common.site-name') }}"
    >
@else
    <span class="dd-admin-wordmark">{{ trans('studio::app.common.site-name') }}</span>
@endif
