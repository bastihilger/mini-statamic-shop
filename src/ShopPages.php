<?php

namespace Bastihilger\MiniStatamicShop;

use Illuminate\Http\Request;

/**
 * The shop pages that show the visitor's own cart or address (cart, checkout,
 * thank-you, cancel). They must never be stored by Statamic's static cache.
 */
class ShopPages
{
    public static function isPersonal(Request $request): bool
    {
        $path = trim($request->path(), '/');

        return collect(config('mini-shop.urls'))
            ->only(['cart', 'checkout', 'thankyou', 'cancel'])
            ->filter()
            ->contains(fn ($url) => trim(parse_url($url, PHP_URL_PATH) ?? '', '/') === $path);
    }

    /**
     * Whether the current page may end up in Statamic's static cache, so it
     * must not contain the visitor's cart.
     */
    public static function mayBeCached(Request $request): bool
    {
        return config('statamic.static_caching.strategy') !== null
            && ! static::isPersonal($request);
    }
}
