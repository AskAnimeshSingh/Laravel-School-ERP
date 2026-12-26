<?php

namespace App\Services;

use App\Models\SidebarItem;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class SidebarService
{
    private const CACHE_VERSION_KEY = 'sidebar:version';

    /**
     * @return list<array<string, mixed>>
     */
    public function forUser(User $user, ?string $locale = null): array
    {
        $locale ??= $user->locale ?: app()->getLocale();
        $roleCode = $user->role?->code ?? 'guest';
        $version = Cache::get(self::CACHE_VERSION_KEY, 1);
        $cacheKey = "sidebar:{$roleCode}:{$locale}:u{$user->id}:v{$version}";

        $tree = Cache::remember($cacheKey, now()->addHour(), function () use ($user, $locale): array {
            $items = SidebarItem::query()
                ->whereNull('parent_id')
                ->where('is_active', true)
                ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
                ->orderBy('sort_order')
                ->get();

            return $this->mapVisible($items, $user, $locale);
        });

        return $this->markActive($tree);
    }

    /**
     * The highlight depends on the current page, so it is worked out after the
     * cached menu is read.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private function markActive(array $items): array
    {
        return array_map(function (array $item): array {
            $item['children'] = $this->markActive($item['children']);
            $item['active'] = $this->isActive($item);

            return $item;
        }, $items);
    }

    /**
     * @param  Collection<int, SidebarItem>  $items
     * @return list<array<string, mixed>>
     */
    private function mapVisible(Collection $items, User $user, string $locale): array
    {
        $tree = [];

        foreach ($items as $item) {
            if ($item->permission_key) {
                $allowed = str_contains($item->permission_key, '|')
                    ? $user->hasAnyPermission(...explode('|', $item->permission_key))
                    : $user->hasPermission($item->permission_key);

                if (! $allowed) {
                    continue;
                }
            }

            $children = $item->children
                ? $this->mapVisible($item->children, $user, $locale)
                : [];

            if ($item->children && $item->children->isNotEmpty() && $children === [] && ! $item->route_name && ! $item->url) {
                continue;
            }

            $tree[] = [
                'key' => $item->key,
                'label' => $item->label($locale),
                'icon' => $item->icon,
                'route' => $item->route_name,
                'url' => $item->url,
                'href' => $this->resolveHref($item),
                'children' => $children,
            ];
        }

        return $tree;
    }

    private function resolveHref(SidebarItem $item): ?string
    {
        if ($item->route_name && Route::has($item->route_name)) {
            return route($item->route_name);
        }

        return $item->url;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function isActive(array $item): bool
    {
        if (in_array(true, array_column($item['children'], 'active'), true)) {
            return true;
        }

        // "students.index" also covers "students.show", "students.create" and so on.
        if ($item['route'] && request()->routeIs($item['route'], Str::beforeLast($item['route'], '.index').'.*')) {
            return true;
        }

        return $item['url'] && request()->is(ltrim($item['url'], '/'));
    }

    public function bumpCache(): void
    {
        $version = (int) Cache::get(self::CACHE_VERSION_KEY, 1);
        Cache::forever(self::CACHE_VERSION_KEY, $version + 1);
    }
}
