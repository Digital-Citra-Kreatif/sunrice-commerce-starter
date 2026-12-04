<?php

declare(strict_types=1);

namespace Sunrice\CommerceStarter;

/**
 * One storefront at a time. Each store switches itself on with its own
 * `{SLUG}_STOREFRONT` setting; when two are on, the first provider Laravel
 * boots keeps the site and the others stay off. Importers report the clash.
 */
final class ActiveStarter
{
    private static ?string $slug = null;

    private static ?int $app = null;

    public static function claim(string $slug): bool
    {
        self::forOtherApps();
        self::$slug ??= $slug;

        return self::$slug === $slug;
    }

    public static function current(): ?string
    {
        self::forOtherApps();

        return self::$slug;
    }

    /** A fresh application (tests) starts with no active starter. */
    private static function forOtherApps(): void
    {
        $id = spl_object_id(app());
        if (self::$app !== $id) {
            self::$app = $id;
            self::$slug = null;
        }
    }
}
