<?php

declare(strict_types=1);

namespace Sela\Storefront;

use Composer\InstalledVersions;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Sunrice\Account\AccountPlugin;
use Sunrice\Account\Profiles\Models\Profile;
use Sunrice\Admin\Panel;
use Sunrice\Cms\CmsPlugin;
use Sunrice\Cms\Models\Collection;
use Sunrice\Commerce\Catalog\Models\Product;
use Sunrice\Commerce\CommercePlugin;
use Sunrice\Commerce\Starters\StarterRegistry;

final class ImportStorefront extends Command
{
    protected $signature = 'sela:import
        {--dry-run : Verify this app and show the plan without publishing or seeding}
        {--demo : Also seed the opted-in local demo and simulated checkout}';

    protected $description = 'Import the Sela storefront into an existing Sunrice Commerce app';

    public function handle(SampleStore $sample): int
    {
        if (! class_exists(StarterRegistry::class)) {
            $manifest = json_decode(file_get_contents(__DIR__.'/../composer.json'), true, flags: JSON_THROW_ON_ERROR);
            $revision = explode('#', $manifest['require']['sunrice/commerce'], 2)[1];

            if (InstalledVersions::getReference('sunrice/commerce') !== $revision) {
                $this->error("This starter expects Sunrice Commerce at $revision. The import does not upgrade Commerce.");

                return self::FAILURE;
            }
        }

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

        $this->info('Compatible Sunrice Commerce app detected.');
        $this->line('Publish missing files under config/sela.php and public/vendor/sela. Existing files are kept.');
        $this->line('Keep the app and storefront activation setting as they are.');
        $this->line($this->option('demo')
            ? 'Seed Sela sample content and, on first setup, configure local demo checkout and account options.'
            : 'Skip demo data. Homepage, catalog, customer, checkout and mail settings stay as they are.');

        if ($this->option('dry-run')) {
            $this->info('Dry run complete.');

            return self::SUCCESS;
        }

        foreach (['sela-config', 'sela-assets'] as $tag) {
            if ($this->call('vendor:publish', ['--tag' => $tag]) !== self::SUCCESS) {
                return self::FAILURE;
            }
        }

        if ($this->option('demo') && $this->call('sela:sample', ['--yes' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        $this->info('Sela import complete.');
        $this->line('To opt in, set SELA_STOREFRONT=true and refresh the Laravel configuration cache.');

        return self::SUCCESS;
    }
}
