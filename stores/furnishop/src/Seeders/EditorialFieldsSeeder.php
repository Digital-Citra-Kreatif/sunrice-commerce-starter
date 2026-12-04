<?php

declare(strict_types=1);

namespace Furnishop\Storefront\Seeders;

use Illuminate\Database\Seeder;
use Sunrice\Cms\Actions\Blueprints\SaveBlueprint;
use Sunrice\Cms\Models\Blueprint;
use Sunrice\Cms\Models\GlobalSet;
use Sunrice\Cms\Structure\StructureImporter;

/**
 * The editorial fields Furnishop's templates read: custom editorial sections on home and
 * content pages, and the storefront_pages global (page headings and intros for the
 * catalog, product, cart, checkout, order, wishlist and account pages).
 */
final class EditorialFieldsSeeder extends Seeder
{
    public function run(SaveBlueprint $saveBlueprint, StructureImporter $importer): void
    {
        $editorialFields = [
            [
                'handle' => 'use_custom_sections',
                'type' => 'toggle',
                'label' => 'Use custom editorial sections',
                'instructions' => 'Replace built-in editorial sections with the sections below. The hero, catalog, page body, and showroom contact panel are separate.',
            ],
            [
                'handle' => 'editorial_sections',
                'type' => 'repeater',
                'label' => 'Editorial sections',
                'fields' => [
                    ['handle' => 'heading', 'type' => 'text', 'label' => 'Heading', 'required' => true],
                    ['handle' => 'copy', 'type' => 'rich_text', 'label' => 'Copy'],
                    ['handle' => 'image', 'type' => 'media', 'label' => 'Image', 'config' => ['types' => ['image']]],
                    ['handle' => 'action', 'type' => 'link', 'label' => 'Link'],
                ],
            ],
        ];

        foreach (Blueprint::query()->whereIn('handle', ['home', 'page'])->get() as $blueprint) {
            $existingHandles = array_column($blueprint->fields, 'handle');
            $missingFields = array_filter($editorialFields, fn (array $field): bool => ! in_array($field['handle'], $existingHandles, true));

            if ($missingFields !== []) {
                $saveBlueprint->handle([
                    'title' => $blueprint->title,
                    'fields' => [...$blueprint->fields, ...$missingFields],
                ], $blueprint);
            }
        }

        $storefront = Blueprint::query()->where('handle', 'storefront_pages')->first();
        $pageFields = [];
        foreach ([
            'catalog' => 'Catalog',
            'product' => 'Product detail',
            'cart' => 'Cart',
            'checkout' => 'Checkout',
            'order' => 'Order confirmation',
            'wishlist' => 'Wishlist',
            'account' => 'Customer account',
        ] as $handle => $label) {
            $pageFields[] = ['handle' => $handle, 'type' => 'group', 'label' => $label, 'fields' => [
                ['handle' => 'heading', 'type' => 'text', 'label' => match ($handle) {
                    'product' => 'Related products heading',
                    'order' => 'Thank-you heading',
                    default => 'Page heading',
                }],
                ['handle' => 'intro', 'type' => 'textarea', 'label' => $handle === 'product' ? 'Product service note' : 'Introduction'],
            ]];
        }

        if ($storefront === null) {
            $saveBlueprint->handle(['handle' => 'storefront_pages', 'title' => 'Storefront pages', 'fields' => $pageFields]);
        }

        if (! GlobalSet::query()->where('handle', 'storefront_pages')->exists()) {
            $importer->import(['globals' => [
                ['handle' => 'storefront_pages', 'title' => 'Storefront pages', 'blueprint' => 'storefront_pages'],
            ]]);
        }
    }
}
