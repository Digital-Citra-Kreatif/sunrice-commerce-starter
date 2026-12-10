<?php

/*
 * Furnishop's feature tests, from the original app. They run inside a host app with the
 * starter installed and FURNISHOP_STOREFRONT=true (stores/furnishop/tests/run.sh copies this
 * file to the app's tests/Feature and runs it). The store's demo seeder is not needed: each
 * test seeds a minimal store.
 */

namespace Tests\Feature;

use Furnishop\Storefront\FreeDelivery;
use Furnishop\Storefront\Seeders\EditorialFieldsSeeder;
use Furnishop\Storefront\Seeders\FurnishopSeeder;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Sunrice\Commerce\Support\Staff;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Sunrice\Account\Auth\Actions\AssignDefaultRoles;
use Sunrice\Cms\Actions\Entries\CreateEntry;
use Sunrice\Cms\Actions\Entries\PublishEntry;
use Sunrice\Cms\Actions\Entries\SaveDraft;
use Sunrice\Cms\Actions\Entries\SaveEntrySettings;
use Sunrice\Cms\Actions\Entries\SetHomepage;
use Sunrice\Cms\Actions\Globals\SaveGlobals;
use Sunrice\Cms\Actions\Terms\CreateTerm;
use Sunrice\Cms\Models\Collection;
use Sunrice\Cms\Models\EntryTranslation;
use Sunrice\Cms\Models\GlobalSet;
use Sunrice\Cms\Models\Taxonomy;
use Sunrice\Cms\Models\TermTranslation;
use Sunrice\Cms\Structure\StructureImporter;
use Sunrice\Commerce\Catalog\Actions\ScaffoldStore;
use Sunrice\Commerce\Catalog\Models\Variant;
use Sunrice\Commerce\Customers\CurrentCustomer;
use Sunrice\Commerce\Features\Actions\ToggleFeature;
use Sunrice\Commerce\Orders\Models\Order;
use Sunrice\Commerce\Regions\Region;
use Sunrice\Commerce\Reviews\Models\Review;
use Sunrice\Commerce\Reviews\ProductRating;
use Sunrice\Commerce\Settings\StoreSettings;
use Sunrice\Commerce\Shipping\Models\ShippingZone;
use Tests\TestCase;

class FurnishopStorefrontTest extends TestCase
{
    use RefreshDatabase;

    /** A customer account, without relying on the host's User factory. */
    protected function user(array $attributes = []): Model&Authenticatable
    {
        $model = Staff::userModel();

        return $model::query()->forceCreate([
            'name' => 'Test Shopper',
            'email' => 'shopper-'.uniqid().'@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            ...$attributes,
        ]);
    }

    protected function seedMinimalStore(): Variant
    {
        app(ScaffoldStore::class)->handle();
        foreach (['cart', 'checkout', 'orders', 'wishlist', 'compare', 'reviews', 'vouchers', 'variants', 'accounts'] as $feature) {
            app(ToggleFeature::class)->handle($feature, true);
        }

        app(StructureImporter::class)->import([
            'sunrice' => 1,
            'blueprints' => [
                ['handle' => 'page', 'title' => 'Page', 'fields' => [
                    ['handle' => 'intro', 'type' => 'textarea', 'label' => 'Intro'],
                    ['handle' => 'body', 'type' => 'rich_text', 'label' => 'Body'],
                ]],
                ['handle' => 'color', 'title' => 'Finish', 'fields' => [
                    ['handle' => 'swatch', 'type' => 'text', 'label' => 'Swatch', 'translatable' => false],
                ]],
                ['handle' => 'contact', 'title' => 'Contact', 'fields' => [
                    ['handle' => 'name', 'type' => 'text', 'label' => 'Full Name', 'required' => true],
                    ['handle' => 'email', 'type' => 'text', 'label' => 'Email', 'required' => true],
                    ['handle' => 'message', 'type' => 'textarea', 'label' => 'Message', 'required' => true],
                ]],
            ],
            'taxonomies' => [
                ['handle' => 'colors', 'title' => 'Finishes', 'hierarchical' => false, 'blueprint' => 'color'],
                ['handle' => 'sizes', 'title' => 'Dimensions', 'hierarchical' => false],
            ],
            'collections' => [
                ['handle' => 'pages', 'title' => 'Pages', 'blueprint' => 'page', 'route' => '/{slug}', 'translatable' => true],
            ],
            'forms' => [
                ['handle' => 'contact', 'title' => 'Contact', 'blueprint' => 'contact', 'message' => 'Thanks!', 'captcha' => false],
            ],
        ]);

        $pages = Collection::query()->where('handle', 'pages')->firstOrFail();
        $home = app(CreateEntry::class)->handle($pages, ['title' => 'Home', 'slug' => 'home', 'data' => []]);
        app(SaveEntrySettings::class)->handle($home->entry, ['template' => 'cms.home']);
        app(PublishEntry::class)->handle($home);
        app(SetHomepage::class)->handle($home->entry);

        foreach ([
            ['about', 'About Furnishop', 'We still make everything we sell.', '<p>Mortise joinery.</p>'],
            ['showroom', 'Showroom and contact', 'See every piece in Dago, Bandung.', '<p>Open daily.</p>'],
            ['care-warranty', 'Care and warranty', 'How to look after teak.', '<p>Natural care.</p>'],
        ] as [$slug, $title, $intro, $body]) {
            $page = app(CreateEntry::class)->handle($pages, [
                'title' => $title,
                'slug' => $slug,
                'data' => ['intro' => $intro, 'body' => $body],
            ]);
            app(PublishEntry::class)->handle($page);
        }

        $catTax = Taxonomy::query()->where('handle', 'product_categories')->firstOrFail();
        $living = app(CreateTerm::class)->handle($catTax, ['title' => 'Living Room', 'slug' => 'living-room']);
        $sofas = app(CreateTerm::class)->handle($catTax, ['title' => 'Sofas', 'slug' => 'sofas', 'parent_id' => $living->id]);

        $brandTax = Taxonomy::query()->where('handle', 'brands')->firstOrFail();
        $brand = app(CreateTerm::class)->handle($brandTax, ['title' => 'Furnishop Workshop', 'slug' => 'furnishop']);

        $colorTax = Taxonomy::query()->where('handle', 'colors')->firstOrFail();
        $oak = app(CreateTerm::class)->handle($colorTax, ['title' => 'Oatmeal Linen', 'slug' => 'oatmeal-linen', 'data' => ['swatch' => '#E8E0D2']]);

        $products = Collection::query()->where('handle', 'products')->firstOrFail();
        $entry = app(CreateEntry::class)->handle($products, [
            'title' => 'Senja Sofa',
            'slug' => 'senja-sofa',
            'terms' => [
                'product_categories' => [$sofas->id],
                'brands' => [$brand->id],
            ],
            'data' => [
                'excerpt' => 'Deep low-profile living room sofa tailored in breathable linen.',
                'description' => '<p>Handcrafted kiln-dried solid teak sofa frame.</p>',
                'commerce_presentation' => ['size_guide_visibility' => 'show', 'size_guide_presentation' => 'popup'],
                'size_guide' => '<table><thead><tr><th>Size</th></tr></thead><tbody><tr><td>220 cm</td></tr></tbody></table>',
                'specifications' => [
                    ['label' => 'Materials', 'value' => 'Solid teak and Belgian linen'],
                    ['label' => 'Dimensions', 'value' => '220 × 92 × 74 cm'],
                ],
                'product' => [
                    'type' => 'variable',
                    'featured' => true,
                    'options' => [
                        [
                            'id' => 'color',
                            'name' => 'Finish',
                            'taxonomy' => 'colors',
                            'values' => [['id' => 'oatmeal-linen', 'term_id' => $oak->id]],
                        ],
                    ],
                    'variants' => [
                        [
                            'id' => 'senja-oatmeal',
                            'sku' => 'FS-TEST-SOF01',
                            'options' => ['color' => 'oatmeal-linen'],
                            'price' => 11450000,
                            'compare_at_price' => 13500000,
                            'weight' => 48000,
                            'track_stock' => true,
                            'initial_stock' => 10,
                        ],
                    ],
                ],
            ],
        ]);
        app(PublishEntry::class)->handle($entry);

        return Variant::query()->where('sku', 'FS-TEST-SOF01')->firstOrFail();
    }

    public function test_homepage_renders_editorial_sections_and_featured_furniture(): void
    {
        $this->seedMinimalStore();

        $this->get('/')
            ->assertOk()
            ->assertSee('Solid teak furniture, made in Java.')
            ->assertSee('Shop all furniture')
            ->assertSee('Best sellers')
            ->assertSee('Senja Sofa');
    }

    /** Free-delivery copy, in templates and in CMS text through the placeholder, follows the shipping rule. */
    public function test_free_delivery_copy_follows_the_shipping_rule(): void
    {
        $this->seedMinimalStore();
        app(StructureImporter::class)->import([
            'sunrice' => 1,
            'blueprints' => [
                ['handle' => 'site', 'title' => 'Site', 'fields' => [
                    ['handle' => 'announcement', 'type' => 'text', 'label' => 'Announcement bar'],
                ]],
            ],
            'globals' => [
                ['handle' => 'site', 'title' => 'Site', 'blueprint' => 'site'],
            ],
        ]);
        app(SaveGlobals::class)->handle(GlobalSet::query()->where('handle', 'site')->firstOrFail(), [
            'announcement' => 'Free delivery on orders over '.FreeDelivery::PLACEHOLDER,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Free delivery over')
            ->assertDontSee(FreeDelivery::PLACEHOLDER);

        $method = ShippingZone::query()->create(['name' => 'Java & Bali', 'position' => 0])->methods()->create([
            'type' => 'free',
            'title' => ['en' => 'Free delivery and placement'],
            'active' => true,
            'settings' => ['requires' => 'min_subtotal', 'min_subtotal' => 6500000],
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Free delivery on orders over Rp6.500.000')
            ->assertSee('Free delivery over Rp6.500.000')
            ->assertDontSee(FreeDelivery::PLACEHOLDER);

        $method->update(['settings' => ['requires' => 'min_subtotal', 'min_subtotal' => 9000000]]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Free delivery on orders over Rp9.000.000')
            ->assertSee('Free delivery over Rp9.000.000');
    }

    /** The header menu is Commerce's mega menu, with "Shop all" first, and the bag is Commerce's mini cart. */
    public function test_header_uses_commerce_mega_menu_with_shop_all_first(): void
    {
        $this->seedMinimalStore();

        $response = $this->get('/')->assertOk();
        $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);

        $menu = $document->querySelector('.fs-header nav.commerce-mega.fs-mega[data-commerce-mega="on"]');
        $this->assertNotNull($menu);
        $this->assertNotNull($menu->querySelector('[data-commerce-mega-toggle]'));
        $first = $menu->querySelector('.commerce-mega__list > .commerce-mega__item .commerce-mega__link');
        $this->assertSame('Shop all', trim((string) $first?->textContent));
        $this->assertStringEndsWith('/products', (string) $first?->getAttribute('href'));

        $this->assertNull($document->querySelector('.fs-nav, [data-commerce-nav]'));
        $this->assertNotNull($document->querySelector('.fs-header__bag a.commerce-mini-cart[data-commerce-mini-cart]'));
        $this->assertNotNull($document->querySelector('dialog.commerce-drawer[data-commerce-drawer] [data-commerce-drawer-summary]'));
    }

    public function test_catalog_and_category_pages_render_furniture_listings(): void
    {
        $this->seedMinimalStore();

        $this->get('/products')
            ->assertOk()
            ->assertSee('All Furniture')
            ->assertSee('Senja Sofa')
            ->assertSee('Sofas')
            ->assertSee('data-plinth-catalog', false)
            ->assertSee('data-commerce-filter-panel', false)
            ->assertSee('fs-filters__link', false)
            ->assertSee('data-fs-catalog-toolbar', false)
            ->assertSee('Showing 1 of 1 product')
            ->assertSee('Filters')
            ->assertDontSee('Filters and sort');

        $this->get('/products/category/sofas')
            ->assertOk()
            ->assertSee('Sofas')
            ->assertSee('Senja Sofa')
            ->assertSee('data-fs-catalog-toolbar', false);
    }

    public function test_catalog_toolbar_keeps_sort_view_and_filters_in_the_url(): void
    {
        $this->seedMinimalStore();

        $response = $this->get('/products?in_stock=1&sort=-price&view=table')->assertOk();
        $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);

        $toolbar = $document->querySelector('[data-fs-catalog-toolbar]');
        $this->assertNotNull($toolbar);
        // The sort joins the filter form, so it applies with the filters and keeps them.
        $sort = $toolbar->querySelector('select[name="sort"][form="commerce-filters"][data-commerce-sort]');
        $this->assertNotNull($sort);
        $this->assertSame('-price', $sort->querySelector('option[selected]')?->getAttribute('value'));

        $gridLink = $toolbar->querySelector('.fs-catalog-toolbar__views a:first-child')?->getAttribute('href');
        $this->assertSame(url('/products?in_stock=1&sort=-price'), $gridLink);
        $tableLink = $toolbar->querySelector('.fs-catalog-toolbar__views a:last-child')?->getAttribute('href');
        $this->assertSame(url('/products?in_stock=1&sort=-price&view=table'), $tableLink);

        $this->assertNotNull($document->querySelector('.commerce-product-table .commerce-product-row .commerce-product-row__aside'));
        $this->assertNull($document->querySelector('.fs-catalog-grid'));

        $filters = $document->querySelector('[data-commerce-filter-panel] form[data-commerce-filters]');
        $this->assertNotNull($filters);
        $this->assertNotNull($filters->getAttribute('data-commerce-filter-params'));
        $this->assertNotNull($filters->querySelector('input[type="checkbox"][name="in_stock"][checked]'));
        $this->assertNotNull($filters->querySelector('input[type="hidden"][name="view"][value="table"]'));
        $this->assertNull($filters->querySelector('select[name="sort"]'));

        // Category links keep the filters and sort, written as Commerce's clean address (no page, no view).
        $categoryLink = $filters->querySelector('.fs-filters__link:not([aria-current])')?->getAttribute('href');
        $this->assertStringEndsWith('?in_stock=1&sort=-price&view=table', (string) $categoryLink);
    }

    public function test_old_filter_addresses_redirect_to_clean_ones_and_furnishop_links_do_not(): void
    {
        $this->seedMinimalStore();
        $brandId = TermTranslation::query()->where('slug', 'furnishop')->value('term_id');

        $this->get('/products?brand%5B%5D='.$brandId.'&in_stock=1')
            ->assertStatus(301)
            ->assertRedirect(url('/products?brand=furnishop&in_stock=1'));

        $response = $this->get('/products?brand=furnishop&in_stock=1')->assertOk();
        $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);

        $links = [
            ...array_map(fn ($link) => $link->getAttribute('href'), iterator_to_array($document->querySelectorAll('.fs-filters__link, .fs-catalog-toolbar__views a, .commerce-chips a'))),
        ];
        $this->assertNotEmpty($links);
        foreach ($links as $link) {
            $path = (string) parse_url((string) $link, PHP_URL_PATH);
            $query = (string) parse_url((string) $link, PHP_URL_QUERY);
            $this->get($path.($query !== '' ? '?'.$query : ''))->assertOk();
        }
    }

    public function test_storefront_globals_customize_page_copy_without_replacing_live_data(): void
    {
        $this->seedMinimalStore();
        $this->seed(EditorialFieldsSeeder::class);

        $copy = GlobalSet::query()->where('handle', 'storefront_pages')->firstOrFail();
        app(SaveGlobals::class)->handle($copy, [
            'catalog' => ['heading' => 'Browse the collection', 'intro' => 'Furniture for every room.'],
            'cart' => ['heading' => 'Your selection'],
            'product' => ['intro' => 'Swatches are available at the showroom.'],
        ]);

        $this->get('/products')
            ->assertOk()
            ->assertSee('Browse the collection')
            ->assertSee('Furniture for every room.')
            ->assertSee('Senja Sofa');

        $this->get('/products?q=Senja')
            ->assertOk()
            ->assertSee('Results for')
            ->assertDontSee('Browse the collection');

        $this->get('/products/senja-sofa')
            ->assertOk()
            ->assertSee('Swatches are available at the showroom.')
            ->assertSee('data-commerce-add', false);

        $this->get('/cart')->assertOk()->assertSee('Your selection');
    }

    public function test_product_page_shows_a_rating_summary_under_the_price_when_reviewed(): void
    {
        $variant = $this->seedMinimalStore();
        app(ToggleFeature::class)->handle('reviews', true);

        foreach ([5, 4] as $rating) {
            Review::query()->create([
                'product_id' => $variant->product_id,
                'name' => 'Test buyer',
                'rating' => $rating,
                'title' => 'Comfortable',
                'body' => 'Comfortable sofa, rated '.$rating.'.',
                'locale' => 'en',
                'status' => 'approved',
            ]);
        }
        ProductRating::refresh($variant->product_id);

        $this->get('/products/senja-sofa')
            ->assertOk()
            ->assertSeeInOrder(['data-commerce-amount', 'class="fs-pdp-rating" href="#reviews"', '4.5', '2 reviews', 'id="reviews"'], false);
    }

    public function test_product_detail_page_and_add_to_cart_api_work(): void
    {
        $variant = $this->seedMinimalStore();

        $response = $this->get('/products/senja-sofa')
            ->assertOk()
            ->assertSee('Senja Sofa')
            ->assertSee('Oatmeal Linen')
            ->assertSee('220 × 92 × 74 cm')
            ->assertSee('data-commerce-add', false)
            ->assertSeeInOrder(['id="product-title"', 'data-commerce-amount', 'data-commerce-dialog-open="size-guide-dialog"', 'data-commerce-buy-controls'], false)
            ->assertSee('commerce-size-guide__dialog', false)
            ->assertSee('<td>220 cm</td>', false)
            ->assertDontSee('class="fs-pdp-rating"', false)
            ->assertDontSee('commerce-badge--featured', false);

        $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
        $summary = $document->querySelector('.fs-pdp-summary');
        $this->assertSame(1, substr_count($summary->textContent, 'Rp11.450.000'));

        $this->postJson('/commerce/api/cart/items', [
            'variant' => $variant->id,
            'quantity' => 1,
        ])
            ->assertOk()
            ->assertJsonPath('cart.count', 1);
    }

    public function test_cart_and_checkout_pages_and_guards_work(): void
    {
        $variant = $this->seedMinimalStore();

        $this->get('/cart')
            ->assertOk()
            ->assertSee('Your cart');

        // Unauthenticated visitor on checkout is redirected to login
        $this->get('/checkout')->assertRedirect('/account/login');
        $user = $this->user(['name' => 'Nadia Kusuma']);
        app(AssignDefaultRoles::class)->handle($user);

        // Authenticated user with empty cart is redirected to cart
        $this->actingAs($user, CurrentCustomer::guard())
            ->get('/checkout')
            ->assertRedirect('/cart');

        // The store's real rule: free delivery from Rp8.000.000 (Commerce's free-shipping progress reads it).
        ShippingZone::query()->create(['name' => 'Java & Bali', 'position' => 0])->methods()->create([
            'type' => 'free',
            'title' => ['en' => 'Free delivery and placement'],
            'active' => true,
            'settings' => ['requires' => 'min_subtotal', 'min_subtotal' => 8000000],
        ]);

        // Add sofa (Rp11.450.000 > Rp8.000.000 threshold) and inspect cart + checkout
        $this->actingAs($user, CurrentCustomer::guard())
            ->post('/cart/items', [
                'variant' => $variant->id,
                'quantity' => 1,
            ])
            ->assertRedirect();

        $this->actingAs($user, CurrentCustomer::guard())
            ->get('/cart')
            ->assertOk()
            ->assertSee('Senja Sofa')
            ->assertSee('You qualify for free shipping')
            ->assertSee('data-commerce-free-shipping', false)
            ->assertSee('id="cart-voucher-code"', false);

        $checkout = $this->actingAs($user, CurrentCustomer::guard())
            ->get('/checkout')
            ->assertOk()
            ->assertSee('Checkout')
            ->assertSee('Senja Sofa')
            ->assertSee('data-commerce-checkout', false);

        // Order notes start open (still a <details> the shopper can collapse).
        $notes = HTMLDocument::createFromString($checkout->getContent(), LIBXML_NOERROR)->querySelector('details#order-notes');
        $this->assertNotNull($notes);
        $this->assertTrue($notes->hasAttribute('open'));
    }

    /** Item 60: one or two failing fields show only their own friendly, linked messages; no summary box. */
    public function test_sign_in_field_errors_are_linked_and_friendly_without_a_summary(): void
    {
        $this->seedMinimalStore();

        $this->from('/account/login')->post('/account/login', ['email' => '', 'password' => ''])->assertRedirect('/account/login');

        $this->get('/account/login')
            ->assertOk()
            ->assertSee('Enter your email address.')
            ->assertSee('aria-invalid="true" aria-describedby="account-error-email"', false)
            ->assertSee('id="account-error-email"', false)
            ->assertDontSee(__('account::auth.check_fields'))
            ->assertDontSee('id="account-form-error"', false);
    }

    /** Item 60: a wrong password is a form-level banner, not an error on the email field. */
    public function test_wrong_password_shows_one_banner_and_leaves_the_fields_unmarked(): void
    {
        $this->seedMinimalStore();
        $user = $this->user(['email' => 'shopper@example.com']);
        app(AssignDefaultRoles::class)->handle($user);

        $this->from('/account/login')->post('/account/login', ['email' => 'shopper@example.com', 'password' => 'not-the-password'])
            ->assertRedirect('/account/login');

        $this->get('/account/login')
            ->assertOk()
            ->assertSee('id="account-form-error"', false)
            ->assertSee(__('account::auth.login.failed'))
            ->assertDontSee('id="account-error-email"', false)
            ->assertDontSee('aria-describedby="account-error-email"', false);
    }

    /** Item 60: three or more failing fields add the short summary banner above the form. */
    public function test_many_failing_fields_add_a_summary_banner(): void
    {
        $this->seedMinimalStore();

        $this->from('/account/register')->post('/account/register', ['name' => '', 'email' => 'nope', 'password' => ''])
            ->assertRedirect('/account/register');

        $this->get('/account/register')
            ->assertOk()
            ->assertSee(__('account::auth.check_fields'))
            ->assertSee('account-message--summary', false)
            ->assertSee('Enter your name.')
            ->assertSee('Enter an email address like name@example.com.');
    }

    /** Commerce's wishlist share (#107) in Furnishop's page head: a Share action, the link in a share dialog once shared. */
    public function test_wishlist_share_action_and_dialog(): void
    {
        $variant = $this->seedMinimalStore();
        $this->post('/wishlist/items', ['product' => $variant->product_id])->assertRedirect();

        $this->get('/wishlist')
            ->assertOk()
            ->assertSee('fs-wishlist-head__count', false)
            ->assertSee('data-commerce-share-trigger', false)
            ->assertDontSee('data-commerce-dialog-open', false)
            ->assertDontSee('/wishlist/shared/', false);

        $this->from('/wishlist')->post('/wishlist/share', ['on' => 1])->assertRedirect('/wishlist');

        $this->get('/wishlist')
            ->assertOk()
            ->assertSee('data-commerce-share-open', false)
            ->assertSee('data-commerce-dialog-open="commerce-wishlist-share-dialog"', false)
            ->assertSee('id="commerce-wishlist-share-dialog"', false)
            ->assertSee('/wishlist/shared/', false)
            ->assertSee('Copy link')
            ->assertSee('Stop sharing? The link will stop working for anyone who has it.');

        $this->get('/wishlist')->assertDontSee('data-commerce-share-open', false)->assertSee('Shared');

        $this->from('/wishlist')->post('/wishlist/share', ['on' => 0])->assertRedirect('/wishlist');
        $this->get('/wishlist')->assertDontSee('/wishlist/shared/', false);
    }

    public function test_search_wishlist_compare_and_brands_pages_render(): void
    {
        $variant = $this->seedMinimalStore();
        $productId = $variant->product_id;

        $this->get('/search')
            ->assertOk()
            ->assertSee('Search');

        $this->get('/search?q=Senja')
            ->assertOk()
            ->assertSee('Senja Sofa');

        $this->post('/wishlist/items', ['product' => $productId])->assertRedirect();
        $this->get('/wishlist')
            ->assertOk()
            ->assertSee('Senja Sofa');

        $this->post('/compare/items', ['product' => $productId])->assertRedirect();
        $this->get('/compare')
            ->assertOk()
            ->assertSee('Senja Sofa')
            ->assertSee('aria-label="Remove Senja Sofa from comparison"', false);

        $this->delete('/compare/items/'.$productId)->assertRedirect();
        $this->get('/compare')->assertDontSee('Remove Senja Sofa from comparison');

        $this->get('/brands')
            ->assertOk()
            ->assertSee('Furnishop Workshop');

        $this->get('/brands/furnishop')
            ->assertOk()
            ->assertSee('Furnishop Workshop')
            ->assertSee('Senja Sofa');
    }

    public function test_editorial_showroom_faq_and_404_pages_render(): void
    {
        $this->seedMinimalStore();

        $this->get('/about')
            ->assertOk()
            ->assertSee('About Furnishop')
            ->assertSee('Visit the showroom');

        $this->get('/showroom')
            ->assertOk()
            ->assertSee('Showroom and contact')
            ->assertSee('Send us a message');

        $this->get('/care-warranty')
            ->assertOk()
            ->assertSee('Care and warranty')
            ->assertSee('How do I make a warranty claim?');

        // The old /contact and /faq routes are CMS redirects the demo seeder adds.
        app(FurnishopSeeder::class)->redirects();
        $this->get('/contact')->assertRedirect('/showroom');
        $this->get('/faq')->assertRedirect('/care-warranty');

        $this->get('/nonexistent-room-piece')
            ->assertNotFound()
            ->assertSee('404');
    }

    public function test_published_editorial_sections_replace_the_default_page_sections(): void
    {
        $this->seedMinimalStore();
        $this->seed(EditorialFieldsSeeder::class);

        $about = EntryTranslation::query()->where('slug', 'about')->firstOrFail();
        $draft = app(SaveDraft::class)->handle($about, [
            'title' => $about->title,
            'slug' => $about->slug,
            'data' => [
                ...$about->data,
                'use_custom_sections' => true,
                'editorial_sections' => [
                    [
                        'heading' => 'Meet the furniture makers',
                        'copy' => '<p>Read about our workshop.</p>',
                        'action' => ['type' => 'url', 'url' => '/showroom', 'label' => 'Plan your visit'],
                    ],
                ],
            ],
        ]);

        $this->get('/about')->assertDontSee('Meet the furniture makers');

        app(PublishEntry::class)->handle($draft);

        $this->get('/about')
            ->assertOk()
            ->assertSee('Mortise joinery.')
            ->assertSee('Meet the furniture makers')
            ->assertSee('<p>Read about our workshop.</p>', false)
            ->assertSee('Plan your visit')
            ->assertDontSee('Bandung &amp; Jepara Craft', false);

        app(FurnishopSeeder::class)->redirects();
        $this->get('/storefront')->assertRedirect('/');
    }

    /** The checkout sign-in note (auth.intro, plain text flush with the form) and a failed registration landing on Register. */
    public function test_checkout_sign_in_note_and_register_errors_stay_in_their_tab(): void
    {
        $this->seedMinimalStore();

        $this->get('/account/login')->assertOk()->assertDontSee('fs-auth-checkout-note', false);
        $this->get('/account/login?return=/checkout')->assertOk()
            ->assertSee('<p class="fs-auth-checkout-note">'.e(__('furnishop::theme.checkout_sign_in_note')), false);
        $this->assertStringStartsWith('Sign in or create an account to check out.', trans('furnishop::theme.checkout_sign_in_note', [], 'en'));
        $this->assertStringStartsWith('Masuk atau buat akun untuk checkout.', trans('furnishop::theme.checkout_sign_in_note', [], 'id'));

        $this->from('/account/login?return=/checkout')->post('/account/register', [
            'name' => 'Rina Wijaya', 'email' => 'rina@example.com', 'password' => 'kursijatiku-1', 'password_confirmation' => 'kursijatiku-2',
        ])->assertRedirect('/account/register?return=/checkout');
        $html = (string) $this->get('/account/register?return=/checkout')->assertOk()->getContent();
        $login = \Illuminate\Support\Str::between($html, 'id="account-panel-login"', 'id="account-panel-register"');
        $register = \Illuminate\Support\Str::after($html, 'id="account-panel-register"');

        $this->assertMatchesRegularExpression('/id="account-tab-register"[^>]*aria-selected="true"/', $html);
        $this->assertStringContainsString('fs-auth-checkout-note', $html);
        $this->assertStringContainsString(e(__('account::validation.new_password.confirmed')), \Illuminate\Support\Str::after($register, 'name="password_confirmation"'));
        $this->assertStringContainsString('value="rina@example.com"', $register);
        $this->assertStringNotContainsString('rina@example.com', $login);
        $this->assertStringNotContainsString('account-field__error', $login);
    }

    public function test_customer_auth_and_account_pages_render(): void
    {
        $this->seedMinimalStore();

        $this->get('/account/login')
            ->assertOk()
            ->assertSee('Sign in');

        $this->get('/account/register')
            ->assertOk();

        $this->get('/account/forgot-password')
            ->assertOk();
        $user = $this->user(['name' => 'Nadia Kusuma']);
        app(AssignDefaultRoles::class)->handle($user);

        $this->actingAs($user, CurrentCustomer::guard())
            ->get('/account')
            ->assertRedirect('/account/orders');

        $this->actingAs($user, CurrentCustomer::guard())
            ->get('/account/overview')
            ->assertOk()
            ->assertSee('Nadia Kusuma');

        $this->actingAs($user, CurrentCustomer::guard())
            ->get('/account/orders')
            ->assertOk();

        $this->actingAs($user, CurrentCustomer::guard())
            ->get('/account/addresses')
            ->assertOk();

        $this->actingAs($user, CurrentCustomer::guard())
            ->get('/account/profile')
            ->assertOk();
    }

    public function test_order_confirmation_thank_you_page_renders_with_payment_instructions_and_items(): void
    {
        $variant = $this->seedMinimalStore();

        Region::query()->create(['code' => '32', 'parent_code' => null, 'level' => 1, 'name' => 'Jawa Barat', 'kind' => 'province', 'active' => true]);
        Region::query()->create(['code' => '32.73', 'parent_code' => '32', 'level' => 2, 'name' => 'Kota Bandung', 'kind' => 'city', 'active' => true]);
        Region::query()->create(['code' => '32.73.01', 'parent_code' => '32.73', 'level' => 3, 'name' => 'Sukasari', 'kind' => 'district', 'active' => true]);

        $zone = ShippingZone::query()->create(['name' => 'Indonesia', 'position' => 0]);
        $zone->regions()->create(['country' => 'ID', 'region_code' => '32']);
        $shippingMethod = $zone->methods()->create([
            'type' => 'free',
            'title' => ['en' => 'Complimentary White-Glove Delivery'],
            'etd' => ['en' => '2-5 business days'],
            'active' => true,
            'settings' => ['requires' => 'none'],
        ]);

        $settings = app(StoreSettings::class);
        $payments = (array) ($settings->stored()['payments'] ?? []);
        $payments['methods']['bank_transfer'] = [
            ...(array) ($payments['methods']['bank_transfer'] ?? []),
            'active' => true,
            'title' => ['en' => 'Bank Transfer (BCA / Mandiri)'],
            'description' => ['en' => 'Pay by virtual or manual bank transfer.'],
            'accounts' => [
                ['bank' => 'bca', 'number' => '7770 889 120', 'holder' => 'PT Furnishop Atelier Indonesia'],
            ],
            'unique_code' => 'add',
            'confirmation' => 'optional',
            'deadline_hours' => 24,
        ];
        $payments['order'] = ['bank_transfer'];
        $settings->saveSection('payments', $payments);
        $user = $this->user([
            'name' => 'Nadia Kusuma',
            'email' => 'nadia@furnishop.test',
        ]);
        app(AssignDefaultRoles::class)->handle($user);

        $this->actingAs($user, CurrentCustomer::guard())
            ->post('/cart/items', [
                'variant' => $variant->id,
                'quantity' => 1,
            ])
            ->assertRedirect();

        $checkoutPayload = [
            'email' => 'nadia@furnishop.test',
            'shipping_address' => [
                'name' => 'Nadia Kusuma',
                'phone' => '081288901234',
                'country' => 'ID',
                'province_code' => '32',
                'city_code' => '32.73',
                'district_code' => '32.73.01',
                'line1' => 'Jl. Setiabudi No. 42',
                'postal_code' => '40141',
            ],
            'billing_same' => '1',
            'payment_method' => 'bank_transfer',
            'terms' => '1',
        ];

        $refreshResponse = $this->actingAs($user, CurrentCustomer::guard())
            ->postJson('/checkout/refresh', $checkoutPayload)
            ->assertOk();

        $totalsHash = (string) $refreshResponse->json('hash');
        $selectedRate = (string) $refreshResponse->json('selected_rate');
        $this->assertNotSame('', $totalsHash);
        $this->assertNotSame('', $selectedRate);

        $response = $this->actingAs($user, CurrentCustomer::guard())
            ->post('/checkout', [
                ...$checkoutPayload,
                'shipping_rate' => $selectedRate,
                'action' => 'place',
                'totals_hash' => $totalsHash,
            ]);

        $order = Order::query()->latest('id')->firstOrFail();
        $response->assertRedirect(commerce_url('commerce.order', ['key' => $order->order_key]));

        $this->actingAs($user, CurrentCustomer::guard())
            ->get(commerce_url('commerce.order', ['key' => $order->order_key]))
            ->assertOk()
            ->assertSee('data-commerce-order="'.$order->order_key.'"', false)
            ->assertSee('Order '.$order->displayNumber())
            ->assertSee('Thank you! We received your order.')
            ->assertSee('7770 889 120')
            ->assertSee('PT Furnishop Atelier Indonesia')
            ->assertSee('data-commerce-copy-button', false)
            ->assertSee('Senja Sofa')
            ->assertSee('Jl. Setiabudi No. 42')
            ->assertSee('Continue shopping');
    }
}
