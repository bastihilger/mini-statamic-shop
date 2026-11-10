<?php

namespace Bastihilger\MiniStatamicShop\Http\Middleware;

use Bastihilger\MiniStatamicShop\ShopPages;
use Closure;
use Illuminate\Http\Request;

/**
 * The cart, checkout, thank-you and cancel pages show the visitor's own cart
 * and address, so Statamic's static cache must never store them.
 */
class MarkShopPagesUncacheable
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (ShopPages::isPersonal($request)) {
            $response->headers->set('X-Statamic-Uncacheable', 'true');
        }

        return $response;
    }
}
