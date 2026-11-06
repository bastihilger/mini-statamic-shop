<?php

namespace Bastihilger\MiniStatamicShop;

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\Term;

class Products
{
    public function field(string $key): string
    {
        return config("mini-shop.fields.{$key}", $key);
    }

    /**
     * Published products, sorted by the sort field and title, optionally
     * filtered by the configured categories taxonomy.
     */
    public function sorted(?string $categorySlug = null): Collection
    {
        $products = $this->published();

        if (config('mini-shop.categories')) {
            $category = $this->activeCategory($categorySlug);

            $products = $products->filter(
                fn ($product) => $category && in_array($category->slug(), Arr::wrap($product->get($this->field('category'))))
            );
        }

        return $products
            ->sortBy(fn ($product) => $product->get($this->field('sort')).'-'.$product->get('title'))
            ->values();
    }

    /**
     * Terms of the categories taxonomy that have at least one published product, by title.
     * Counted here instead of with the taxonomy tag's min_count, which also counts drafts
     * and does not work with terms in the database.
     */
    public function categories(): Collection
    {
        if (! $taxonomy = config('mini-shop.categories')) {
            return collect();
        }

        $used = $this->published()
            ->flatMap(fn ($product) => Arr::wrap($product->get($this->field('category'))))
            ->unique()
            ->all();

        return Term::query()
            ->where('taxonomy', $taxonomy)
            ->get()
            ->filter(fn ($term) => in_array($term->slug(), $used))
            ->sortBy(fn ($term) => mb_strtolower($term->title()))
            ->values();
    }

    /**
     * The requested category, or the first one that has products.
     */
    public function activeCategory(?string $categorySlug = null)
    {
        $taxonomy = config('mini-shop.categories');

        return $categorySlug
            ? Term::find("{$taxonomy}::{$categorySlug}")
            : $this->categories()->first();
    }

    protected function published(): Collection
    {
        return Entry::query()
            ->where('collection', config('mini-shop.collections.products'))
            ->whereStatus('published')
            ->get();
    }

    public function count(): int
    {
        return Entry::query()
            ->where('collection', config('mini-shop.collections.products'))
            ->whereStatus('published')
            ->count();
    }

    public function find(?string $id)
    {
        $entry = $id ? Entry::find($id) : null;

        if (! $entry || $entry->collectionHandle() !== config('mini-shop.collections.products') || ! $entry->published()) {
            return null;
        }

        return $entry;
    }

    /**
     * The product as the front end needs it. Prices come from the entry, never from the browser.
     */
    public function toArray($entry): array
    {
        $image = $entry->augmentedValue($this->field('image'))->value();
        if ($image instanceof Collection || is_array($image)) {
            $image = collect($image)->first();
        }

        return [
            'id' => $entry->id(),
            'title' => $entry->get('title'),
            'url' => $entry->url(),
            'image' => $image ? $image->url() : '',
            'articles' => $this->articles($entry)->values()->all(),
        ];
    }

    public function articles($entry): Collection
    {
        return collect($entry->get($this->field('articles')) ?? [])
            ->filter(fn ($article) => is_array($article)
                && ($article['enabled'] ?? true)
                && filled($article[$this->field('price')] ?? null)
                && filled($article[$this->field('article_number')] ?? null))
            ->map(function ($article) {
                $price = Money::parse($article[$this->field('price')]);

                return [
                    'article_number' => (string) $article[$this->field('article_number')],
                    'price' => $price,
                    'readable_price' => Money::decimal($price),
                    'attributes' => collect($article[$this->field('attributes')] ?? [])
                        ->filter(fn ($attribute) => is_array($attribute) && filled($attribute['title'] ?? null))
                        ->map(fn ($attribute) => [
                            'title' => $attribute['title'],
                            'value' => $attribute['value'] ?? '',
                        ])
                        ->values()
                        ->all(),
                ];
            });
    }

    public function article($entry, string $articleNumber): ?array
    {
        return $this->articles($entry)->firstWhere('article_number', $articleNumber);
    }
}
