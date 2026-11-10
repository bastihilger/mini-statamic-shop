<?php

namespace Bastihilger\MiniStatamicShop\StaticCaching;

use Statamic\Contracts\Entries\Entry;
use Statamic\StaticCaching\Invalidator;

/**
 * Wraps the site's static cache invalidator so that saving an order never
 * touches the static cache. Orders are saved on every checkout, Stripe webhook
 * and payment check, and with invalidation rules set to "all" each of those
 * saves would flush every cached page.
 */
class SkipOrdersInvalidator implements Invalidator
{
    public function __construct(protected Invalidator $invalidator)
    {
    }

    public function invalidate($item)
    {
        if (! $this->isOrder($item)) {
            $this->invalidator->invalidate($item);
        }
    }

    public function refresh($item)
    {
        if (! $this->isOrder($item)) {
            $this->invalidator->refresh($item);
        }
    }

    protected function isOrder($item): bool
    {
        return $item instanceof Entry
            && $item->collectionHandle() === config('mini-shop.collections.orders');
    }
}
