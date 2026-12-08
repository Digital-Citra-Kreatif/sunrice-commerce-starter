<?php

declare(strict_types=1);

namespace Furnishop\Storefront\Seeders;

use Furnishop\Storefront\FreeDelivery;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Sunrice\Account\Auth\Actions\AssignDefaultRoles;
use Sunrice\Account\Facades\Account;
use Sunrice\Account\Routing\AccountRoutes;
use Sunrice\Admin\Actions\Media\SaveMediaFolder;
use Sunrice\Admin\Actions\Media\UploadMedia;
use Sunrice\Admin\Actions\Settings\SaveSettings;
use Sunrice\Admin\Media\Media;
use Sunrice\Admin\Media\MediaFolder;
use Sunrice\Cms\Actions\Blueprints\SaveBlueprint;
use Sunrice\Cms\Actions\Entries\ChangeBlueprint;
use Sunrice\Cms\Actions\Entries\CreateEntry;
use Sunrice\Cms\Actions\Entries\PublishEntry;
use Sunrice\Cms\Actions\Entries\SaveDraft;
use Sunrice\Cms\Actions\Entries\SaveEntrySettings;
use Sunrice\Cms\Actions\Entries\SetHomepage;
use Sunrice\Cms\Actions\Globals\SaveGlobals;
use Sunrice\Cms\Actions\Terms\CreateTerm;
use Sunrice\Cms\Models\Blueprint;
use Sunrice\Cms\Models\Collection;
use Sunrice\Cms\Models\Entry;
use Sunrice\Cms\Models\EntryTranslation;
use Sunrice\Cms\Models\GlobalSet;
use Sunrice\Cms\Models\Menu;
use Sunrice\Cms\Models\Taxonomy;
use Sunrice\Cms\Models\TermTranslation;
use Sunrice\Cms\Settings\SiteSettings;
use Sunrice\Cms\Structure\StructureImporter;
use Sunrice\Cms\Support\Locales;
use Sunrice\Commerce\Catalog\Actions\ScaffoldStore;
use Sunrice\Commerce\Catalog\Models\Product;
use Sunrice\Commerce\Catalog\Models\Variant;
use Sunrice\Commerce\Customers\Actions\SaveAddress;
use Sunrice\Commerce\Customers\Models\Customer;
use Sunrice\Commerce\Features\Actions\ToggleFeature;
use Sunrice\Commerce\Loyalty\Actions\SaveLoyaltyRule;
use Sunrice\Commerce\Loyalty\Models\LoyaltyRule;
use Sunrice\Commerce\Marketing\Actions\SaveCampaign;
use Sunrice\Commerce\Marketing\Models\Campaign;
use Sunrice\Commerce\Promotions\Actions\SaveFlashSale;
use Sunrice\Commerce\Promotions\Actions\SaveVoucher;
use Sunrice\Commerce\Promotions\FlashSales\FlashSale;
use Sunrice\Commerce\Promotions\Vouchers\Voucher;
use Sunrice\Commerce\Reviews\Models\Review;
use Sunrice\Commerce\Reviews\ProductRating;
use Sunrice\Commerce\Settings\Actions\SaveStoreSettings;
use Sunrice\Commerce\Settings\StoreSettings;
use Sunrice\Commerce\Shipping\Models\ShippingZone;
use Sunrice\Commerce\Support\Staff;

/**
 * Seeds Furnishop: store structure, furniture categories, finishes and sizes,
 * a 14-piece catalogue with studio photography, editorial pages, menus,
 * shipping, payments, a welcome voucher, marketing automations (as drafts), and customer reviews.
 *
 * Product photos live in the store's resources/images/products ({code}-{finish|angle}.webp);
 * room photos live in its public/images, staged to public/vendor/furnishop/images and also
 * used directly by the views. The app's old /contact, /faq and /storefront routes are CMS
 * redirects. A rerun keeps the catalog, pages, shipping, voucher and reviews that exist, and
 * resets the store settings, payments and menus to the demo's.
 */
class FurnishopSeeder extends Seeder
{
    public const SKU_PREFIX = 'FS-';

    public const CUSTOMER_EMAIL = 'customer@furnishop.test';

    public const CUSTOMER_PASSWORD = 'password';

    /**
     * The free-delivery minimum subtotal (Java & Bali). The shipping rule is the one place the
     * number lives: CMS copy writes FreeDelivery::PLACEHOLDER, which the templates fill from it.
     */
    public const FREE_DELIVERY_MINIMUM = 8000000;

    public const STORE_EMAIL = 'hello@furnishop.id';

    public const STORE_PHONE = '+62 22 420 8890';

    public const SHOWROOM_ADDRESS = 'Jl. Ir. H. Juanda No. 108, Dago, Bandung 40135';

    protected ?int $folder = null;

    /** @var array<string, int> */
    protected array $assets = [];

    /** @var array<string, int> */
    protected array $terms = [];

    public function run(): void
    {
        app(ScaffoldStore::class)->handle();
        $this->structure();
        app(ScaffoldStore::class)->handle();
        $this->addHeroSlidesField();
        $this->call(EditorialFieldsSeeder::class);
        $this->settings();
        $this->taxonomies();
        $this->products();
        $this->bundles();
        $this->shipping();
        $this->payments();
        $this->promotions();
        $this->automations();
        $this->loyalty();
        $this->flashSales();
        $this->pages();
        $this->menus();
        $this->customerAndReviews();
        $this->redirects();
    }

    /**
     * The home hero's extra slides (slide 1 is the hero_* fields): a repeater of up to four rows. Two or more slides
     * make cms.home render a crossfading slideshow (Splide, loaded by furnishop.js only then).
     *
     * @return array<string, mixed>
     */
    public static function heroSlidesField(): array
    {
        return [
            'handle' => 'hero_slides',
            'type' => 'repeater',
            'label' => 'More hero slides',
            'instructions' => 'Slide 1 is the hero above. Add up to 4 more slides to make the hero a slideshow (a slide needs a title). Photos 1920 × 1080 with calm space on the left for the text.',
            'config' => ['max' => 4],
            'fields' => [
                ['handle' => 'image', 'type' => 'media', 'label' => 'Image', 'config' => ['types' => ['image']]],
                ['handle' => 'eyebrow', 'type' => 'text', 'label' => 'Eyebrow'],
                ['handle' => 'title', 'type' => 'text', 'label' => 'Title', 'required' => true],
                ['handle' => 'text', 'type' => 'textarea', 'label' => 'Text', 'instructions' => 'One short line.'],
                ['handle' => 'button', 'type' => 'text', 'label' => 'Button'],
                ['handle' => 'link', 'type' => 'text', 'label' => 'Button link', 'translatable' => false],
                ['handle' => 'secondary_button', 'type' => 'text', 'label' => 'Second button'],
                ['handle' => 'secondary_link', 'type' => 'text', 'label' => 'Second button link', 'translatable' => false],
                ['handle' => 'phone_focus', 'type' => 'select', 'label' => 'Phone crop', 'instructions' => 'The part of the photo kept in view on phones.', 'translatable' => false, 'config' => ['options' => [
                    ['value' => 'left', 'label' => 'Left'],
                    ['value' => 'center', 'label' => 'Centre'],
                    ['value' => 'right', 'label' => 'Right'],
                ]]],
            ],
        ];
    }

    /**
     * Existing stores: the structure import refuses to rewrite the home blueprint (it gained the editorial
     * fields), so add the hero slides field after the hero's second link when it is missing.
     */
    protected function addHeroSlidesField(): void
    {
        $blueprint = Blueprint::query()->where('handle', 'home')->first();
        if ($blueprint === null || in_array('hero_slides', array_column($blueprint->fields, 'handle'), true)) {
            return;
        }
        $fields = [];
        foreach ($blueprint->fields as $field) {
            $fields[] = $field;
            if (($field['handle'] ?? null) === 'hero_secondary_link') {
                $fields[] = self::heroSlidesField();
            }
        }
        if (! in_array('hero_slides', array_column($fields, 'handle'), true)) {
            $fields[] = self::heroSlidesField();
        }
        app(SaveBlueprint::class)->handle(['title' => $blueprint->title, 'fields' => $fields], $blueprint);
    }

    /**
     * Old addresses: the contact and FAQ pages became the showroom and care pages.
     */
    public function redirects(): void
    {
        app(StructureImporter::class)->import([
            'sunrice' => 1,
            'redirects' => [
                ['from' => '/contact', 'to' => '/showroom', 'status' => 302],
                ['from' => '/faq', 'to' => '/care-warranty', 'status' => 302],
                ['from' => '/storefront', 'to' => '/', 'status' => 302],
            ],
        ]);
    }

    /**
     * Ensure CMS blueprints, home fields, attribute taxonomies, and globals exist.
     */
    protected function structure(): void
    {
        $image = static fn (string $handle, string $label): array => [
            'handle' => $handle,
            'type' => 'media',
            'label' => $label,
            'config' => ['types' => ['image']],
        ];

        app(StructureImporter::class)->import([
            'sunrice' => 1,
            'blueprints' => [
                ['handle' => 'page', 'title' => 'Page', 'fields' => [
                    ['handle' => 'intro', 'type' => 'textarea', 'label' => 'Intro'],
                    $image('image', 'Image'),
                    ['handle' => 'body', 'type' => 'rich_text', 'label' => 'Body'],
                ]],
                ['handle' => 'home', 'title' => 'Home page', 'fields' => [
                    ['handle' => 'hero_eyebrow', 'type' => 'text', 'label' => 'Hero eyebrow', 'instructions' => 'Short line above the title, e.g. where pieces are made.'],
                    ['handle' => 'hero_title', 'type' => 'text', 'label' => 'Hero title'],
                    ['handle' => 'hero_text', 'type' => 'textarea', 'label' => 'Hero text', 'instructions' => 'One short line. Delivery terms are already in the announcement bar and the facts strip.'],
                    $image('hero_image', 'Hero image'),
                    ['handle' => 'hero_button', 'type' => 'text', 'label' => 'Hero button'],
                    ['handle' => 'hero_link', 'type' => 'text', 'label' => 'Hero link', 'translatable' => false],
                    ['handle' => 'hero_secondary_button', 'type' => 'text', 'label' => 'Hero second button'],
                    ['handle' => 'hero_secondary_link', 'type' => 'text', 'label' => 'Hero second link', 'translatable' => false],
                    self::heroSlidesField(),
                    ['handle' => 'body', 'type' => 'rich_text', 'label' => 'Editorial note'],
                ]],
                ['handle' => 'color', 'title' => 'Finish', 'fields' => [
                    ['handle' => 'swatch', 'type' => 'text', 'label' => 'Swatch', 'instructions' => 'Hex color for finish swatch.', 'translatable' => false],
                ]],
                ['handle' => 'site', 'title' => 'Site', 'fields' => [
                    ['handle' => 'name', 'type' => 'text', 'label' => 'Name'],
                    $image('logo', 'Logo'),
                    ['handle' => 'announcement', 'type' => 'text', 'label' => 'Announcement bar'],
                ]],
                ['handle' => 'footer', 'title' => 'Footer', 'fields' => [
                    ['handle' => 'text', 'type' => 'rich_text', 'label' => 'Text'],
                    ['handle' => 'social', 'type' => 'repeater', 'label' => 'Social links', 'fields' => [
                        ['handle' => 'label', 'type' => 'text', 'label' => 'Label'],
                        ['handle' => 'url', 'type' => 'text', 'label' => 'URL', 'translatable' => false],
                    ]],
                ]],
                ['handle' => 'contact', 'title' => 'Showroom and enquiries', 'fields' => [
                    ['handle' => 'name', 'type' => 'text', 'label' => 'Name', 'required' => true],
                    ['handle' => 'email', 'type' => 'text', 'label' => 'Email', 'required' => true, 'validation' => ['email']],
                    ['handle' => 'phone', 'type' => 'text', 'label' => 'Phone or WhatsApp'],
                    ['handle' => 'topic', 'type' => 'select', 'label' => 'What can we help with?', 'config' => ['options' => [
                        ['value' => 'showroom', 'label' => 'Book a showroom visit'],
                        ['value' => 'swatch', 'label' => 'Request fabric and wood samples'],
                        ['value' => 'trade', 'label' => 'Trade and interior designer pricing'],
                        ['value' => 'order', 'label' => 'An existing order or delivery'],
                    ]]],
                    ['handle' => 'message', 'type' => 'textarea', 'label' => 'Message', 'required' => true],
                ]],
            ],
            'taxonomies' => [
                ['handle' => 'colors', 'title' => 'Finishes', 'hierarchical' => false, 'blueprint' => 'color'],
                ['handle' => 'sizes', 'title' => 'Sizes', 'hierarchical' => false],
            ],
            'collections' => [
                ['handle' => 'pages', 'title' => 'Pages', 'blueprint' => 'page', 'blueprints' => ['home'], 'route' => '/{slug}', 'translatable' => true],
            ],
            'globals' => [
                ['handle' => 'site', 'title' => 'Site', 'blueprint' => 'site'],
                ['handle' => 'footer', 'title' => 'Footer', 'blueprint' => 'footer'],
            ],
            'forms' => [
                ['handle' => 'contact', 'title' => 'Showroom and enquiries', 'blueprint' => 'contact',
                    'message' => 'Thanks, we have your message. We reply within one working day, Monday to Saturday.', 'captcha' => false],
            ],
        ]);
    }

    protected function settings(): void
    {
        $settings = app(StoreSettings::class);
        $save = app(SaveStoreSettings::class);

        $save->handle('general', [
            ...$settings->section('general'),
            'name' => 'Furnishop',
            'email' => self::STORE_EMAIL,
            'phone' => self::STORE_PHONE,
            'brand_color' => '#6D6059',
            // The wordmark for emails and invoices (the site header has its own text logo).
            'logo' => $this->emailLogo(),
            'address' => [
                'line1' => 'Jl. Ir. H. Juanda No. 108, Dago',
                // Coblong district: the Dago studio is also the Bandung warehouse couriers collect from.
                'region' => ['country' => 'ID', 'province_code' => '32', 'city_code' => '32.73', 'district_code' => '32.73.02'],
                'postal_code' => '40135',
            ],
        ]);

        foreach (['cart', 'checkout', 'orders', 'wishlist', 'compare', 'reviews', 'vouchers', 'variants', 'accounts', 'bundles'] as $feature) {
            app(ToggleFeature::class)->handle($feature, true);
        }

        // Registering with an email that already has an account says so, with Sign in and reset links, instead of
        // "check your email" (Settings → Accounts; Sunrice Account ≥ 0.3.7, ignored before). A shop's choice: anyone
        // can then tell whether an email shops here.
        Account::settings()->fill(['revealExistingEmail' => true])->save();

        $save->handle('catalog', [
            ...$settings->section('catalog'),
            'attribute_taxonomies' => ['colors', 'sizes'],
            'show_stock' => 'low',
            'low_stock_threshold' => 3,
            'compare_fields' => ['brand', 'categories', 'attributes', 'stock', 'excerpt'],
            'size_guide_presentation' => 'popup',
        ]);

        $save->handle('documents', [
            ...$settings->section('documents'),
            'footer' => 'Thank you for your order. Solid-wood frames carry a 5-year structural warranty. In-stock pieces can be returned within 14 days of delivery.',
        ]);

        $globals = app(SaveGlobals::class);
        $site = GlobalSet::query()->where('handle', 'site')->firstOrFail();
        $globals->handle($site, [
            'name' => 'Furnishop',
            'announcement' => 'Free delivery and placement in Java & Bali on orders over '.FreeDelivery::PLACEHOLDER,
        ], Locales::default());

        $footer = GlobalSet::query()->where('handle', 'footer')->firstOrFail();
        $globals->handle($footer, [
            'text' => '<p>Solid teak furniture and linen upholstery, made in our Jepara workshop and Bandung studio since 2014.</p>',
            'social' => [],
        ], Locales::default());

        $storefrontPages = GlobalSet::query()->where('handle', 'storefront_pages')->first();
        if ($storefrontPages !== null) {
            $globals->handle($storefrontPages, [
                'product' => [
                    'heading' => 'Pairs well with',
                    'intro' => 'In-stock pieces leave our Bandung warehouse in 2–4 working days. Sold-out finishes can be made to order in 6–8 weeks; message us for a date.',
                ],
            ], Locales::default());
        }
    }

    protected function taxonomies(): void
    {
        $catTax = (string) config('commerce.catalog.category_taxonomy', 'product_categories');

        $departments = [
            'living-room' => [
                'title' => 'Living Room',
                'scene' => 'living-room',
                'desc' => 'Linen and bouclé sofas, armchairs and a travertine coffee table.',
                'children' => [
                    'sofas' => ['title' => 'Sofas', 'image' => 'sof01-oatmeal-linen', 'desc' => 'Two- and three-seat sofas and a corner sofa, all with removable covers or performance bouclé.'],
                    'chairs' => ['title' => 'Armchairs', 'image' => 'chr01-ivory-boucle', 'desc' => 'Teak-framed lounge and reading chairs with loose cushions.'],
                    'coffee-tables' => ['title' => 'Coffee Tables', 'image' => 'tbl01-travertine', 'desc' => 'Honed travertine on solid teak, made with Studio Batu in Yogyakarta.'],
                ],
            ],
            'dining' => [
                'title' => 'Dining',
                'scene' => 'dining',
                'desc' => 'Solid teak tables for six to ten people and chairs to match.',
                'children' => [
                    'dining-tables' => ['title' => 'Dining Tables', 'image' => 'din01-natural-teak', 'desc' => 'Solid teak tables in three lengths, from 160 to 240 cm.'],
                    'dining-chairs' => ['title' => 'Dining Chairs', 'image' => 'din02-natural-teak', 'desc' => 'Teak chairs with upholstered seats, sized for our tables.'],
                ],
            ],
            'bedroom' => [
                'title' => 'Bedroom',
                'scene' => 'bedroom',
                'desc' => 'Low teak platform beds and bedside tables with dovetailed drawers.',
                'children' => [
                    'beds' => ['title' => 'Beds', 'image' => 'bed01-natural-teak', 'desc' => 'Teak platform beds in queen and king, with linen headboards.'],
                    'nightstands' => ['title' => 'Bedside Tables', 'image' => 'bed02-natural-teak', 'desc' => 'Two-drawer bedside tables with a cable notch at the back.'],
                ],
            ],
            'storage-lighting' => [
                'title' => 'Storage & Lighting',
                'scene' => 'storage',
                'desc' => 'Sideboards, shelving, lamps and a floor mirror.',
                'children' => [
                    'storage-cabinets' => ['title' => 'Storage', 'image' => 'sto01-natural-teak', 'desc' => 'Fluted sideboards and open shelving in solid teak.'],
                    'lighting-decor' => ['title' => 'Lighting & Mirrors', 'image' => 'lgt01-natural-linen', 'desc' => 'Linen pendants, travertine table lamps and an arched teak mirror.'],
                ],
            ],
        ];

        foreach ($departments as $slug => $dept) {
            $scene = $this->scene($dept['scene'], $dept['title'].' room set with Furnishop furniture');
            $parentId = $this->term($catTax, $slug, $dept['title'], [
                'image' => $scene,
                'banner' => $scene,
                'description' => '<p>'.e($dept['desc']).'</p>',
            ]);

            foreach ($dept['children'] as $childSlug => $child) {
                $this->term($catTax, $childSlug, $child['title'], [
                    'image' => $this->productImage($child['image'], $child['title']),
                    'description' => '<p>'.e($child['desc']).'</p>',
                ], $parentId);
            }
        }

        $brands = [
            'furnishop' => [
                'name' => 'Furnishop Workshop',
                'desc' => 'Our own workshop in Jepara, Central Java. Twelve woodworkers build every teak frame, table and cabinet; sofas and chairs are upholstered at our studio in Bandung.',
            ],
            'studio-batu' => [
                'name' => 'Studio Batu',
                'desc' => 'A family stone workshop in Yogyakarta that cuts and finishes our travertine tops and lamp bases, and assembles our linen pendants.',
            ],
        ];
        foreach ($brands as $slug => $brand) {
            $this->term((string) config('commerce.catalog.brand_taxonomy', 'brands'), $slug, $brand['name'], [
                'description' => '<p>'.e($brand['desc']).'</p>',
            ]);
        }

        foreach (['best-seller' => 'Best Seller', 'new-arrival' => 'New'] as $slug => $label) {
            $this->term((string) config('commerce.catalog.tag_taxonomy', 'product_tags'), $slug, $label);
        }

        foreach (self::finishes() as $slug => $finish) {
            $this->term('colors', $slug, $finish['label'], ['swatch' => $finish['hex']]);
        }

        foreach (['2-Seater', '3-Seater', '160 cm', '200 cm', '240 cm', 'Queen', 'King'] as $size) {
            $this->term('sizes', 'size-'.Str::slug($size), $size);
        }
    }

    /**
     * @return array<string, array{label: string, hex: string}>
     */
    protected static function finishes(): array
    {
        return [
            'natural-teak' => ['label' => 'Natural Teak', 'hex' => '#B5834A'],
            'smoked-teak' => ['label' => 'Smoked Teak', 'hex' => '#4A3426'],
            'oatmeal-linen' => ['label' => 'Oatmeal Linen', 'hex' => '#DDD3C2'],
            'sage-linen' => ['label' => 'Sage Linen', 'hex' => '#8E9A82'],
            'terracotta-linen' => ['label' => 'Terracotta Linen', 'hex' => '#A65A3A'],
            'ivory-boucle' => ['label' => 'Ivory Bouclé', 'hex' => '#EFEBE3'],
            'charcoal-boucle' => ['label' => 'Charcoal Bouclé', 'hex' => '#3B3936'],
            'natural-linen' => ['label' => 'Natural Linen', 'hex' => '#D9CFBE'],
            'charcoal-linen' => ['label' => 'Charcoal Linen', 'hex' => '#46433F'],
            'travertine' => ['label' => 'Travertine', 'hex' => '#D8CAB0'],
        ];
    }

    /**
     * The Furnishop catalogue. Prices in IDR, weights in grams.
     *
     * @return list<array{
     *     code: string,
     *     title: string,
     *     category: string,
     *     brand: string,
     *     tags: list<string>,
     *     featured: bool,
     *     days: int,
     *     finishes: list<string>,
     *     angles: array<string, string>,
     *     sizes: array<string, array{price: int, weight: int, dims: string, note?: string}>,
     *     compare: ?int,
     *     stock: array<string, int>,
     *     excerpt: string,
     *     description: string,
     *     points: list<string>,
     *     specs: array<string, string>,
     *     pairs: list<string>
     * }>
     */
    protected static function catalog(): array
    {
        $sofaCovers = '55% linen, 45% cotton, prewashed. Covers zip off for dry cleaning or a cold wash.';

        return [
            [
                'code' => 'SOF01',
                'title' => 'Senja Sofa',
                'category' => 'sofas',
                'brand' => 'furnishop',
                'tags' => ['best-seller'],
                'featured' => true,
                'days' => 40,
                'finishes' => ['oatmeal-linen', 'sage-linen', 'terracotta-linen'],
                'angles' => ['front' => 'front view', 'detail' => 'teak base and linen cover detail'],
                'sizes' => [
                    '2-Seater' => ['price' => 10950000, 'weight' => 41000, 'dims' => '180 × 92 × 74 cm'],
                    '3-Seater' => ['price' => 12450000, 'weight' => 48000, 'dims' => '220 × 92 × 74 cm'],
                ],
                'compare' => null,
                'stock' => ['terracotta-linen/3-seater' => 2, 'sage-linen/2-seater' => 2],
                'excerpt' => 'A low, deep linen sofa on a solid teak base, with covers that zip off for washing.',
                'description' => '<p>The Senja is our everyday sofa. The seat is 60 cm deep, the back cushions hold their shape, and the arms are low enough to lie down against. The base is solid teak from our Jepara workshop; the frame above it is kiln-dried mahogany with pocket springs under a high-resilience foam seat.</p>'
                    .'<p>The covers are a prewashed linen and cotton weave, so they soften with use rather than shrink. Every cover zips off.</p>',
                'points' => ['Seat height 42 cm, seat depth 60 cm', 'Pocket-sprung seat, fibre-wrapped back cushions', 'Removable, washable covers'],
                'specs' => [
                    'Seat' => 'Height 42 cm, depth 60 cm',
                    'Frame' => 'Kiln-dried mahogany frame on a solid teak base',
                    'Upholstery' => $sofaCovers,
                    'Cushions' => 'Pocket springs with high-resilience foam seat; fibre-wrapped back cushions',
                    'Assembly' => 'Arrives assembled. Fits through an 80 cm door.',
                ],
                'pairs' => ['TBL01', 'CHR02', 'LGT02'],
            ],
            [
                'code' => 'SOF02',
                'title' => 'Dago Corner Sofa',
                'category' => 'sofas',
                'brand' => 'furnishop',
                'tags' => ['new-arrival'],
                'featured' => false,
                'days' => 6,
                'finishes' => ['ivory-boucle', 'charcoal-boucle'],
                'angles' => ['front' => 'front view', 'detail' => 'bouclé texture detail'],
                'sizes' => [
                    'Standard' => ['price' => 18900000, 'weight' => 72000, 'dims' => '285 × 165 × 72 cm'],
                ],
                'compare' => null,
                'stock' => ['charcoal-boucle' => 2],
                'excerpt' => 'A deep corner sofa in heavy bouclé that comes in two sections, so it fits through a standard door.',
                'description' => '<p>A corner sofa sized for a family room: 285 cm along the back, a 165 cm chaise, and seats deep enough to sit cross-legged. It arrives in two sections that bolt together, so it fits through a standard 80 cm door and up most stairwells.</p>'
                    .'<p>The bouclé is a heavy wool-blend loop rated at 50,000 rubs, and it hides marks well. Stock pieces have the chaise on the right as you face the sofa. A left-hand version is made to order in about 6 weeks.</p>',
                'points' => ['Right-hand chaise in stock; left-hand made to order', 'Two sections, bolted together on delivery', 'Bouclé rated at 50,000 rubs (Martindale)'],
                'specs' => [
                    'Seat' => 'Height 41 cm, depth 64 cm',
                    'Frame' => 'Kiln-dried mahogany frame on a solid teak plinth',
                    'Upholstery' => '70% wool, 30% polyester bouclé, 50,000 Martindale. Fixed covers; spot clean or professional clean.',
                    'Configuration' => 'Right-hand chaise. Left-hand chaise made to order in 6 weeks.',
                    'Assembly' => 'Two sections. We bolt them together on delivery.',
                ],
                'pairs' => ['TBL01', 'CHR01', 'LGT01'],
            ],
            [
                'code' => 'CHR01',
                'title' => 'Kala Lounge Chair',
                'category' => 'chairs',
                'brand' => 'furnishop',
                'tags' => ['best-seller'],
                'featured' => true,
                'days' => 32,
                'finishes' => ['ivory-boucle', 'charcoal-boucle'],
                'angles' => ['side' => 'side view', 'detail' => 'teak arm joint detail'],
                'sizes' => [
                    'Standard' => ['price' => 4650000, 'weight' => 13000, 'dims' => '72 × 84 × 70 cm'],
                ],
                'compare' => 5250000,
                'stock' => [],
                'excerpt' => 'A teak-framed lounge chair with loose bouclé cushions and a low, relaxed seat.',
                'description' => '<p>A low lounge chair with a slightly reclined back and open slatted sides. The frame is solid teak, joined with mortise and tenon and oiled by hand. The seat and back cushions are covered in the same bouclé as the Dago corner sofa, so the two sit well together.</p>'
                    .'<p>This price applies to the current bouclé batch only.</p>',
                'points' => ['Seat height 38 cm', 'Solid teak frame, mortise-and-tenon joints', 'Loose seat and back cushions'],
                'specs' => [
                    'Seat' => 'Height 38 cm, depth 54 cm',
                    'Frame' => 'Solid teak, hardwax oil finish',
                    'Upholstery' => '70% wool, 30% polyester bouclé, 50,000 Martindale. Cushion covers zip off for professional cleaning.',
                    'Assembly' => 'Arrives assembled',
                ],
                'pairs' => ['SOF02', 'TBL01', 'LGT02'],
            ],
            [
                'code' => 'CHR02',
                'title' => 'Bumi Reading Armchair',
                'category' => 'chairs',
                'brand' => 'furnishop',
                'tags' => [],
                'featured' => false,
                'days' => 22,
                'finishes' => ['oatmeal-linen', 'sage-linen'],
                'angles' => ['side' => 'side view', 'detail' => 'flat teak arm detail'],
                'sizes' => [
                    'Standard' => ['price' => 5250000, 'weight' => 16000, 'dims' => '76 × 86 × 88 cm'],
                ],
                'compare' => null,
                'stock' => ['sage-linen' => 2],
                'excerpt' => 'A higher-backed armchair for reading, with flat teak arms wide enough for a cup.',
                'description' => '<p>We built the Bumi for reading. The back is tall enough to rest your head, the seat is firm, and the flat teak arms are 11 cm wide, enough for a cup of coffee. The cushions are pocket-sprung, so they keep their shape for years.</p>'
                    .'<p>Covers are the same linen and cotton weave as the Senja sofa and zip off for cleaning.</p>',
                'points' => ['Seat height 44 cm', '11 cm flat teak arms', 'Removable, washable covers'],
                'specs' => [
                    'Seat' => 'Height 44 cm, depth 52 cm',
                    'Frame' => 'Solid teak, hardwax oil finish',
                    'Upholstery' => $sofaCovers,
                    'Cushions' => 'Pocket-sprung seat, foam and fibre back',
                    'Assembly' => 'Arrives assembled',
                ],
                'pairs' => ['SOF01', 'LGT02', 'STO02'],
            ],
            [
                'code' => 'TBL01',
                'title' => 'Lembah Coffee Table',
                'category' => 'coffee-tables',
                'brand' => 'studio-batu',
                'tags' => ['new-arrival'],
                'featured' => false,
                'days' => 10,
                'finishes' => ['travertine'],
                'angles' => ['top' => 'view from above', 'detail' => 'honed travertine edge detail'],
                'sizes' => [
                    'Standard' => ['price' => 5400000, 'weight' => 46000, 'dims' => '120 × 70 × 34 cm'],
                ],
                'compare' => null,
                'stock' => [],
                'excerpt' => 'A 3 cm honed travertine top resting on two solid teak drums.',
                'description' => '<p>A slab of honed travertine with softened edges, set on two turned teak drums. Studio Batu in Yogyakarta cuts, fills and hones each top by hand, so no two are quite the same.</p>'
                    .'<p>Travertine is a natural stone with open pores. The top is filled and sealed, but small pits and colour variation are part of the material. Use coasters under hot or wet glasses.</p>',
                'points' => ['3 cm honed and sealed travertine', 'Solid teak bases', 'Top lifts off for moving'],
                'specs' => [
                    'Materials' => 'Honed, filled and sealed travertine; solid teak bases',
                    'Assembly' => 'The top sits on the two bases. No tools needed.',
                    'Care' => 'Wipe with a damp cloth and pH-neutral soap. Reseal every 12 months.',
                ],
                'pairs' => ['SOF01', 'CHR01', 'LGT02'],
            ],
            [
                'code' => 'DIN01',
                'title' => 'Surya Dining Table',
                'category' => 'dining-tables',
                'brand' => 'furnishop',
                'tags' => ['best-seller'],
                'featured' => true,
                'days' => 55,
                'finishes' => ['natural-teak', 'smoked-teak'],
                'angles' => ['front' => 'front view', 'detail' => 'leg and top joint detail'],
                'sizes' => [
                    '160 cm' => ['price' => 8900000, 'weight' => 48000, 'dims' => '160 × 90 × 75 cm', 'note' => 'Seats 6'],
                    '200 cm' => ['price' => 10400000, 'weight' => 58000, 'dims' => '200 × 95 × 75 cm', 'note' => 'Seats 8'],
                    '240 cm' => ['price' => 12200000, 'weight' => 68000, 'dims' => '240 × 100 × 75 cm', 'note' => 'Seats 10'],
                ],
                'compare' => null,
                'stock' => ['smoked-teak/240-cm' => 0, 'natural-teak/240-cm' => 2],
                'excerpt' => 'A solid teak dining table with a 4 cm top, in three lengths for six to ten people.',
                'description' => '<p>A solid teak table with a 4 cm top and square legs set in from the corners, so chairs tuck in at the ends as well as the sides. It is finished in a matte hardwax oil that you can spot-repair yourself with a cloth and our care kit.</p>'
                    .'<p>The legs bolt on with steel fittings, which lets the table pass through narrow stairwells. Natural teak deepens to a honey tone over the first year. Smoked teak is fumed to a deep brown and keeps that colour.</p>',
                'points' => ['4 cm solid teak top', 'Three lengths: 160, 200 and 240 cm', 'Legs bolt on for easier delivery'],
                'specs' => [
                    'Height' => '75 cm, with 66 cm clearance under the top',
                    'Materials' => 'Solid SVLK-certified teak, matte hardwax oil',
                    'Assembly' => 'Legs bolt on. We assemble on delivery.',
                    'Care' => 'Wipe spills promptly. Re-oil once a year with the care kit included.',
                ],
                'pairs' => ['DIN02', 'LGT01', 'STO01'],
            ],
            [
                'code' => 'DIN02',
                'title' => 'Aruna Dining Chair',
                'category' => 'dining-chairs',
                'brand' => 'furnishop',
                'tags' => [],
                'featured' => false,
                'days' => 50,
                'finishes' => ['natural-teak', 'smoked-teak'],
                'angles' => ['side' => 'side view', 'detail' => 'curved back rail detail'],
                'sizes' => [
                    'Standard' => ['price' => 1950000, 'weight' => 6000, 'dims' => '50 × 52 × 78 cm'],
                ],
                'compare' => null,
                'stock' => ['natural-teak' => 12, 'smoked-teak' => 8],
                // Bulk prices (Commerce 0.6.37 shows the ladder): a set of 4 or 6 chairs, any mix of finishes.
                'tiers' => [
                    ['min_qty' => 4, 'type' => 'percent_off', 'value' => 500, 'variant' => null],
                    ['min_qty' => 6, 'type' => 'percent_off', 'value' => 1000, 'variant' => null],
                ],
                'excerpt' => 'A light teak dining chair with a curved back rail and an upholstered seat.',
                'description' => '<p>A solid teak chair with a steam-bent back rail that supports the lower back, and an upholstered seat in an oatmeal linen and wool blend. At 6 kg it is easy to lift with one hand.</p>'
                    .'<p>The seat height suits the Surya table, leaving 20 cm between seat and tabletop. The seat pad unscrews from below if it ever needs recovering.</p>',
                'points' => ['Seat height 46 cm', 'Steam-bent teak back rail', 'Replaceable upholstered seat'],
                'specs' => [
                    'Seat' => 'Height 46 cm, upholstered in oatmeal linen and wool blend',
                    'Frame' => 'Solid teak, hardwax oil finish',
                    'Assembly' => 'Arrives assembled',
                ],
                'pairs' => ['DIN01', 'LGT01', 'STO01'],
            ],
            [
                'code' => 'BED01',
                'title' => 'Teduh Bed',
                'category' => 'beds',
                'brand' => 'furnishop',
                'tags' => [],
                'featured' => false,
                'days' => 28,
                'finishes' => ['natural-teak', 'smoked-teak'],
                'angles' => ['side' => 'side view', 'detail' => 'teak platform corner detail'],
                'sizes' => [
                    'Queen' => ['price' => 11400000, 'weight' => 64000, 'dims' => '176 × 216 × 90 cm', 'note' => 'For 160 × 200 cm mattresses'],
                    'King' => ['price' => 12600000, 'weight' => 72000, 'dims' => '196 × 216 × 90 cm', 'note' => 'For 180 × 200 cm mattresses'],
                ],
                'compare' => null,
                'stock' => ['smoked-teak/king' => 2],
                'excerpt' => 'A low teak platform bed with an upholstered linen headboard. Mattress not included.',
                'description' => '<p>A low platform bed in solid teak. The frame stands 22 cm high, and the mattress sits on solid teak slats with a centre rail, so it needs no box spring. The headboard is padded and covered in natural linen; the cover zips off.</p>'
                    .'<p>Sized for standard Indonesian mattresses: 160 × 200 cm for the queen, 180 × 200 cm for the king. Mattress and bedding are not included.</p>',
                'points' => ['Frame height 22 cm', 'Solid teak slats with centre rail', 'Mattress not included'],
                'specs' => [
                    'Mattress size' => 'Queen 160 × 200 cm, King 180 × 200 cm',
                    'Frame' => 'Solid teak, hardwax oil finish. Frame height 22 cm.',
                    'Headboard' => 'Padded, removable natural linen cover',
                    'Assembly' => 'We assemble on delivery. About 40 minutes.',
                ],
                'pairs' => ['BED02', 'DEC01', 'LGT02'],
            ],
            [
                'code' => 'BED02',
                'title' => 'Rimba Bedside Table',
                'category' => 'nightstands',
                'brand' => 'furnishop',
                'tags' => [],
                'featured' => false,
                'days' => 26,
                'finishes' => ['natural-teak', 'smoked-teak'],
                'angles' => ['open' => 'with drawer open', 'detail' => 'dovetailed drawer detail'],
                'sizes' => [
                    'Standard' => ['price' => 2850000, 'weight' => 15000, 'dims' => '52 × 40 × 54 cm'],
                ],
                'compare' => null,
                'stock' => [],
                'excerpt' => 'A two-drawer teak bedside table with dovetailed drawers and a cable notch.',
                'description' => '<p>Two drawers with hand-cut dovetails, running on soft-close slides, and solid brass pulls. A notch at the back of the top lets a charging cable through without leaving the drawer open.</p>'
                    .'<p>At 54 cm high it sits level with most mattresses on the Teduh bed.</p>',
                'points' => ['Two soft-close drawers', 'Dovetailed drawer boxes, brass pulls', 'Cable notch at the back'],
                'specs' => [
                    'Materials' => 'Solid teak, hardwax oil finish, solid brass pulls',
                    'Drawers' => 'Two, each 44 × 32 × 12 cm inside, soft-close',
                    'Assembly' => 'Arrives assembled',
                ],
                'pairs' => ['BED01', 'LGT02', 'DEC01'],
            ],
            [
                'code' => 'STO01',
                'title' => 'Nusa Fluted Sideboard',
                'category' => 'storage-cabinets',
                'brand' => 'furnishop',
                'tags' => ['best-seller'],
                'featured' => true,
                'days' => 45,
                'finishes' => ['natural-teak', 'smoked-teak'],
                'angles' => ['open' => 'with doors open', 'detail' => 'fluted door and brass knob detail'],
                'sizes' => [
                    '160 cm' => ['price' => 9200000, 'weight' => 52000, 'dims' => '160 × 45 × 78 cm', 'note' => '3 doors'],
                    '200 cm' => ['price' => 10900000, 'weight' => 62000, 'dims' => '200 × 45 × 78 cm', 'note' => '4 doors'],
                ],
                'compare' => null,
                'stock' => ['smoked-teak/200-cm' => 2],
                'excerpt' => 'A solid teak sideboard with hand-routed fluted doors and adjustable shelves.',
                'description' => '<p>Each door front is routed with vertical flutes and fitted with a small solid brass knob. Doors close softly on concealed hinges, and the shelves inside adjust in 3 cm steps.</p>'
                    .'<p>A cable hole in the back panel makes it work as a media unit. Choose 160 cm with three doors or 200 cm with four.</p>',
                'points' => ['Fluted solid teak doors, soft-close hinges', 'Adjustable shelves', 'Cable hole in the back'],
                'specs' => [
                    'Materials' => 'Solid teak with teak-veneered back panel, hardwax oil finish, solid brass knobs',
                    'Interior' => 'One adjustable shelf behind each pair of doors, 40 cm deep',
                    'Assembly' => 'Arrives assembled',
                ],
                'pairs' => ['DIN01', 'DEC01', 'LGT01'],
            ],
            [
                'code' => 'STO02',
                'title' => 'Jura Bookshelf',
                'category' => 'storage-cabinets',
                'brand' => 'furnishop',
                'tags' => [],
                'featured' => false,
                'days' => 36,
                'finishes' => ['natural-teak', 'smoked-teak'],
                'angles' => ['styled' => 'styled with books', 'detail' => 'wedged through-tenon detail'],
                'sizes' => [
                    'Standard' => ['price' => 6900000, 'weight' => 38000, 'dims' => '110 × 36 × 185 cm'],
                ],
                'compare' => 7600000,
                'stock' => ['smoked-teak' => 2],
                'excerpt' => 'Open teak shelving held together by wedged through-tenons, with no metal fixings.',
                'description' => '<p>Five fixed shelves, each 3 cm thick, joined to the sides with wedged through-tenons that you can see on the outside. There are no screws or brackets. Each shelf holds 30 kg.</p>'
                    .'<p>A wall strap is included and should be fitted. This price is for the last units from the current production run.</p>',
                'points' => ['Five shelves, 30 kg each', 'Wedged through-tenon joints', 'Wall strap included'],
                'specs' => [
                    'Materials' => 'Solid teak, hardwax oil finish',
                    'Shelves' => 'Five fixed shelves, 32 cm clear height between them',
                    'Assembly' => 'Arrives assembled. Fit the wall strap included.',
                ],
                'pairs' => ['CHR02', 'STO01', 'LGT02'],
            ],
            [
                'code' => 'LGT01',
                'title' => 'Cahaya Pendant',
                'category' => 'lighting-decor',
                'brand' => 'studio-batu',
                'tags' => [],
                'featured' => false,
                'days' => 18,
                'finishes' => ['natural-linen', 'charcoal-linen'],
                'angles' => ['lit' => 'switched on', 'detail' => 'pleated linen shade detail'],
                'sizes' => [
                    'Standard' => ['price' => 2150000, 'weight' => 3000, 'dims' => 'Ø 54 × 32 cm'],
                ],
                'compare' => null,
                'stock' => [],
                'excerpt' => 'A wide linen dome pendant that gives soft, even light over a dining table.',
                'description' => '<p>A 54 cm dome of natural linen stretched over a steel frame, with a brushed brass ceiling cup. The linen diffuses the bulb, so the light falls evenly over a table without glare.</p>'
                    .'<p>Hang it 70 to 80 cm above the tabletop. The cord can be shortened by your electrician.</p>',
                'points' => ['Ø 54 cm linen shade', 'E27 bulb, max 60 W (LED recommended)', '150 cm cord, shortenable'],
                'specs' => [
                    'Materials' => 'Natural or charcoal linen, powder-coated steel frame, brushed brass ceiling cup',
                    'Electrical' => 'E27, max 60 W. Bulb not included. 150 cm fabric cord.',
                    'Installation' => 'Must be installed by a qualified electrician',
                ],
                'pairs' => ['DIN01', 'DIN02', 'STO01'],
            ],
            [
                'code' => 'LGT02',
                'title' => 'Sora Table Lamp',
                'category' => 'lighting-decor',
                'brand' => 'studio-batu',
                'tags' => ['new-arrival'],
                'featured' => false,
                'days' => 8,
                'finishes' => ['travertine'],
                'angles' => ['lit' => 'switched on', 'detail' => 'travertine base detail'],
                'sizes' => [
                    'Standard' => ['price' => 1750000, 'weight' => 4000, 'dims' => 'Ø 32 × 46 cm'],
                ],
                'compare' => null,
                'stock' => [],
                'excerpt' => 'A turned travertine base with a brass stem and a linen drum shade.',
                'description' => '<p>A solid travertine cylinder, turned and honed by Studio Batu, with a brushed brass stem and a natural linen drum shade. It is heavy enough not to tip when you reach for the switch.</p>'
                    .'<p>Sized for a bedside table or a sideboard: the shade sits at eye level when you are sitting up in bed.</p>',
                'points' => ['Solid travertine base', 'E27 bulb, max 40 W', '200 cm cord with inline switch'],
                'specs' => [
                    'Materials' => 'Honed travertine, brushed brass, natural linen shade',
                    'Electrical' => 'E27, max 40 W. Bulb not included. 200 cm cord with inline switch, Indonesian plug.',
                ],
                'pairs' => ['BED02', 'CHR02', 'STO01'],
            ],
            [
                'code' => 'DEC01',
                'title' => 'Lengkung Floor Mirror',
                'category' => 'lighting-decor',
                'brand' => 'furnishop',
                'tags' => [],
                'featured' => false,
                'days' => 30,
                'finishes' => ['natural-teak', 'smoked-teak'],
                'angles' => ['room' => 'in a bedroom', 'detail' => 'arched teak frame detail'],
                'sizes' => [
                    'Standard' => ['price' => 3450000, 'weight' => 18000, 'dims' => '80 × 3 × 185 cm'],
                ],
                'compare' => null,
                'stock' => [],
                'excerpt' => 'A full-length arched mirror in a slim solid teak frame.',
                'description' => '<p>A full-length mirror with an arched top, framed in solid teak bent and laminated in our workshop. It leans against the wall at a slight angle, or can be hung flat.</p>'
                    .'<p>The glass is 5 mm thick with a safety backing film. A wall strap is included for leaning use.</p>',
                'points' => ['80 × 185 cm', '5 mm glass with safety backing', 'Wall strap and hanging fixings included'],
                'specs' => [
                    'Materials' => 'Solid teak frame, 5 mm mirror glass with safety film',
                    'Mounting' => 'Lean or hang. Wall strap and two hanging cleats included.',
                ],
                'pairs' => ['BED01', 'BED02', 'STO01'],
            ],
        ];
    }

    protected function products(): void
    {
        if (Variant::query()->where('sku', 'like', self::SKU_PREFIX.'%')->exists()) {
            return;
        }

        $finishes = self::finishes();
        $catalog = self::catalog();
        $entries = [];

        foreach ($catalog as $idx => $p) {
            $sku = self::SKU_PREFIX.$p['code'];
            $code = strtolower($p['code']);
            $multiSize = count($p['sizes']) > 1;

            $images = [];
            foreach ($p['finishes'] as $finishSlug) {
                $images[$finishSlug] = $this->productImage("{$code}-{$finishSlug}", "{$p['title']} in {$finishes[$finishSlug]['label']}");
            }
            $mainFinish = $p['finishes'][0];
            $gallery = [$images[$mainFinish]];
            foreach ($p['angles'] as $angle => $label) {
                $gallery[] = $this->productImage("{$code}-{$angle}", "{$p['title']}, {$label}");
            }
            foreach (array_slice($p['finishes'], 1) as $finishSlug) {
                $gallery[] = $images[$finishSlug];
            }

            $options = [[
                'id' => 'color',
                'name' => 'Finish',
                'taxonomy' => 'colors',
                'values' => array_map(fn (string $c): array => [
                    'id' => $c,
                    'term_id' => $this->terms["colors/{$c}"],
                ], $p['finishes']),
            ]];
            if ($multiSize) {
                $options[] = [
                    'id' => 'size',
                    'name' => 'Size',
                    'taxonomy' => 'sizes',
                    'values' => array_map(fn (string $s): array => [
                        'id' => Str::slug($s),
                        'term_id' => $this->terms['sizes/size-'.Str::slug($s)],
                    ], array_keys($p['sizes'])),
                ];
            }

            $variants = [];
            $firstPrice = reset($p['sizes'])['price'];
            foreach ($p['finishes'] as $finishSlug) {
                foreach ($p['sizes'] as $size => $sizeData) {
                    $sizeSlug = Str::slug($size);
                    $key = $multiSize ? "{$finishSlug}/{$sizeSlug}" : $finishSlug;
                    $opts = ['color' => $finishSlug];
                    if ($multiSize) {
                        $opts['size'] = $sizeSlug;
                    }

                    $variants[] = [
                        'id' => Str::slug("{$p['code']}-{$finishSlug}".($multiSize ? "-{$sizeSlug}" : '')),
                        'sku' => $sku.'-'.strtoupper(implode('', array_map(static fn (string $w): string => substr($w, 0, 2), explode('-', $finishSlug))))
                            .($multiSize ? '-'.strtoupper(str_replace('-', '', $sizeSlug)) : ''),
                        'options' => $opts,
                        'price' => $sizeData['price'],
                        'compare_at_price' => $p['compare'] !== null ? $p['compare'] + ($sizeData['price'] - $firstPrice) : null,
                        'weight' => $sizeData['weight'],
                        'image' => $images[$finishSlug],
                        'track_stock' => true,
                        'initial_stock' => $p['stock'][$key] ?? 6,
                    ];
                }
            }

            $dimensions = $multiSize
                ? implode('; ', array_map(static fn (string $s, array $d): string => "{$s}: {$d['dims']}", array_keys($p['sizes']), $p['sizes']))
                : reset($p['sizes'])['dims'];
            $weights = implode(' / ', array_map(static fn (array $d): string => rtrim(rtrim(number_format($d['weight'] / 1000, 1), '0'), '.').' kg', $p['sizes']));

            $specs = [['label' => 'Dimensions (W × D × H)', 'value' => $dimensions]];
            foreach ($p['specs'] as $label => $value) {
                $specs[] = ['label' => $label, 'value' => $value];
            }
            $specs[] = ['label' => 'Weight', 'value' => $weights];
            $specs[] = ['label' => 'Made in', 'value' => $p['brand'] === 'studio-batu' ? 'Yogyakarta, Indonesia' : 'Jepara and Bandung, Indonesia'];

            $data = [
                'excerpt' => $p['excerpt'],
                'description' => $p['description']
                    .'<ul>'.implode('', array_map(static fn (string $point): string => '<li><p>'.e($point).'</p></li>', $p['points'])).'</ul>',
                'gallery' => $gallery,
                'specifications' => $specs,
                'commerce_information' => [
                    [
                        'title' => 'Delivery',
                        'presentation' => 'accordion',
                        'content' => '<p>In-stock pieces leave our Bandung warehouse in 2–4 working days. Delivery takes 1–3 working days in West Java and Jakarta, 3–6 elsewhere in Java, and 5–8 to Bali.</p>'
                            .'<p>Our two-person team carries the piece to the room you choose, assembles it and takes the packaging away. This is free on orders over '.FreeDelivery::PLACEHOLDER.'; below that, the rate is calculated by weight at checkout. We deliver to Java and Bali only.</p>',
                    ],
                    [
                        'title' => 'Returns and warranty',
                        'presentation' => 'accordion',
                        'content' => '<p>Return an in-stock piece within 14 days of delivery if it is unused and in its original condition. We collect it for a flat Rp350.000 and refund the rest within 7 working days. Made-to-order pieces can only be returned if faulty.</p>'
                            .'<p>Solid wood frames and joints are covered by a 5-year structural warranty. Upholstery, stone and electrical parts are covered for 1 year.</p>',
                    ],
                ],
                'faq' => [
                    ['question' => 'Can I see the finishes before I order?', 'answer' => 'Yes. Visit the Dago showroom, or request up to five free fabric and wood samples by post through our contact form. They usually arrive in 3–5 working days.'],
                    ['question' => 'Will it fit through my door?', 'answer' => 'Check the dimensions and weight above against your narrowest doorway and stairwell. If you are unsure, send us a photo and measurements and we will confirm before you order.'],
                ],
            ];

            if ($multiSize) {
                $data['commerce_presentation'] = [
                    'size_guide_visibility' => 'show',
                    'size_guide_presentation' => 'popup',
                ];
                $data['size_guide'] = '<table><thead><tr><th>Size</th><th>W × D × H</th><th>Weight</th><th>Notes</th></tr></thead><tbody>'
                    .implode('', array_map(static fn (string $s, array $d): string => '<tr><td>'.e($s).'</td><td>'.e($d['dims']).'</td><td>'.e(rtrim(rtrim(number_format($d['weight'] / 1000, 1), '0'), '.')).' kg</td><td>'.e($d['note'] ?? '').'</td></tr>', array_keys($p['sizes']), $p['sizes']))
                    .'</tbody></table>';
            }

            $value = [
                'type' => 'variable',
                'featured' => $p['featured'],
                'options' => $options,
                'variants' => $variants,
                'tiers' => $p['tiers'] ?? [],
            ];

            $terms = [
                config('commerce.catalog.category_taxonomy', 'product_categories').'/'.$p['category'],
                config('commerce.catalog.brand_taxonomy', 'brands').'/'.$p['brand'],
                ...array_map(static fn (string $t): string => config('commerce.catalog.tag_taxonomy', 'product_tags').'/'.$t, $p['tags']),
            ];

            $entries[$p['code']] = $this->productEntry($p['title'], $value, $data, $terms, now()->subDays($p['days'])->subMinutes($idx));
        }

        $this->relateProducts($catalog, $entries);
    }

    /**
     * Showcase sets (Commerce >= 0.6.46 bundles): pieces bought together for less than separately, the shopper picking
     * each piece's finish (and size) on the set's page. Priced from the pieces, so they follow the catalogue's prices.
     *
     * @return list<array{sku: string, title: string, category: string, scene: string, pricing: string, value: int, items: list<array{0: string, 1: int}>, excerpt: string, description: string}>
     */
    public static function sets(): array
    {
        return [
            [
                'sku' => self::SKU_PREFIX.'SET-DINING',
                'title' => 'Surya Dining Set',
                'category' => 'dining',
                'scene' => 'dining',
                'pricing' => 'percent_off',
                'value' => 1200, // 12% off the pieces
                'items' => [[self::SKU_PREFIX.'DIN01-NATE-160CM', 1], [self::SKU_PREFIX.'DIN02-NATE', 6]],
                'excerpt' => 'The Surya table with six Aruna chairs, for less than the pieces cost separately. Pick the finish and the length.',
                'description' => '<p>Everything for a dining room for six: the solid teak Surya table and six Aruna chairs with upholstered seats. Choose natural or smoked teak for the table and the chairs, and a longer table if you seat more people at the ends.</p>',
            ],
            [
                'sku' => self::SKU_PREFIX.'SET-BEDROOM',
                'title' => 'Teduh Bedroom Set',
                'category' => 'bedroom',
                'scene' => 'bedroom',
                'pricing' => 'amount_off',
                'value' => 2000000, // Rp 2.000.000 off the pieces
                'items' => [[self::SKU_PREFIX.'BED01-NATE-QUEEN', 1], [self::SKU_PREFIX.'BED02-NATE', 2]],
                'excerpt' => 'The Teduh bed with a Rimba bedside table on each side, for less than the pieces cost separately.',
                'description' => '<p>The low teak Teduh platform bed with a pair of Rimba bedside tables. Pick queen or king, and natural or smoked teak for the bed and the tables.</p>',
            ],
            [
                'sku' => self::SKU_PREFIX.'SET-LIVING',
                'title' => 'Senja Living Set',
                'category' => 'living-room',
                'scene' => 'living-room',
                'pricing' => 'percent_off',
                'value' => 1000, // 10% off the pieces
                'items' => [[self::SKU_PREFIX.'SOF01-OALI-3SEATER', 1], [self::SKU_PREFIX.'TBL01-TR', 1]],
                'excerpt' => 'The Senja sofa with the Lembah travertine coffee table, for less than the pieces cost separately.',
                'description' => '<p>The Senja sofa in the linen and size you choose, with the honed travertine Lembah coffee table in front of it.</p>',
            ],
        ];
    }

    /** Seeds sets(): skipped once they exist, or while a piece is missing. */
    protected function bundles(): void
    {
        foreach (self::sets() as $idx => $set) {
            if (Variant::query()->where('sku', $set['sku'])->exists()) {
                continue;
            }
            $items = [];
            $gallery = [$this->scene($set['scene'], $set['title'].' in a furnished room')];
            foreach ($set['items'] as [$sku, $quantity]) {
                $variant = Variant::query()->with('product')->where('sku', $sku)->first();
                if ($variant === null) {
                    continue 2;
                }
                $items[] = ['variant_id' => $variant->id, 'quantity' => $quantity, 'choose' => true];
                if ($variant->image_asset_id !== null) {
                    $gallery[] = (int) $variant->image_asset_id;
                }
            }
            $value = [
                'type' => 'bundle',
                'featured' => false,
                'variants' => [['id' => 'set', 'sku' => $set['sku'], 'price' => 0, 'track_stock' => false]],
                'bundle' => ['pricing' => $set['pricing'], 'value' => $set['value'], 'items' => $items],
            ];
            $data = [
                'excerpt' => $set['excerpt'],
                'description' => $set['description'],
                'gallery' => array_values(array_unique($gallery)),
            ];
            $terms = [
                config('commerce.catalog.category_taxonomy', 'product_categories').'/'.$set['category'],
                config('commerce.catalog.brand_taxonomy', 'brands').'/furnishop',
            ];
            $this->productEntry($set['title'], $value, $data, $terms, now()->subDays(3)->subMinutes($idx));
        }
    }

    /**
     * Link each product to four related pieces: what it is styled with, then the same room, then best sellers.
     *
     * @param  list<array<string, mixed>>  $catalog
     * @param  array<string, Entry>  $entries
     */
    protected function relateProducts(array $catalog, array $entries): void
    {
        $departmentOf = [
            'sofas' => 'living', 'chairs' => 'living', 'coffee-tables' => 'living',
            'dining-tables' => 'dining', 'dining-chairs' => 'dining',
            'beds' => 'bedroom', 'nightstands' => 'bedroom',
            'storage-cabinets' => 'storage', 'lighting-decor' => 'storage',
        ];

        foreach ($catalog as $p) {
            $sameRoom = array_values(array_map(
                static fn (array $other): string => $other['code'],
                array_filter($catalog, static fn (array $other): bool => $other['code'] !== $p['code']
                    && $departmentOf[$other['category']] === $departmentOf[$p['category']])
            ));
            $bestSellers = array_values(array_map(
                static fn (array $other): string => $other['code'],
                array_filter($catalog, static fn (array $other): bool => $other['code'] !== $p['code'] && $other['featured'])
            ));
            $related = array_slice(array_values(array_unique([...$p['pairs'], ...$sameRoom, ...$bestSellers])), 0, 4);

            $translation = $entries[$p['code']]->mainTranslation();
            if ($translation === null) {
                continue;
            }

            $draft = app(SaveDraft::class)->handle($translation, [
                'title' => (string) $translation->title,
                'slug' => (string) $translation->slug,
                'data' => [
                    'related_products' => array_map(static fn (string $c): int => $entries[$c]->id, $related),
                    'upsells' => [],
                ],
            ]);
            app(PublishEntry::class)->handle($draft);
        }
    }

    protected function shipping(): void
    {
        $existing = ShippingZone::query()->where('name', 'Java & Bali')->first();
        if ($existing !== null) {
            $this->biteship($existing);

            return;
        }

        $java = ShippingZone::query()->create(['name' => 'Java & Bali', 'position' => 0]);
        foreach (['31', '32', '33', '34', '35', '36', '51'] as $province) {
            $java->regions()->create(['country' => 'ID', 'region_code' => $province]);
        }
        $java->methods()->create([
            'type' => 'weight',
            'title' => ['en' => 'Two-person delivery and placement'],
            'etd' => ['en' => '3–8 working days'],
            'active' => true,
            'settings' => ['mode' => 'per_kg', 'price_per_kg' => 8000, 'tolerance' => 500, 'max_subtotal' => self::FREE_DELIVERY_MINIMUM - 1],
        ]);
        $java->methods()->create([
            'type' => 'free',
            'title' => ['en' => 'Free delivery and placement'],
            'etd' => ['en' => '3–8 working days'],
            'active' => true,
            'settings' => ['requires' => 'min_subtotal', 'min_subtotal' => self::FREE_DELIVERY_MINIMUM],
        ]);
        $java->methods()->create([
            'type' => 'pickup',
            'title' => ['en' => 'Collect from the Dago showroom'],
            'active' => true,
            'settings' => ['cost' => 0, 'locations' => [
                ['name' => 'Furnishop Dago', 'address' => self::SHOWROOM_ADDRESS, 'instructions' => 'Bring your order number. We help load your car. Open daily 09:00–19:00 WIB.'],
            ]],
        ]);
        $this->biteship($java);
    }

    /**
     * Live courier and cargo rates (sunrice/commerce-biteship), after the store's own delivery and
     * pickup. Parcels leave from the store address (the Dago studio = the Bandung warehouse, postal
     * code 40135), the courier asks for the store's name and landline. Couriers that take heavy,
     * bulky pieces: JNE (trucking), J&T Cargo, Sentral Cargo, Lion Parcel (big pack), and Lalamove
     * vans for same-day Bandung (quoted once the store and the customer have map coordinates).
     * Made once; switched off until BITESHIP_API_KEY is set (no key = no rates anyway).
     */
    protected function biteship(ShippingZone $zone): void
    {
        if (! class_exists(\Sunrice\CommerceBiteship\BiteshipShipping::class) || $zone->methods()->where('type', 'biteship')->exists()) {
            return;
        }
        $zone->methods()->create([
            'type' => 'biteship',
            'title' => ['en' => 'Courier and cargo (Biteship)'],
            'active' => filled(config('commerce-biteship.api_key')),
            'position' => (int) $zone->methods()->max('position') + 1,
            'settings' => [
                'couriers' => ['jne', 'jntcargo', 'sentralcargo', 'lion', 'lalamove'],
                'booking' => 'manual',
                'collection' => 'pickup',
                'insurance' => true,
                'label' => 'store',
                'label_paper' => '10x15cm',
                'category' => 'home_accessories',
            ],
        ]);
    }

    protected function payments(): void
    {
        $settings = app(StoreSettings::class);
        $payments = (array) ($settings->stored()['payments'] ?? []);
        $payments['methods']['bank_transfer'] = [
            ...(array) ($payments['methods']['bank_transfer'] ?? []),
            'active' => true,
            'title' => ['en' => 'Bank transfer (BCA or Mandiri)'],
            'description' => ['en' => 'Transfer within 24 hours of ordering. We confirm payment and schedule your delivery within one working day.'],
            'accounts' => [
                ['bank' => 'bca', 'number' => '7770 889 120', 'holder' => 'PT Furnishop Atelier Indonesia'],
                ['bank' => 'mandiri', 'number' => '131 000 889 2026', 'holder' => 'PT Furnishop Atelier Indonesia'],
            ],
            'unique_code' => 'add',
            'confirmation' => 'optional',
            'deadline_hours' => 24,
        ];
        $payments['methods']['cod'] = [
            ...(array) ($payments['methods']['cod'] ?? []),
            'active' => true,
            'title' => ['en' => 'Pay on delivery'],
            'description' => ['en' => 'Jakarta, Banten and West Java only. Pay the delivery team by card or QRIS.'],
            'provinces' => ['31', '32', '36'],
            // Our own team collects the money: never with Biteship couriers.
            'shipping_methods' => ['weight', 'free', 'pickup'],
        ];
        $payments['order'] = ['bank_transfer', 'cod'];
        $settings->saveSection('payments', $payments);
    }

    /**
     * Loyalty points (Commerce 0.6.42): 2% back on everything, 5% on sofas, at most 500.000 points an order,
     * points expire after a year with a reminder 14 days before; spending from 10.000 points, at most 30% of
     * an order, in whole thousands; 10.000 points for signing up and 5.000 for a review of a purchase. A
     * "Double points weekend" rule is left switched off as an example to schedule.
     */
    protected function loyalty(): void
    {
        app(ToggleFeature::class)->handle('loyalty', true);
        $settings = app(StoreSettings::class);
        app(SaveStoreSettings::class)->handle('loyalty', [
            ...$settings->section('loyalty'),
            'earn_percent' => 2,
            'max_points' => 500000,
            'expiry_days' => 365,
            'expiry_reminder_days' => 14,
            'show_on_product' => true,
            'redeem_min_points' => 10000,
            'redeem_max_percent' => 30,
            'redeem_step' => 1000,
            'bonus_signup' => 10000,
            'bonus_review' => 5000,
            'bonus_review_verified' => true,
        ]);
        $rules = app(SaveLoyaltyRule::class);
        $sofas = TermTranslation::query()->where('slug', 'sofas')
            ->where('taxonomy_id', Taxonomy::query()->where('handle', 'product_categories')->value('id'))->value('term_id');
        // Shoppers read the name in My Account → Points as "Sofas: 5%".
        if ($sofas !== null && ! LoyaltyRule::query()->whereIn('name', ['Sofas', 'Sofas earn 5%'])->exists()) {
            $rules->handle($rules->blank(), [...$rules->values($rules->blank()), 'name' => 'Sofas', 'type' => 'rate', 'percent' => 5,
                'targets' => [['type' => 'term', 'id' => (int) $sofas]], 'priority' => 10]);
        }
        if (! LoyaltyRule::query()->where('name', 'Double points weekend')->exists()) {
            $rules->handle($rules->blank(), [...$rules->values($rules->blank()), 'name' => 'Double points weekend', 'active' => false, 'type' => 'multiplier', 'multiplier' => 2]);
        }
    }

    protected function promotions(): void
    {
        $voucher = app(SaveVoucher::class);
        if (! Voucher::query()->where('code', 'FURNI10')->exists()) {
            $voucher->handle($voucher->blank(), [
                ...$voucher->values($voucher->blank()),
                'name' => 'First order: 10% off',
                'code' => 'FURNI10',
                'type' => 'percent',
                'percent' => 10,
                'max_discount' => 1500000,
                'min_subtotal' => 3000000,
            ]);
        }
        $this->showcaseVouchers();
    }

    /**
     * Demo vouchers shoppers can see (Commerce >= 0.6.37): store voucher badges on product pages, the
     * "See store vouchers" list and best-voucher suggestion in the cart, a spend-tier progress bar
     * and a buy-2-get-1 on lighting. Each is made once (by code or name), so a rerun keeps edits.
     */
    protected function showcaseVouchers(): void
    {
        $save = app(SaveVoucher::class);
        $make = function (string $code, bool $automatic, array $values) use ($save): void {
            $exists = $automatic
                ? Voucher::query()->where('automatic', true)->where('name', $values['name'])->exists()
                : Voucher::query()->where('code', $code)->exists();
            if (! $exists) {
                $blank = $save->blank($automatic);
                $save->handle($blank, [...$save->values($blank), 'code' => $automatic ? null : $code, 'show_on_storefront' => true, ...$values]);
            }
        };
        $make('WELCOME10', false, [
            'name' => 'Welcome: 10% off your first order',
            'description' => "For your first order with us, on everything in the shop. One use per customer.",
            'type' => 'percent', 'percent' => 10, 'max_discount' => 1000000,
            'audience' => 'first_order', 'usage_limit_per_customer' => 1,
        ]);
        $make('ONGKIR', false, [
            'name' => 'Free delivery from Rp5.000.000',
            'description' => 'Free delivery on orders from Rp5.000.000. Works with one other code.',
            'type' => 'free_shipping', 'amount' => null, 'min_subtotal' => 5000000,
        ]);
        $make('', true, [
            'name' => 'Belanja 20jt: save up to 10%',
            'description' => 'Spend Rp10.000.000 and save 5%; spend Rp20.000.000 and save 10% (up to Rp3.000.000). Applied in your bag by itself.',
            'type' => 'percent', 'percent' => null, 'max_discount' => 3000000, 'priority' => 10,
            'tiers' => [['min_subtotal' => 10000000, 'percent' => 5], ['min_subtotal' => 20000000, 'percent' => 10]],
        ]);
        $lighting = $this->terms['product_categories/lighting-decor']
            ?? TermTranslation::query()->where('slug', 'lighting-decor')->value('term_id');
        if ($lighting !== null) {
            $make('LAMPU3', false, [
                'name' => 'Lighting & mirrors: buy 2, get 1 free',
                'description' => 'Buy any 2 lamps or mirrors and the third (the lowest priced) is free.',
                'type' => 'buy_x_get_y',
                'bxgy' => ['buy_qty' => 2, 'get_qty' => 1, 'get_type' => 'free', 'buy_targets' => [['type' => 'term', 'id' => (int) $lighting, 'label' => 'Lighting & Mirrors']], 'get_targets' => []],
            ]);
        }
    }

    /**
     * Marketing automations a furniture store would run, saved as drafts (Shop → Marketing →
     * Automations; turn each on there). They only ever email customers who accept marketing,
     * keep quiet hours on Jakarta's clock and a frequency cap, and stop once the customer orders.
     */
    protected function automations(): void
    {
        if (! class_exists(SaveCampaign::class) || ! class_exists(Campaign::class)) {
            return;
        }
        $voucher = app(SaveVoucher::class);
        if (! Voucher::query()->where('code', 'FURNI-COMEBACK5')->exists()) {
            $voucher->handle($voucher->blank(), [
                ...$voucher->values($voucher->blank()),
                'name' => 'Come back: 5% off',
                'code' => 'FURNI-COMEBACK5',
                'type' => 'percent',
                'percent' => 5,
                'max_discount' => 1000000,
            ]);
        }
        $sending = ['quiet_hours' => ['enabled' => true, 'start' => '21:00', 'end' => '08:00', 'timezone' => 'Asia/Jakarta'], 'frequency_cap' => ['emails' => 3, 'days' => 7]];
        foreach (self::automationTemplates() as $automation) {
            if (Campaign::query()->where('type', 'automation')->where('name', $automation['name'])->exists()) {
                continue;
            }
            app(SaveCampaign::class)->handle(new Campaign(['type' => 'automation', 'status' => 'draft']), [...$sending, ...$automation]);
        }
    }

    /** @return array<int, array<string, mixed>> SaveCampaign input for each automation */
    public static function automationTemplates(): array
    {
        $email = fn (string $subject, string $preheader, string $body, string $button = '', string $url = '') => ['en' => [
            'subject' => $subject, 'preheader' => $preheader, 'body' => $body, 'button_label' => $button, 'button_url' => $url,
        ]];

        return [
            ['name' => 'Abandoned cart: 1 hour', 'trigger' => 'abandoned_cart', 'delay' => 1, 'content' => $email(
                'Your {store_name} pieces are waiting',
                'We saved your bag for you.',
                '<p>Hi {first_name|there},</p><p>You left these in your bag:</p>{cart_items}<p>Every piece is made to order in our Jepara workshop, so stock of each finish is small. Have a question about size, fabric or delivery? Just reply to this email.</p>',
                'Back to my bag', '{cart_url}')],
            ['name' => 'Abandoned cart: 24 hours, with 5% off', 'trigger' => 'abandoned_cart', 'delay' => 24, 'voucher_code' => 'FURNI-COMEBACK5', 'content' => $email(
                'Still thinking it over? Here is 5% off',
                'Use {voucher_code} on the pieces in your bag.',
                '<p>Hi {first_name|there},</p><p>Your bag is still saved. To help you decide, here is <strong>5% off</strong> with the code <strong>{voucher_code}</strong>, already applied when you open your bag from this email:</p>{cart_items}',
                'Open my bag with 5% off', '{cart_url}')],
            ['name' => 'Welcome', 'trigger' => 'welcome', 'delay' => 1, 'voucher_code' => 'FURNI10', 'content' => $email(
                'Welcome to {store_name}, {first_name|friend}',
                'Solid teak, made in Java. Here is 10% off your first order.',
                '<p>Hi {first_name|there},</p><p>Thanks for joining {store_name}. We make sofas, tables, beds and storage from solid teak in our own workshop in Jepara and upholster them in Bandung.</p><p>As a welcome, use <strong>{voucher_code}</strong> for 10% off your first order over Rp3 million.</p><p>Visit our showroom in Dago any day from 09:00 to 19:00 to sit on everything first.</p>',
                'Shop the collection', '{store_url}')],
            ['name' => 'Welcome: no first order after 7 days', 'trigger' => 'first_order', 'delay' => 7, 'voucher_code' => 'FURNI10', 'content' => $email(
                'Need help choosing, {first_name|friend}?',
                'Measurements, fabrics and delivery: we are happy to help.',
                '<p>Hi {first_name|there},</p><p>Choosing furniture online is hard. Send us your room size or a photo and we will suggest pieces that fit, or book a visit to our Dago showroom.</p><p>Your welcome code <strong>{voucher_code}</strong> still gives 10% off your first order over Rp3 million.</p>',
                'Browse sofas and tables', '{store_url}')],
            ['name' => 'Review request: 5 days after delivery', 'trigger' => 'review_request', 'delay' => 5, 'content' => $email(
                'How is your new {store_name} piece?',
                'A short review helps other people choose.',
                '<p>Hi {first_name|there},</p><p>Your order {order_number} has had a few days to settle in. How do you like it? A short review, a photo of it at home, helps other shoppers choose and helps our workshop improve.</p>{review_items}<p>Something not right? Reply to this email and we will make it right.</p>')],
            ['name' => 'Win back: 90 days', 'trigger' => 'win_back', 'delay' => 90, 'voucher_code' => 'FURNI-COMEBACK5', 'content' => $email(
                'New from the workshop, {first_name|friend}',
                'New finishes and pieces since your last order, and 5% off.',
                '<p>Hi {first_name|there},</p><p>It has been a while since your last order. Since then our workshop has added new finishes and pieces for living, dining and bedroom.</p><p>Use <strong>{voucher_code}</strong> for 5% off anything new.</p>',
                'See what is new', '{store_url}')],
            ['name' => 'Wishlist price drop', 'trigger' => 'price_drop', 'delay' => 5, 'content' => $email(
                'A piece you saved is now cheaper',
                'Prices dropped on your wishlist.',
                '<p>Hi {first_name|there},</p><p>Good news: pieces in your wishlist at {store_name} cost less now.</p>{wishlist_items}<p>Sale prices and stock of each finish are limited.</p>',
                'See my wishlist', '{wishlist_url}')],
        ];
    }

    /** public/images/email-logo.png (the wordmark at 3×, transparent) as a media file, once. */
    protected function emailLogo(): int
    {
        $existing = Media::query()->where('filename', 'furnishop-email-logo.png')->value('id');
        if ($existing !== null) {
            return (int) $existing;
        }
        $this->folder ??= (int) (MediaFolder::query()->where('name', 'Furnishop')->whereNull('parent_id')->value('id')
            ?? app(SaveMediaFolder::class)->handle('Furnishop')->id);
        $tmp = tempnam(sys_get_temp_dir(), 'furni');
        copy(self::storePath('public/images/email-logo.png'), (string) $tmp);
        $media = app(UploadMedia::class)->handle(new UploadedFile((string) $tmp, 'furnishop-email-logo.png', 'image/png', null, true),
            ['folder_id' => $this->folder, 'alt' => 'Furnishop', 'title' => 'Furnishop email logo']);
        @unlink((string) $tmp);

        return $media->id;
    }

    /**
     * Showcase flash sales (Commerce 0.6.43): one running for a week (living room and bedroom pieces, with caps
     * so the product pages show "Only N left at this price" and a sold bar once orders come in) and one
     * announced two days ahead (countdown + "Remind me"). Times are midnight and 22:00 in the store's timezone.
     * Seeded once: an install that already has a FURNI- sale keeps its own.
     */
    public function flashSales(): void
    {
        if (! commerce_feature('flash_sales') || FlashSale::query()->where('slug', 'like', 'furni-%')->exists()) {
            return;
        }
        $products = fn (array $titles): array => Product::query()->whereNull('removed_at')
            ->whereIn('entry_id', EntryTranslation::query()->whereIn('title', $titles)->select('entry_id'))
            ->get()->keyBy(fn (Product $product) => EntryTranslation::query()->where('entry_id', $product->entry_id)->whereIn('title', $titles)->value('title'))->all();
        $item = fn (?Product $product, int $percent, ?int $cap, ?int $perCustomer = null): ?array => $product === null ? null : [
            'target' => [['type' => 'product', 'id' => $product->id]], 'discount_type' => 'percent_off', 'percent' => $percent,
            'quantity_limit' => $cap, 'per_customer_limit' => $perCustomer,
        ];
        $local = now(config('app.timezone'));
        $save = app(SaveFlashSale::class);
        $running = $products(['Kala Lounge Chair', 'Lembah Coffee Table', 'Rimba Bedside Table']);
        $upcoming = $products(['Teduh Bed', 'Bumi Reading Armchair']);
        $sales = [
            [
                'name' => 'Year-End Flash Sale', 'slug' => 'furni-year-end', 'badge' => null,
                'description' => ['en' => 'A week of quiet savings on pieces for the living room and bedroom, while the sale stock lasts.',
                    'id' => 'Seminggu harga spesial untuk ruang keluarga dan kamar tidur, selama stok flash sale masih ada.'],
                'dates' => ['start' => $local->copy()->startOfDay()->toIso8601String(), 'end' => $local->copy()->addDays(7)->setTime(22, 0)->toIso8601String()],
                'items' => array_values(array_filter([
                    $item($running['Kala Lounge Chair'] ?? null, 15, 6),
                    $item($running['Lembah Coffee Table'] ?? null, 20, 5),
                    $item($running['Rimba Bedside Table'] ?? null, 25, 8, 2),
                ])),
            ],
            [
                'name' => 'Bedroom Flash Sale', 'slug' => 'furni-bedroom', 'badge' => null,
                'description' => ['en' => 'One day only: the Teduh bed and the Bumi reading armchair at their lowest price of the year.',
                    'id' => 'Hanya sehari: ranjang Teduh dan kursi baca Bumi dengan harga terendah tahun ini.'],
                'dates' => ['start' => $local->copy()->addDays(2)->startOfDay()->toIso8601String(), 'end' => $local->copy()->addDays(3)->startOfDay()->toIso8601String()],
                'items' => array_values(array_filter([
                    $item($upcoming['Teduh Bed'] ?? null, 15, 4, 1),
                    $item($upcoming['Bumi Reading Armchair'] ?? null, 20, 4, 1),
                ])),
            ],
        ];
        foreach ($sales as $sale) {
            if ($sale['items'] === []) {
                continue;
            }
            $save->handle($save->blank(), [...$save->values($save->blank()), ...$sale, 'active' => true,
                'show_countdown' => true, 'show_progress' => true, 'show_teaser' => true]);
        }
    }

    protected function pages(): void
    {
        $pages = Collection::query()->where('handle', 'pages')->firstOrFail();
        $email = self::STORE_EMAIL;

        $home = $this->page($pages, 'home', 'Home', [
            'hero_eyebrow' => 'Made in Jepara · Upholstered in Bandung',
            'hero_title' => 'Solid teak furniture, made in Java.',
            'hero_text' => 'Sofas, dining tables, beds and storage from our own workshop.',
            'hero_image' => $this->scene('living-room', 'Senja sofa in oatmeal linen with the Lembah travertine coffee table'),
            'hero_button' => 'Shop all furniture',
            'hero_link' => '/products',
            'hero_secondary_button' => 'Visit the showroom',
            'hero_secondary_link' => '/showroom',
            'hero_slides' => [
                [
                    'image' => $this->asset('room-dining-hero', self::storePath('public/images/dining-hero.webp'), 'A solid teak dining table and upholstered teak chairs under a linen pendant, a garden behind the window'),
                    'eyebrow' => 'Dining · Seats six to ten',
                    'title' => 'Tables made for long dinners.',
                    'text' => 'Solid teak tables in three lengths, and chairs to match.',
                    'button' => 'Shop dining',
                    'link' => '/products/category/dining',
                    'phone_focus' => 'center',
                ],
                [
                    'image' => $this->asset('room-bedroom-hero', self::storePath('public/images/bedroom-hero.webp'), 'A low teak platform bed with linen bedding and a teak bedside table beside a garden window'),
                    'eyebrow' => 'Bedroom · Teak and linen',
                    'title' => 'Low teak beds for slow mornings.',
                    'text' => 'Platform beds with linen headboards, bedside tables with dovetailed drawers.',
                    'button' => 'Shop bedroom',
                    'link' => '/products/category/bedroom',
                    'phone_focus' => 'right',
                ],
            ],
        ], 'home', 'cms.home');

        if (app(SiteSettings::class)->homepage !== $home->id) {
            app(SetHomepage::class)->handle($home);
        }
        app(SaveSettings::class)->handle(app(SiteSettings::class), [
            'name' => 'Furnishop',
            'description' => 'Solid teak furniture and linen upholstery, made in Jepara and Bandung. Delivered and placed by our own team across Java and Bali.',
        ]);
        // The share image for pages without one of their own (Settings → SEO): the living room, cropped to 1200×630.
        if (app(SiteSettings::class)->image === null) {
            app(SaveSettings::class)->handle(app(SiteSettings::class), ['image' => $this->shareImage()]);
        }

        $this->page($pages, 'about', 'About Furnishop', [
            'intro' => 'We started in 2014 with a small workshop in Jepara and one sofa design. We still make everything we sell.',
            'image' => $this->scene('workshop', 'A woodworker planing a teak board in the Furnishop workshop in Jepara'),
            'body' => '<p>Furnishop began when our founders, a furniture maker from Jepara and an upholsterer from Bandung, started building pieces for friends who could not find solid wood furniture that was simple, comfortable and fairly priced. Today twelve woodworkers build our frames, tables and cabinets in Jepara, and a team of six upholsters sofas and chairs at our studio in Dago, Bandung.</p>'
                .'<h2>What we make</h2><p>A short range of furniture, around fourteen pieces, that we refine rather than replace each season. Most pieces come in two finishes. Changes are small: a deeper seat, a stronger joint, a cover that is easier to wash.</p>'
                .'<h2>Who we work with</h2><p>Our travertine tops, lamp bases and linen pendants are made with Studio Batu, a family stone workshop in Yogyakarta. We buy teak only from SVLK-certified suppliers in Central and East Java.</p>',
        ]);

        $this->page($pages, 'materials-craft', 'Materials', [
            'intro' => 'What our furniture is made from, and why.',
            'image' => $this->scene('materials', 'Teak, linen, bouclé and travertine samples on a workbench'),
            'body' => '<h2>Teak</h2><p>All our wood is solid teak from SVLK-certified suppliers in Central and East Java. We kiln-dry it to 10–12% moisture so it stays stable in humid rooms and air-conditioned ones. Natural teak is finished in a clear hardwax oil and deepens to honey over the first year. Smoked teak is fumed with ammonia, which darkens the wood all the way through, so scratches do not show pale.</p>'
                .'<h2>Linen and bouclé</h2><p>Our sofa linen is 55% linen and 45% cotton, prewashed so it will not shrink when you wash the covers. The bouclé is 70% wool and 30% polyester, rated at 50,000 rubs, which is suitable for daily family use.</p>'
                .'<h2>Travertine</h2><p>Travertine is a limestone with natural pores. Studio Batu fills, hones and seals each piece. Expect variation in colour and small pits on the surface; that is the stone, not a fault.</p>'
                .'<h2>Samples</h2><p>We post up to five free samples of fabric and wood finishes anywhere in Indonesia. Request them through the contact form on our <a href="/showroom">showroom page</a>.</p>',
        ]);

        $this->page($pages, 'showroom', 'Showroom and contact', [
            'intro' => 'See every piece at our showroom in Dago, Bandung, or send us a message.',
            'image' => $this->scene('showroom', 'The Furnishop showroom in Dago, Bandung'),
            'body' => '<p>Our showroom is on the ground floor of our Bandung studio, at '.e(self::SHOWROOM_ADDRESS).'. Every piece in the catalogue is on the floor, in both finishes where we can fit them, along with fabric and wood samples to take home.</p>'
                .'<h2>Opening hours</h2><p>Daily, 09:00–19:00 WIB. Closed on national holidays. Free parking in front of the building.</p>'
                .'<h2>Contact</h2><p>Email <a href="mailto:'.$email.'">'.$email.'</a> or call or WhatsApp '.e(self::STORE_PHONE).'. We reply within one working day, Monday to Saturday.</p>',
        ]);

        $this->page($pages, 'care-warranty', 'Care and warranty', [
            'intro' => 'How to look after teak, linen, bouclé and travertine, and what our warranty covers.',
            'image' => $this->scene('care', 'Oiling a teak table top with a cloth'),
            'body' => '<h2>Teak</h2><p>Dust with a dry cloth. Wipe spills straight away with a damp cloth and dry the surface. Once a year, rub in a thin coat of hardwax oil with the care kit that comes with every wooden piece; you can buy refills from us.</p>'
                .'<h2>Linen covers</h2><p>Zip the covers off and wash them inside out on a cold, gentle cycle, or dry clean. Put them back on while slightly damp so they keep their shape.</p>'
                .'<h2>Bouclé</h2><p>Vacuum with a soft brush attachment. Blot spills; do not rub. For stains, use a professional upholstery cleaner.</p>'
                .'<h2>Travertine</h2><p>Use coasters and wipe spills quickly, especially wine, coffee and citrus. Clean with water and a pH-neutral soap. Reseal once a year.</p>'
                .'<h2>Warranty</h2><p>Solid wood frames and joints: 5 years. Upholstery, foam, stone and electrical parts: 1 year. The warranty covers manufacturing faults under normal home use. It does not cover wear, sun fading, or damage from water or heat. Email <a href="mailto:'.$email.'">'.$email.'</a> with your order number and photos to make a claim.</p>',
        ]);

        $free = FreeDelivery::PLACEHOLDER;
        $address = e(self::SHOWROOM_ADDRESS);
        $phone = e(self::STORE_PHONE);
        $contact = '<a href="mailto:'.$email.'">'.$email.'</a>';

        $starterReplacements = [
            'shipping-policy' => [
                'intro' => "Free delivery and placement in Java and Bali on orders of {$free} or more, by our own two-person teams.",
                'body' => '<h2>Where we deliver</h2><p>Jakarta, Banten, West Java, Central Java, Yogyakarta, East Java and Bali. We do not deliver to other islands yet. If you live elsewhere, email '.$contact.' and we will tell you whether your freight forwarder can collect from our Bandung warehouse.</p>'
                    .'<h2>Delivery options and costs</h2><ul>'
                    ."<li><strong>Free delivery and placement</strong> on orders of {$free} or more.</li>"
                    .'<li><strong>Two-person delivery and placement</strong> below that: Rp8.000 per kg of the order\'s shipping weight. Checkout shows the exact cost before you pay.</li>'
                    .'<li><strong>Collect from the Dago showroom</strong>, free, at '.$address.'. We message you when your order is ready. Open daily, 09:00–19:00 WIB.</li></ul>'
                    .'<h2>How long it takes</h2><p>In-stock pieces arrive 3–8 working days after payment: Bandung and Jakarta are the quickest, and Bali takes the longest. Made-to-order pieces and sold-out finishes take 6–8 weeks, and we confirm the date by WhatsApp when you order. The team calls you the day before to agree a two-hour window.</p>'
                    .'<h2>What the team does</h2><p>They carry the piece to the room you choose, assemble it and take the packaging away. Please measure doors, stairs and lifts before you order; dimensions are on every product page. If a piece cannot be brought in, the <a href="/terms-and-conditions">terms</a> explain what happens next.</p>'
                    .'<h2>Paying on delivery</h2><p>Pay on delivery, by card or QRIS, is available in Jakarta, Banten and West Java. Everywhere else, pay by bank transfer before we schedule the delivery.</p>'
                    .'<h2>Damage in transit</h2><p>Check each piece while the team is with you. If anything is damaged, we repair or replace it at no cost; see <a href="/returns-and-refunds">returns and refunds</a>.</p>',
            ],
            'returns-and-refunds' => [
                'intro' => '14 days to return in-stock pieces. Faults and delivery damage are always on us.',
                'body' => '<h2>Cancelling an order</h2><p>You can cancel from your account until the order is handed to the delivery team. After that, use the return below.</p>'
                    .'<h2>Changed your mind</h2><p>You can return an in-stock piece within 14 days of delivery if it is unused and in its original condition. Email '.$contact.' with your order number and we will book a collection. Collection costs a flat Rp350.000 in Java and Bali, deducted from your refund. Made-to-order pieces, such as a left-hand Dago sofa or a sold-out finish, cannot be returned unless they are faulty.</p>'
                    .'<h2>Damaged on arrival or faulty</h2><p>Check your piece while the delivery team is there. If you find damage later, tell us within 48 hours with photos. We repair, replace or refund it, and collect it at no cost. Faults that appear later are covered by our <a href="/care-warranty">warranty</a>.</p>'
                    .'<h2>Refunds</h2><p>Once we have collected and checked the piece, we refund by bank transfer to the account you give us, within 7 working days.</p>',
            ],
            'terms-and-conditions' => [
                'intro' => 'The terms that apply when you order from Furnishop.',
                'body' => '<h2>Who we are</h2><p>Furnishop is run by PT Furnishop Atelier Indonesia, '.$address.'. Email '.$contact.' or call '.$phone.'.</p>'
                    .'<h2>Prices and payment</h2><p>Prices are in Indonesian Rupiah. Bank transfer orders are confirmed when your payment arrives, and are cancelled if it has not arrived within 24 hours. Pay-on-delivery orders, in Jakarta, Banten and West Java, are paid to the delivery team by card or QRIS.</p>'
                    .'<h2>Natural materials</h2><p>Teak grain, linen texture and travertine colour vary from piece to piece and from the photographs. These variations are not faults.</p>'
                    .'<h2>Delivery</h2><p>Delivery times are estimates; see our <a href="/shipping-policy">delivery page</a>. You are responsible for checking that the piece fits through your doors, stairs and lifts. If our team cannot bring it in, we take it back to the warehouse and refund the order less the Rp350.000 collection fee.</p>'
                    .'<h2>Warranty and returns</h2><p>See our <a href="/care-warranty">care and warranty</a> and <a href="/returns-and-refunds">returns and refunds</a> pages.</p>',
            ],
            'privacy-policy' => [
                'intro' => 'What we collect about you, and what we do with it.',
                'body' => '<h2>What we collect</h2><p>Your name, email, phone number and delivery address when you create an account, place an order or contact us, and the items in your cart and wishlist. For bank transfers we see the sender name and account on your payment; we never see card details.</p>'
                    .'<h2>How we use it</h2><p>To process and deliver your order, to answer your questions, and, only if you ask us to, to send you news about new pieces. Our delivery team receives your name, address and phone number. We keep order records for as long as Indonesian tax law requires.</p>'
                    .'<h2>Cookies</h2><p>We use cookies to keep you signed in and to remember your cart. We do not use advertising cookies.</p>'
                    .'<h2>Your choices</h2><p>We never sell your data. You can update your details in your account, or email '.$contact.' to have your account deleted.</p>',
            ],
        ];

        foreach ($starterReplacements as $slug => $replacement) {
            // A draft has no slug yet, only a draft_slug.
            $translation = EntryTranslation::query()
                ->where('collection_id', $pages->id)
                ->where(static fn ($q) => $q->where('slug', $slug)->orWhere('draft_slug', $slug))
                ->first();
            // Commerce scaffolds these pages as drafts, so on a first run their text is in draft_data.
            $current = (array) ($translation?->draft_data ?: $translation?->data);
            if ($translation !== null && str_contains((string) ($current['body'] ?? ''), 'Starter text:')) {
                $draft = app(SaveDraft::class)->handle($translation, [
                    'title' => (string) ($translation->title ?? $translation->draft_title),
                    'slug' => (string) ($translation->slug ?? $translation->draft_slug),
                    'data' => [
                        ...$current,
                        ...$replacement,
                    ],
                ]);
                app(PublishEntry::class)->handle($draft);
            }
        }

        $drafts = EntryTranslation::query()
            ->where('collection_id', $pages->id)
            ->where('locale', Locales::default())
            ->where('status', 'draft')
            ->whereHas('entry')
            ->get();
        foreach ($drafts as $draft) {
            app(PublishEntry::class)->handle($draft);
        }

        $termsEntryId = EntryTranslation::query()
            ->where('collection_id', $pages->id)
            ->where('slug', 'terms-and-conditions')
            ->value('entry_id');
        if ($termsEntryId) {
            $settings = app(StoreSettings::class);
            $checkout = $settings->section('checkout');
            if (empty($checkout['terms_page'])) {
                app(SaveStoreSettings::class)->handle('checkout', [
                    ...$checkout,
                    'terms_page' => (int) $termsEntryId,
                ]);
            }
        }
    }

    protected function menus(): void
    {
        $catTax = (string) config('commerce.catalog.category_taxonomy', 'product_categories');

        $main = [
            [
                'term' => "{$catTax}/living-room",
                'labels' => ['en' => 'Living'],
                'children' => [
                    ['term' => "{$catTax}/sofas", 'labels' => ['en' => 'Sofas']],
                    ['term' => "{$catTax}/chairs", 'labels' => ['en' => 'Armchairs']],
                    ['term' => "{$catTax}/coffee-tables", 'labels' => ['en' => 'Coffee Tables']],
                ],
            ],
            [
                'term' => "{$catTax}/dining",
                'labels' => ['en' => 'Dining'],
                'children' => [
                    ['term' => "{$catTax}/dining-tables", 'labels' => ['en' => 'Dining Tables']],
                    ['term' => "{$catTax}/dining-chairs", 'labels' => ['en' => 'Dining Chairs']],
                ],
            ],
            [
                'term' => "{$catTax}/bedroom",
                'labels' => ['en' => 'Bedroom'],
                'children' => [
                    ['term' => "{$catTax}/beds", 'labels' => ['en' => 'Beds']],
                    ['term' => "{$catTax}/nightstands", 'labels' => ['en' => 'Bedside Tables']],
                ],
            ],
            [
                'term' => "{$catTax}/storage-lighting",
                'labels' => ['en' => 'Storage & Lighting'],
                'children' => [
                    ['term' => "{$catTax}/storage-cabinets", 'labels' => ['en' => 'Storage']],
                    ['term' => "{$catTax}/lighting-decor", 'labels' => ['en' => 'Lighting & Mirrors']],
                ],
            ],
            [
                'entry' => 'pages/showroom',
                'labels' => ['en' => 'Showroom'],
                'children' => [
                    ['entry' => 'pages/showroom', 'labels' => ['en' => 'Visit and contact']],
                    ['entry' => 'pages/about', 'labels' => ['en' => 'About us']],
                    ['entry' => 'pages/materials-craft', 'labels' => ['en' => 'Materials']],
                    ['entry' => 'pages/care-warranty', 'labels' => ['en' => 'Care and warranty']],
                ],
            ],
        ];

        $footer = [
            [
                'url' => '/products',
                'labels' => ['en' => 'Shop'],
                'children' => [
                    ['collection' => 'products', 'labels' => ['en' => 'All Furniture']],
                    ['term' => "{$catTax}/living-room", 'labels' => ['en' => 'Living Room']],
                    ['term' => "{$catTax}/dining", 'labels' => ['en' => 'Dining']],
                    ['term' => "{$catTax}/bedroom", 'labels' => ['en' => 'Bedroom']],
                    ['term' => "{$catTax}/storage-lighting", 'labels' => ['en' => 'Storage & Lighting']],
                    ['url' => '/brands', 'labels' => ['en' => 'Our makers']],
                ],
            ],
            [
                'url' => '/about',
                'labels' => ['en' => 'Furnishop'],
                'children' => [
                    ['entry' => 'pages/about', 'labels' => ['en' => 'About us']],
                    ['entry' => 'pages/materials-craft', 'labels' => ['en' => 'Materials']],
                    ['entry' => 'pages/showroom', 'labels' => ['en' => 'Showroom and contact']],
                ],
            ],
            [
                'url' => '/shipping-policy',
                'labels' => ['en' => 'Help'],
                'children' => [
                    ['entry' => 'pages/shipping-policy', 'labels' => ['en' => 'Delivery']],
                    ['entry' => 'pages/returns-and-refunds', 'labels' => ['en' => 'Returns']],
                    ['entry' => 'pages/care-warranty', 'labels' => ['en' => 'Care and warranty']],
                    ['entry' => 'pages/terms-and-conditions', 'labels' => ['en' => 'Terms']],
                    ['entry' => 'pages/privacy-policy', 'labels' => ['en' => 'Privacy']],
                ],
            ],
            [
                'url' => '/'.AccountRoutes::prefix(),
                'labels' => ['en' => 'Account'],
                'children' => [
                    ['url' => '/'.AccountRoutes::prefix(), 'labels' => ['en' => 'Sign in']],
                    ['url' => '/'.AccountRoutes::prefix().'/orders', 'labels' => ['en' => 'Your orders']],
                    ['url' => '/wishlist', 'labels' => ['en' => 'Saved pieces']],
                    ['url' => '/cart', 'labels' => ['en' => 'Cart']],
                ],
            ],
        ];

        Menu::query()->whereIn('handle', ['main', 'footer'])->delete();
        app(StructureImporter::class)->import([
            'sunrice' => 1,
            'menus' => [
                ['handle' => 'main', 'title' => 'Main menu', 'items' => $main],
                ['handle' => 'footer', 'title' => 'Footer menu', 'items' => $footer],
            ],
        ]);
    }

    protected function customerAndReviews(): void
    {
        $model = Staff::userModel();
        $customer = null;
        if (class_exists($model)) {
            $user = $model::query()->where('email', self::CUSTOMER_EMAIL)->first();
            if ($user === null) {
                /** @var Model&Authenticatable $user */
                $user = $model::query()->forceCreate([
                    'name' => 'Nadia Kusuma',
                    'email' => self::CUSTOMER_EMAIL,
                    'password' => Hash::make(self::CUSTOMER_PASSWORD),
                    'email_verified_at' => now(),
                ]);
                app(AssignDefaultRoles::class)->handle($user);
            }
            $customer = Customer::forUser($user);
            if ($customer->addresses()->doesntExist()) {
                $district = (string) (DB::table('commerce_regions')->where('parent_code', '32.73')->orderBy('code')->value('code') ?? '');
                app(SaveAddress::class)->handle($customer, array_filter([
                    'name' => 'Nadia Kusuma',
                    'phone' => '0812 8890 1234',
                    'country' => 'ID',
                    'province_code' => '32',
                    'city_code' => '32.73',
                    'district_code' => $district !== '' ? $district : null,
                    'line1' => 'Jl. Setiabudi No. 42',
                    'postal_code' => '40141',
                    'label' => 'Home',
                    'default_shipping' => true,
                    'default_billing' => true,
                ], static fn ($v) => $v !== null));
            }
            Auth::forgetGuards();
            app()->forgetScopedInstances();
        }

        $reviews = [
            ['SOF01', 5, 'Comfortable and easy to clean', 'We have two kids and a cat. The covers have been through the wash three times and still fit well. The seat is deep enough to curl up on.', 'Raka P.', 34],
            ['SOF01', 4, 'Good sofa, slightly firm at first', 'Firmer than the one we tried in the showroom, but it softened after a couple of weeks. Delivery team was on time and set it up quickly.', 'Nadia K.', 21],
            ['SOF01', 5, 'Worth the wait', 'Ordered the terracotta 3-seater. It arrived in the week they promised and the colour is warmer and richer than on screen. Very happy with it.', 'Yohanes T.', 58],
            ['SOF01', 5, 'Sturdy teak base', 'You can feel the solid frame when you sit down; nothing flexes. The linen softens nicely with use.', 'Ayu L.', 73],
            ['SOF01', 4, 'Lovely, but order a cover spare', 'The sofa itself is excellent. With a toddler at home I wish we had ordered a second set of covers from the start.', 'Fajar N.', 95],
            ['CHR01', 5, 'Our favourite chair', 'Low and wide in the best way. The bouclé is soft but hard-wearing, and the teak arms are a nice place to rest a cup.', 'Lestari M.', 44],
            ['CHR01', 4, 'Beautiful, a bit low for tall people', 'I am 185 cm and the seat is a touch low for me, my wife loves it. Finish and stitching are very good.', 'Hendra K.', 61],
            ['CHR01', 5, 'Bought a second one', 'Liked the first so much that we ordered a matching chair in charcoal for the other side of the fireplace.', 'Rina S.', 88],
            ['SOF02', 5, 'Fits our living room perfectly', 'I was worried about getting it up our stairs, but it comes in two parts and went up easily. The charcoal bouclé hides marks well.', 'Sari U.', 4],
            ['CHR01', 5, 'Nicer in person', 'The teak frame is beautifully finished and the cushions are firm in a good way. I sit in it every evening.', 'Dimas W.', 19],
            ['CHR02', 4, 'Great reading chair', 'Very comfortable for long reading sessions. The flat arms are useful. The sage linen is a little more grey than in the photos.', 'Maya R.', 12],
            ['DIN01', 5, 'Solid and steady', 'We ordered the 200 cm in natural teak. The top is thick, there is no wobble, and eight of us fit around it with room to spare.', 'Elena G.', 40],
            ['DIN02', 5, 'Light and comfortable', 'Bought six to go with the Surya table. Easy to move around and the seats are comfortable through a long dinner.', 'Budi S.', 37],
            ['BED01', 5, 'Quiet and well made', 'No creaks at all. Our 160 × 200 mattress fits exactly. Assembly took the team about half an hour.', 'Clara H.', 15],
            ['STO01', 4, 'Beautiful doors', 'The fluted doors are lovely and the soft-close works well. Took about a week longer than expected because we chose smoked teak.', 'Arman H.', 26],
            ['LGT01', 5, 'Soft light over the table', 'Exactly the warm, even light we wanted over our dining table. Our electrician shortened the cord in a few minutes.', 'Putri A.', 9],
        ];

        foreach ($reviews as $idx => [$code, $rating, $title, $body, $author, $daysAgo]) {
            $productId = (int) Variant::query()->where('sku', 'like', self::SKU_PREFIX.$code.'-%')->value('product_id');
            if ($productId === 0) {
                continue;
            }
            Review::query()->firstOrCreate(
                ['product_id' => $productId, 'body' => $body],
                [
                    'customer_id' => $idx === 1 ? $customer?->id : null,
                    'name' => $author,
                    'rating' => $rating,
                    'title' => $title,
                    'locale' => Locales::default(),
                    'status' => 'approved',
                    'created_at' => now()->subDays($daysAgo),
                ]
            );
            ProductRating::refresh($productId);
        }
    }

    /**
     * @param  array<string, mixed>  $value
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $terms
     */
    protected function productEntry(string $title, array $value, array $data, array $terms, \DateTimeInterface $publishedAt): Entry
    {
        $collection = Collection::query()->where('handle', (string) (config('commerce.catalog.collections', ['products'])[0] ?? 'products'))->firstOrFail();
        $byTaxonomy = [];
        foreach ($terms as $key) {
            [$tax, $slug] = explode('/', $key, 2);
            $byTaxonomy[$tax][] = $this->terms["{$tax}/{$slug}"];
        }

        return $this->publish($collection, $title, Str::slug($title), [
            ...$data,
            (string) config('commerce.catalog.field', 'product') => $value,
        ], terms: $byTaxonomy, publishedAt: $publishedAt);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function page(Collection $pages, string $slug, string $title, array $data, ?string $blueprint = null, ?string $template = null): Entry
    {
        $existing = EntryTranslation::query()
            ->where('collection_id', $pages->id)
            ->where(static fn ($q) => $q->where('slug', $slug)->orWhere('draft_slug', $slug))
            ->first();
        if ($existing !== null) {
            if ($template !== null) {
                app(SaveEntrySettings::class)->handle($existing->entry, ['template' => $template]);
            }

            return $existing->entry;
        }

        return $this->publish($pages, $title, $slug, $data, $blueprint, $template);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, list<int>>  $terms
     */
    protected function publish(
        Collection $collection,
        string $title,
        string $slug,
        array $data,
        ?string $blueprint = null,
        ?string $template = null,
        array $terms = [],
        ?\DateTimeInterface $publishedAt = null
    ): Entry {
        $input = ['title' => $title, 'slug' => $slug, 'data' => $data];
        $translation = app(CreateEntry::class)->handle($collection, [
            ...$input,
            'data' => $blueprint === null ? $data : [],
            'terms' => $terms === [] ? null : $terms,
        ]);
        $entry = $translation->entry;
        if ($blueprint !== null) {
            app(ChangeBlueprint::class)->handle($entry, $blueprint);
            $translation = app(SaveDraft::class)->handle($translation->fresh() ?? $translation, $input);
        }
        if ($template !== null) {
            app(SaveEntrySettings::class)->handle($entry, ['template' => $template]);
        }
        app(PublishEntry::class)->handle($translation->fresh() ?? $translation, $publishedAt);

        return $entry->fresh() ?? $entry;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function term(string $taxonomy, string $slug, string $name, array $data = [], ?int $parent = null): int
    {
        $model = Taxonomy::query()->where('handle', $taxonomy)->firstOrFail();
        $id = TermTranslation::query()->where('taxonomy_id', $model->id)->where('slug', $slug)->value('term_id');
        if ($id === null) {
            $id = app(CreateTerm::class)->handle($model, [
                'title' => $name,
                'slug' => $slug,
                'parent_id' => $parent,
                ...($data === [] ? [] : ['data' => $data]),
            ], Locales::default())->id;
        }

        return $this->terms["{$taxonomy}/{$slug}"] = (int) $id;
    }

    /**
     * Upload a product photo from the store's resources/images/products.
     */
    protected function productImage(string $name, string $alt): int
    {
        return $this->asset($name, self::storePath("resources/images/products/{$name}.webp"), self::productPhotoAlt($name) ?? $alt);
    }

    /**
     * What a product photo shows, from its file name: "{code}-{finish}" is "Senja Sofa in Sage Linen",
     * "{code}-{angle}" is "Senja Sofa, front view". Category tiles reuse product photos and are seeded
     * first, so the photo's alt text must not be the category's name ("Sofas"): the product page's
     * gallery, its lightbox and its share image read it.
     */
    public static function productPhotoAlt(string $name): ?string
    {
        [$code, $rest] = array_pad(explode('-', $name, 2), 2, '');
        foreach (self::catalog() as $product) {
            if (strtolower($product['code']) !== $code) {
                continue;
            }
            if (isset(self::finishes()[$rest])) {
                return "{$product['title']} in ".self::finishes()[$rest]['label'];
            }
            if (isset($product['angles'][$rest])) {
                return "{$product['title']}, {$product['angles'][$rest]}";
            }
        }

        return null;
    }

    /**
     * Upload a room photo from the store's public/images (public/vendor/furnishop/images once staged).
     */
    protected function scene(string $name, string $alt): int
    {
        return $this->asset("room-{$name}", self::storePath("public/images/{$name}.webp"), $alt);
    }

    /** public/images/share.jpg (1200×630, from the living-room scene) as a media file, once. */
    protected function shareImage(): int
    {
        $existing = Media::query()->where('filename', 'furnishop-share.jpg')->value('id');
        if ($existing !== null) {
            return (int) $existing;
        }
        $this->folder ??= (int) (MediaFolder::query()->where('name', 'Furnishop')->whereNull('parent_id')->value('id')
            ?? app(SaveMediaFolder::class)->handle('Furnishop')->id);
        $tmp = tempnam(sys_get_temp_dir(), 'furni');
        copy(self::storePath('public/images/share.jpg'), (string) $tmp);
        $alt = 'The Senja sofa in oatmeal linen with the Lembah travertine coffee table in a sunlit room';
        $media = app(UploadMedia::class)->handle(new UploadedFile((string) $tmp, 'furnishop-share.jpg', 'image/jpeg', null, true),
            ['folder_id' => $this->folder, 'alt' => $alt, 'title' => 'Furnishop']);
        @unlink((string) $tmp);

        return $media->id;
    }

    protected static function storePath(string $path): string
    {
        return dirname(__DIR__, 2).'/'.$path;
    }

    protected function asset(string $name, string $path, string $alt): int
    {
        if (isset($this->assets[$name])) {
            return $this->assets[$name];
        }

        $existing = Media::query()->where('filename', "{$name}.webp")->value('id');
        if ($existing !== null) {
            return $this->assets[$name] = (int) $existing;
        }

        $this->folder ??= (int) (MediaFolder::query()->where('name', 'Furnishop')->whereNull('parent_id')->value('id')
            ?? app(SaveMediaFolder::class)->handle('Furnishop')->id);

        $tmp = tempnam(sys_get_temp_dir(), 'furni');
        copy($path, (string) $tmp);
        $media = app(UploadMedia::class)->handle(
            new UploadedFile((string) $tmp, "{$name}.webp", 'image/webp', null, true),
            ['folder_id' => $this->folder, 'alt' => $alt, 'title' => $alt]
        );
        @unlink((string) $tmp);

        return $this->assets[$name] = $media->id;
    }
}
