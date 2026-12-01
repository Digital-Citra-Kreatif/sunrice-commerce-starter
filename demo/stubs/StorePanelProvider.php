<?php

declare(strict_types=1);

namespace App\Providers;

use Sunrice\Account\AccountPlugin;
use Sunrice\Account\Admin\AccountUserResource;
use Sunrice\Admin\Panel;
use Sunrice\Admin\PanelProvider;
use Sunrice\Cms\CmsPlugin;
use Sunrice\Commerce\CommercePlugin;

final class StorePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel->path('admin')
            ->userResource(AccountUserResource::class)
            ->plugin(CmsPlugin::make())
            ->plugin(AccountPlugin::make())
            ->plugin(CommercePlugin::make());
    }
}
