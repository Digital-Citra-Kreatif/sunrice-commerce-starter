<?php

declare(strict_types=1);

namespace Sela\Storefront;

use Closure;
use Illuminate\Http\Request;
use Sunrice\Account\Routing\AccountRoutes;
use Sunrice\Cms\Support\Locales;
use Symfony\Component\HttpFoundation\Response;

final class RedirectLegacyStoreAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $name = str($request->route()?->getName() ?? '')->beforeLast('.locale')->toString();
        if (! in_array($name, [
            'sunrice.account.login',
            'sunrice.account.login.attempt',
            'sunrice.account.code',
            'sunrice.account.code.send',
            'sunrice.account.code.consume',
            'sunrice.account.google',
            'sunrice.account.register',
            'sunrice.account.register.store',
        ], true)) {
            return $next($request);
        }

        [$locale] = Locales::split($request->path());
        $url = AccountRoutes::url($name, locale: $locale, portal: 'store');
        if ($query = $request->getQueryString()) {
            $url .= '?'.$query;
        }

        return redirect()->to($url, $request->isMethodSafe() ? 302 : 307);
    }
}
