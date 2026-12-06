@props(['isActive' => false, 'position' => 'right', 'width' => '500px'])
<v-drawer {{ $attributes }} is-active="{{ $isActive }}" position="{{ $position }}" width="{{ $width }}">
    @isset($toggle)<template v-slot:toggle>{{ $toggle }}</template>@endisset
    @isset($header)<template v-slot:header="{ close }">{{ $header }}</template>@endisset
    @isset($content)<template v-slot:content>{{ $content }}</template>@endisset
    @isset($footer)<template v-slot:footer>{{ $footer }}</template>@endisset
</v-drawer>
@pushOnce('scripts')
    <script type="text/x-template" id="v-drawer-template">
        <div class="dd-drawer">
            <div @click="open"><slot name="toggle"></slot></div>
            <div class="dd-drawer-overlay" v-show="isOpen" @click.self="close">
                <section class="dd-drawer-window" :class="'dd-drawer-' + position" :style="{ '--drawer-width': width }" ref="panel" role="dialog" aria-modal="true" aria-label="{{ trans('studio::app.theme.dialog') }}" tabindex="-1" @keydown.esc.stop.prevent="close" @keydown.tab="trapFocus">
                    <header class="dd-window-title">
                        <div><slot name="header" :close="close"></slot></div>
                        <button type="button" class="dd-button" @click="close">{{ trans('studio::app.theme.close') }}</button>
                    </header>
                    <div class="dd-window-content"><slot name="content"></slot></div>
                    <footer class="dd-window-footer"><slot name="footer"></slot></footer>
                </section>
            </div>
        </div>
    </script>
    <script type="module">
        app.component('v-drawer', {
            template: '#v-drawer-template',
            props: ['isActive', 'position', 'width'],
            emits: ['open', 'close', 'toggle'],
            data() { return { isOpen: false, returnFocus: null, previousOverflow: '' }; },
            mounted() { if (this.isActive === true || this.isActive === '1') this.open(); },
            beforeUnmount() { if (this.isOpen) document.body.style.overflow = this.previousOverflow; },
            methods: {
                open(event) {
                    if (this.isOpen) return;
                    this.returnFocus = event?.target?.closest('button, a, [tabindex]') ?? document.activeElement;
                    this.previousOverflow = document.body.style.overflow;
                    this.isOpen = true;
                    document.body.style.overflow = 'hidden';
                    this.$nextTick(() => this.$refs.panel?.focus());
                    this.$emit('open', { isActive: true });
                },
                close() {
                    this.isOpen = false;
                    document.body.style.overflow = this.previousOverflow;
                    this.$nextTick(() => this.returnFocus?.focus());
                    this.$emit('close', { isActive: false });
                },
                toggle() {
                    this.isOpen ? this.close() : this.open();
                    this.$emit('toggle', { isActive: this.isOpen });
                },
                trapFocus(event) {
                    const items = [...this.$refs.panel.querySelectorAll('a[href], button, input, select, textarea, [tabindex="0"]')].filter(item => !item.disabled && item.getClientRects().length);
                    const first = items[0];
                    const last = items.at(-1);
                    if (!first) { event.preventDefault(); return; }
                    if (event.shiftKey && (document.activeElement === first || document.activeElement === this.$refs.panel)) { event.preventDefault(); last.focus(); }
                    else if (!event.shiftKey && (document.activeElement === last || document.activeElement === this.$refs.panel)) { event.preventDefault(); first.focus(); }
                },
            },
        });
    </script>
@endPushOnce
