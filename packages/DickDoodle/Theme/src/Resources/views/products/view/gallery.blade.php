<v-product-gallery ref="gallery">
    <x-shop::shimmer.products.gallery />
</v-product-gallery>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-product-gallery-template"
    >
        <div class="dd-gallery">
            <button type="button" v-if="baseFile.type === 'image'" @click="isImageZooming = true" :aria-label="baseFile.alt">
                <img class="dd-gallery-image" :src="baseFile.path" :alt="baseFile.alt" @load="isMediaLoading = false" v-on:error="onMediaError">
            </button>
            <video v-else-if="baseFile.type === 'video'" class="dd-gallery-image" :src="baseFile.path" controls></video>
            <div class="dd-thumbnails" v-if="media.images.length + media.videos.length > 1">
                <button type="button" v-for="(item, index) in [...media.images, ...media.videos]" @click="change(item, index)" :aria-label="item.alt || baseFile.alt" :aria-pressed="activeIndex === index">
                    <img v-if="item.type !== 'videos'" :src="item.small_image_url" :alt="item.alt">
                    <span v-else>▶</span>
                </button>
            </div>
            
            <x-shop::image-zoomer
                ::attachments="attachments"
                ::is-image-zooming="isImageZooming"
                ::initial-index="`media_${activeIndex}`"
            />
        </div>
    </script>

    <script type="module">
        app.component('v-product-gallery', {
            template: '#v-product-gallery-template',

            data() {
                return {
                    isImageZooming: false,

                    isMediaLoading: true,

                    placeholderUrl: @js(bagisto_asset('images/large-product-placeholder.webp', 'shop')),

                    media: {
                        images: @json(product_image()->getGalleryImages($product)),

                        videos: @json(product_video()->getVideos($product)),
                    },

                    baseFile: {
                        type: 'image',

                        path: @js(bagisto_asset('images/large-product-placeholder.webp', 'shop')),

                        alt: @js($product->name)
                    },

                    activeIndex: 0,

                    containerOffset: 110,
                };
            },

            watch: {
                'media.images': {
                    deep: true,

                    handler(newImages, oldImages) {
                        let selectedImage = newImages?.[this.activeIndex];

                        if (JSON.stringify(newImages) !== JSON.stringify(oldImages) && selectedImage?.large_image_url) {
                            this.baseFile.path = selectedImage.large_image_url;

                            this.baseFile.alt = selectedImage.alt;
                        }
                    },
                },
            },
        
            mounted() {
                if (this.media.images.length) {

                    this.baseFile.type = 'image';

                    this.baseFile.path = this.media.images[0].large_image_url;

                    this.baseFile.alt = this.media.images[0].alt;
                } else if (this.media.videos.length) {

                    this.baseFile.type = 'video';

                    this.baseFile.path = this.media.videos[0].video_url;
                }
            },

            computed: {
                lengthOfMedia() {
                    if (this.media.images.length) {
                        return [...this.media.images, ...this.media.videos].length > 5;
                    }
                },

                attachments() {
                    return [...this.media.images, ...this.media.videos].map(media => ({
                        url: media.type === 'videos' ? media.video_url : media.original_image_url,

                        type: media.type === 'videos' ? 'video' : 'image',

                        alt: media.alt ?? @js($product->name),
                    }));
                },
            },

            methods: {
                isActiveMedia(index) {
                    return index === this.activeIndex;
                },
                
                onMediaLoad() {
                    this.isMediaLoading = false;
                },

                onMediaError(event) {
                    this.isMediaLoading = false;

                    if (event?.target && event.target.src !== this.placeholderUrl) {
                        event.target.src = this.placeholderUrl;
                    }
                },

                change(media, index) {
                    this.isMediaLoading = true;

                    if (media.type == 'videos') {
                        this.baseFile.type = 'video';

                        this.baseFile.path = media.video_url;

                        this.onMediaLoad();
                    } else {
                        this.baseFile.type = 'image';

                        this.baseFile.path = media.large_image_url;

                        this.baseFile.alt = media.alt;
                    }

                    this.activeIndex = index;
                },

                swipeTop() {
                    const container = this.$refs.swiperContainer;

                    container.scrollTop -= this.containerOffset;
                },

                swipeDown() {
                    const container = this.$refs.swiperContainer;

                    container.scrollTop += this.containerOffset;
                },
            },
        });
    </script>
@endpushOnce
