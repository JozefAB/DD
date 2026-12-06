<?php

namespace Database\Seeders;

use DickDoodle\Studio\Repositories\ArtworkRepository;
use DickDoodle\Studio\Repositories\JournalRepository;
use DickDoodle\Studio\Repositories\SettingRepository;
use DickDoodle\Studio\Repositories\TimelineRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Webkul\Attribute\Repositories\AttributeFamilyRepository;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\CMS\Repositories\PageRepository;
use Webkul\Core\Repositories\ChannelRepository;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Inventory\Repositories\InventorySourceRepository;
use Webkul\Product\Helpers\Indexers\Inventory as InventoryIndexer;
use Webkul\Product\Helpers\Indexers\Price as PriceIndexer;
use Webkul\Product\Repositories\ProductRepository;

class DickDoodleStudioSeeder extends Seeder
{
    /**
     * Create a new seeder instance.
     */
    public function __construct(
        protected AttributeRepository $attributes,
        protected AttributeFamilyRepository $families,
        protected ProductRepository $products,
        protected ArtworkRepository $artworks,
        protected TimelineRepository $timeline,
        protected JournalRepository $journal,
        protected SettingRepository $settings,
        protected ChannelRepository $channels,
        protected InventorySourceRepository $inventorySources,
        protected CoreConfigRepository $coreConfig,
        protected PageRepository $pages,
        protected InventoryIndexer $inventoryIndexer,
        protected PriceIndexer $priceIndexer,
    ) {}

    /**
     * Seed Richard Doodle catalogue and editorial demonstration content.
     */
    public function run(): void
    {
        Model::reguard();

        try {
            $this->configureChannel();
            $family = $this->artworkFamily();

            foreach ($this->works() as $work) {
                $this->seedWork($family->id, $work);
            }

            $this->inventoryIndexer->reindexFull();
            $this->priceIndexer->reindexFull();

            $this->seedEditorial();
            $this->configureCommerce();
            $this->seedPolicyPages();
            $this->settings->updateOrCreate(['key' => 'visitor_legacy_offset'], ['value' => '8471']);
            $this->settings->updateOrCreate(['key' => 'site_last_updated_at'], ['value' => '2026-08-17 20:42:00']);
        } finally {
            Model::unguard();
        }
    }

    /**
     * Configure tracked delivery and expose only credential-gated Stripe and PayPal.
     */
    protected function configureCommerce(): void
    {
        $this->coreConfig->create([
            'locale' => 'en',
            'channel' => 'default',
            'sales' => [
                'carriers' => [
                    'free' => ['active' => false],
                    'flatrate' => ['active' => false],
                    'dick_doodle_tracked' => [
                        'active' => true,
                        'title' => 'Tracked delivery',
                        'description' => 'Tracked and insured delivery; free within the United Kingdom.',
                        'europe_countries' => 'AT,BE,BG,HR,CY,CZ,DK,EE,FI,FR,DE,GR,HU,IE,IT,LV,LT,LU,MT,NL,PL,PT,RO,SK,SI,ES,SE,IS,LI,NO,CH',
                        'europe_rate' => '15.00',
                        'world_rate' => '25.00',
                    ],
                ],
                'payment_methods' => [
                    'stripe' => ['active' => false, 'sandbox' => true, 'sort' => 1],
                    'paypal_smart_button' => [
                        'active' => false,
                        'sandbox' => config('studio.paypal.sandbox'),
                        'client_id' => (string) config('studio.paypal.client_id'),
                        'client_secret' => (string) config('studio.paypal.client_secret'),
                        'accepted_currencies' => 'GBP',
                        'sort' => 2,
                    ],
                    'paypal_standard' => ['active' => false],
                    'cashondelivery' => ['active' => false],
                    'moneytransfer' => ['active' => false],
                    'razorpay' => ['active' => false],
                    'payu' => ['active' => false],
                    'phonepe' => ['active' => false],
                    'payglocal' => ['active' => false],
                ],
            ],
        ]);
    }

    /**
     * Seed editable legal and service placeholders in Bagisto CMS.
     */
    protected function seedPolicyPages(): void
    {
        $channelId = $this->channels->findOneByField('code', 'default')->id;
        $pages = [
            'privacy' => ['Privacy', '<h1>Privacy</h1><p>We use order details to fulfil purchases, ownership claims and certificates. Visitor statistics store a one-way session digest, not a raw IP address. Replace this placeholder with the owner-approved policy before launch.</p>'],
            'cookies' => ['Cookies', '<h1>Cookies</h1><p>The shop uses essential session and basket cookies. No third-party marketing tracker is installed. Replace this placeholder with the owner-approved notice before launch.</p>'],
            'delivery' => ['Delivery', '<h1>Delivery</h1><p>UK orders use free tracked delivery. International prices are calculated by zone. Confirm dispatch targets and exclusions before launch.</p>'],
            'returns' => ['Returns', '<h1>Returns</h1><p>Contact Richard before returning an original. Add the owner-approved cancellation, damage and return terms before launch.</p>'],
            'authenticity' => ['Authenticity', '<h1>Authenticity</h1><p>Each original is signed, dated and numbered and includes a physically signed certificate. Verified owners also receive a private digital certificate.</p>'],
            'contact' => ['Contact Richard', '<h1>Contact Richard</h1><p>Add the owner-approved correspondence address and monitored contact details before launch.</p>'],
        ];

        foreach ($pages as $slug => [$title, $content]) {
            $data = [
                'page_title' => $title,
                'url_key' => $slug,
                'html_content' => '<div class="static-container">'.$content.'</div>',
                'meta_title' => $title.' — Richard Doodle',
                'meta_description' => $title.' information for the Richard Doodle shop.',
                'meta_keywords' => strtolower($title),
                'channels' => [$channelId],
                'locale' => 'en',
            ];
            $page = $this->pages->findByUrlKey($slug);

            $page
                ? $this->pages->update(['en' => $data, 'channels' => [$channelId], 'locale' => 'en'], $page->id)
                : $this->pages->create($data);
        }
    }

    /**
     * Configure the default channel for the project theme and GBP.
     */
    protected function configureChannel(): void
    {
        $channel = $this->channels->findOneByField('code', 'default');
        $homeSeo = [
            'meta_title' => 'Richard Doodle — Original Drawings',
            'meta_description' => 'Original signed, dated and numbered drawings by Richard Doodle.',
            'meta_keywords' => 'Richard Doodle, original drawings, British outsider art',
        ];
        $logoPath = 'channel/dick-doodle-logo.svg';

        Storage::disk('public')->put(
            $logoPath,
            file_get_contents(base_path('packages/DickDoodle/Theme/src/Resources/assets/images/dick-doodle-logo.svg')),
        );

        $channel->update([
            'theme' => 'dick-doodle',
            'base_currency_id' => $channel->currencies->firstWhere('code', 'GBP')?->id ?? $channel->base_currency_id,
        ]);
        $channel->forceFill(['logo' => $logoPath])->save();

        $translation = $channel->translateOrNew('en');
        $translation->fill([
            'name' => 'Richard Doodle',
            'description' => 'Original drawings, packed and posted by Richard.',
            'home_seo' => $homeSeo,
            'logo_alt' => 'Richard Doodle',
        ]);
        $translation->save();
    }

    /**
     * Create or return the structured original-artwork attribute family.
     */
    protected function artworkFamily(): object
    {
        if ($family = $this->families->findOneByField('code', 'original_artwork')) {
            return $family;
        }

        $definitions = [
            ['archive_number', 'Archive number', 'text', true],
            ['artwork_medium', 'Medium', 'text', false],
            ['artwork_dimensions', 'Dimensions', 'text', false],
            ['completion_date', 'Completion date', 'date', false],
            ['is_original_work', 'Original work', 'boolean', false],
            ['is_signed', 'Signed', 'boolean', false],
            ['is_dated', 'Dated', 'boolean', false],
            ['is_numbered', 'Numbered', 'boolean', false],
            ['certificate_status', 'Certificate status', 'text', false],
            ['public_artwork_photograph', 'Public artwork photograph', 'image', false],
            ['private_print_production_asset', 'Private print-production asset', 'file', false],
        ];

        foreach ($definitions as [$code, $name, $type, $unique]) {
            if ($this->attributes->findOneByField('code', $code)) {
                continue;
            }

            $this->attributes->create([
                'code' => $code,
                'admin_name' => $name,
                'type' => $type,
                'position' => 100,
                'is_required' => in_array($code, ['archive_number', 'artwork_medium', 'artwork_dimensions', 'completion_date'], true),
                'is_unique' => $unique,
                'value_per_locale' => false,
                'value_per_channel' => false,
                'is_filterable' => false,
                'is_configurable' => false,
                'is_visible_on_front' => ! str_starts_with($code, 'private_'),
                'is_user_defined' => true,
                'is_comparable' => false,
                'enable_wysiwyg' => false,
                'en' => ['name' => $name],
            ]);
        }

        $default = $this->families->findOneByField('code', 'default')->load('attribute_groups.custom_attributes');
        $groups = $default->attribute_groups->map(fn ($group) => [
            'code' => $group->code,
            'name' => $group->name,
            'column' => $group->column,
            'position' => $group->position,
            'is_user_defined' => $group->is_user_defined,
            'custom_attributes' => $group->custom_attributes->map(fn ($attribute) => ['id' => $attribute->id])->all(),
        ])->all();
        $groups[] = [
            'code' => 'provenance',
            'name' => 'Artwork provenance',
            'column' => 1,
            'position' => 10,
            'is_user_defined' => true,
            'custom_attributes' => collect($definitions)->map(fn ($definition) => [
                'id' => $this->attributes->findOneByField('code', $definition[0])->id,
            ])->all(),
        ];

        return $this->families->create([
            'code' => 'original_artwork',
            'name' => 'Original artwork',
            'attribute_groups' => $groups,
        ]);
    }

    /**
     * Seed one standard Bagisto simple product and its Studio record.
     */
    protected function seedWork(int $familyId, array $work): void
    {
        $existingArtwork = $this->artworks->findOneByField('archive_number', $work['archive_number']);
        $product = $this->products->findOneByField('sku', $work['archive_number'])
            ?: $this->products->create([
                'type' => 'simple',
                'attribute_family_id' => $familyId,
                'sku' => $work['archive_number'],
            ]);
        $source = base_path('packages/DickDoodle/Theme/src/Resources/assets/images/catalog/'.$work['image']);
        $image = new UploadedFile($source, $work['image'], 'image/webp', null, true);
        $inventorySource = $this->inventorySources->findOneByField('code', 'default');

        $productData = [
            'sku' => $work['archive_number'],
            'product_number' => $work['archive_number'],
            'name' => $work['title'],
            'url_key' => str($work['title'])->slug()->value(),
            'short_description' => 'An original '.$work['medium'].' work by Richard Doodle.',
            'description' => '<p>An original work, signed, dated and numbered by Richard. A physically signed certificate of authenticity is included.</p>',
            'meta_title' => $work['title'].' — Richard Doodle',
            'meta_keywords' => 'Richard Doodle, original art, '.$work['medium'],
            'meta_description' => $work['title'].', an original '.$work['medium'].' work by Richard Doodle.',
            'price' => $work['price'],
            'cost' => null,
            'weight' => 0.25,
            'new' => true,
            'featured' => true,
            'visible_individually' => true,
            'status' => true,
            'guest_checkout' => true,
            'manage_stock' => true,
            'archive_number' => $work['archive_number'],
            'artwork_medium' => $work['medium'],
            'artwork_dimensions' => $work['dimensions'],
            'completion_date' => $work['completion_date'],
            'is_original_work' => true,
            'is_signed' => true,
            'is_dated' => true,
            'is_numbered' => true,
            'certificate_status' => 'included',
            'public_artwork_photograph' => 'product/'.$product->id.'/'.$work['image'],
            'locale' => 'en',
            'channel' => 'default',
            'channels' => [core()->getDefaultChannel()->id],
            'categories' => [],
        ];

        if (! $existingArtwork || $existingArtwork->status === 'available') {
            $productData['inventories'] = [$inventorySource->id => 1];
        }

        $currentImages = $product->images()->get();

        if ($currentImages->isEmpty()) {
            $productData['images'] = [
                'files' => ['new' => $image],
                'meta' => ['new' => ['file_name' => pathinfo($work['image'], PATHINFO_FILENAME), 'alt_text' => $work['alt']]],
            ];
        } else {
            $productData['images'] = [
                'files' => $currentImages->mapWithKeys(fn ($currentImage) => [$currentImage->id => $currentImage->id])->all(),
                'meta' => $currentImages->mapWithKeys(fn ($currentImage) => [$currentImage->id => ['alt_text' => $work['alt']]])->all(),
            ];
        }

        $product = $this->products->update($productData, $product->id);
        $publicPath = $product->images()->first()?->path;

        $artworkData = [
            'product_id' => $product->id,
            'title' => $work['title'],
            'medium' => $work['medium'],
            'dimensions' => $work['dimensions'],
            'completion_date' => $work['completion_date'],
            'is_original' => true,
            'is_signed' => true,
            'is_dated' => true,
            'is_numbered' => true,
            'certificate_status' => 'included',
            'public_image_path' => $publicPath,
            'published_at' => now(),
        ];

        if ($existingArtwork) {
            $this->artworks->update($artworkData, $existingArtwork->id);
        } else {
            $this->artworks->create($artworkData + [
                'archive_number' => $work['archive_number'],
                'status' => 'available',
            ]);
        }
    }

    /**
     * Seed timeline periods and the first journal entry.
     */
    protected function seedEditorial(): void
    {
        $periods = [
            ['28,000 BC', 'Prehistory', 'Some of the earliest known forms appear in caves and carvings.'],
            ['3,000 BC', 'Ancient Egypt', 'The form appears as a symbol of life and renewal.'],
            ['800 BC onwards', 'Greece and Rome', 'Examples are found in homes and public places.'],
            ['1974', 'Richard’s first notebook', 'Richard begins his first notebook in Barrow-in-Furness.'],
            ['Today', 'Newlands Valley', 'The work continues.'],
        ];

        foreach ($periods as $position => [$date, $title, $summary]) {
            $this->timeline->updateOrCreate(
                ['locale' => 'en', 'date_label' => $date],
                ['title' => $title, 'summary' => $summary, 'body' => '<p>'.$summary.'</p>', 'is_published' => true, 'sort_order' => $position + 1],
            );
        }

        $this->journal->updateOrCreate(
            ['locale' => 'en', 'slug' => 'four-new-originals'],
            [
                'title' => 'Four new originals',
                'excerpt' => 'Four drawings have been added after a productive spell at the dining table.',
                'body' => '<p>I have put four original works on the website. Each is signed, dated and numbered, and I will pack it myself.</p>',
                'author' => 'Richard Doodle',
                'status' => 'published',
                'published_at' => '2026-08-17 20:42:00',
                'seo_title' => 'Four new originals — Richard Doodle',
                'seo_description' => 'Four newly published original drawings from Richard Doodle.',
                'feature_on_homepage' => true,
            ],
        );
    }

    /**
     * Return the seeded original-artwork catalogue.
     */
    protected function works(): array
    {
        return [
            ['archive_number' => 'RD847', 'title' => 'Long Meg No. 3', 'medium' => 'Graphite', 'dimensions' => '21 × 15 cm', 'completion_date' => '2026-07-28', 'price' => 185, 'image' => 'rd847.webp', 'alt' => 'Long Meg study photographed on Richard’s kitchen table'],
            ['archive_number' => 'RD841', 'title' => 'Two Forms', 'medium' => 'Charcoal', 'dimensions' => '24 × 18 cm', 'completion_date' => '2026-07-14', 'price' => 240, 'image' => 'rd841.webp', 'alt' => 'Two Forms drawing photographed on Richard’s kitchen table'],
            ['archive_number' => 'RD834', 'title' => 'First Growth', 'medium' => 'Soft pastel', 'dimensions' => '20 × 15 cm', 'completion_date' => '2026-06-30', 'price' => 210, 'image' => 'rd834.webp', 'alt' => 'First Growth drawing photographed on Richard’s kitchen table'],
            ['archive_number' => 'RD819', 'title' => 'Paired Stones', 'medium' => 'Watercolour', 'dimensions' => '27 × 19 cm', 'completion_date' => '2026-06-03', 'price' => 265, 'image' => 'rd819.webp', 'alt' => 'Paired Stones drawing photographed on Richard’s kitchen table'],
        ];
    }
}
