<?php

declare(strict_types=1);

namespace Furnishop\Storefront\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * The whole Furnishop demo, for `php artisan migrate --seed` (call it from the app's
 * DatabaseSeeder) or `php artisan db:seed --class="Furnishop\Storefront\Seeders\DatabaseSeeder"`.
 * `commerce:starter furnishop --demo` runs it too, behind the demo gate.
 *
 * Roles, permissions and Indonesian regions come first, because the store address,
 * shipping zones and the demo customer depend on them.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Artisan::call('sunrice:sync-permissions');
        Artisan::call('sunrice:roles');
        Artisan::call('commerce:seed-roles');

        if (DB::table('commerce_regions')->doesntExist()) {
            Artisan::call('commerce:regions:import');
        }

        $this->call([
            FurnishopSeeder::class,
        ]);

        // The store's collections, taxonomies and forms add permissions; grant them to the seeded roles.
        Artisan::call('sunrice:sync-permissions');
        Artisan::call('sunrice:roles');
    }
}
