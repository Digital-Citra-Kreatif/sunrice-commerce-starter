<?php

declare(strict_types=1);

namespace Sunrice\CommerceStarter;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Sunrice\Account\AccountPlugin;
use Sunrice\Account\Profiles\Models\Profile;
use Sunrice\Admin\Panel;
use Sunrice\Cms\CmsPlugin;
use Sunrice\Cms\Models\Collection;
use Sunrice\Commerce\Catalog\Models\Product;
use Sunrice\Commerce\CommercePlugin;

/**
 * `{slug}:import [--dry-run] [--demo]`, the command `commerce:starter {slug}`
 * runs. It checks the host (the CMS, Account and Commerce plugins on the
 * panel, their schema and a Commerce collection), prints the plan, then
 * stages files that are missing: config/{slug}.php, public/vendor/{slug} and
 * public/vendor/sunrice-starter. Existing files, settings and data stay.
 * With --demo it also runs `{slug}:sample`, which the store's DemoSample
 * gates. It never switches the storefront on: that is `{ENV}_STOREFRONT=true`.
 */
abstract class ImportCommand extends Command
{
    /** The store's slug (sela). */
    protected const SLUG = '';

    /** The store's name for messages (Sela). */
    protected const NAME = '';

    /** The environment prefix of its settings (SELA → SELA_STOREFRONT). */
    protected const ENV = '';

    abstract protected function sample(): DemoSample;

    public function __construct()
    {
        $this->signature = static::SLUG.':import
            {--dry-run : Verify this app and show the plan without publishing or seeding}
            {--demo : Also seed the opted-in local demo and simulated checkout}';
        $this->description = 'Import the '.static::NAME.' storefront into an existing Sunrice Commerce app';
        parent::__construct();
    }

    public function handle(): int
    {
        $sample = $this->sample();
        $panel = app()->bound(Panel::class) ? app(Panel::class) : null;
        if (! $panel?->hasPlugin(CmsPlugin::ID) || ! $panel->hasPlugin(AccountPlugin::ID) || ! $panel->hasPlugin(CommercePlugin::ID)) {
            $this->error('Install the CMS, Account and Commerce plugins on the Sunrice panel first.');

            return self::FAILURE;
        }

        if (! Schema::hasTable((new Profile)->getTable()) || ! Schema::hasTable((new Product)->getTable())
            || ! Schema::hasTable((new Collection)->getTable())
            || ! Collection::query()->whereIn('handle', (array) config('commerce.catalog.collections', ['products']))->exists()) {
            $this->error('The Commerce schema or product collection is missing. Complete the native Account and Commerce installation first.');

            return self::FAILURE;
        }

        if ($this->option('demo') && ($blocker = $sample->blocker()) !== null) {
            $this->error($blocker);

            return self::FAILURE;
        }

        $slug = static::SLUG;
        $this->info('Compatible Sunrice Commerce app detected.');
        $this->line("Publish missing files under config/{$slug}.php, public/vendor/{$slug} and public/vendor/sunrice-starter. Existing files are kept.");
        $this->line('Keep the app and storefront activation setting as they are.');
        if (($active = ActiveStarter::current()) !== null && $active !== $slug) {
            $this->warn("The {$active} starter is active. Turn it off before switching this one on.");
        }
        $this->line($this->option('demo')
            ? $this->demoPlan()
            : 'Skip demo data. Homepage, catalog, customer, checkout and mail settings stay as they are.');

        if ($this->option('dry-run')) {
            $this->info('Dry run complete.');

            return self::SUCCESS;
        }

        foreach (["{$slug}-config", "{$slug}-assets"] as $tag) {
            if ($this->call('vendor:publish', ['--tag' => $tag]) !== self::SUCCESS) {
                return self::FAILURE;
            }
        }

        if ($this->option('demo') && $this->call("{$slug}:sample", ['--yes' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        $this->info(static::NAME.' import complete.');
        $this->line('To opt in, set '.static::ENV.'_STOREFRONT=true and refresh the Laravel configuration cache.');

        return self::SUCCESS;
    }

    protected function demoPlan(): string
    {
        return 'Seed '.static::NAME.' sample content and, on first setup, configure its demo checkout.';
    }
}
