<?php

namespace App\Services\Website;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class WebsiteOrder
{
    /**
     * Move one record a step up or down among its siblings.
     *
     * @param  Collection<int, Model>  $siblings  already in display order
     */
    public static function move(Collection $siblings, int $id, string $direction): void
    {
        $items = $siblings->values()->all();
        $from = array_search($id, array_column($items, 'id'), true);
        $to = $from + ($direction === 'up' ? -1 : 1);

        if ($from === false || ! isset($items[$to])) {
            return;
        }

        [$items[$from], $items[$to]] = [$items[$to], $items[$from]];

        foreach ($items as $position => $item) {
            $item->update(['sort_order' => ($position + 1) * 10]);
        }
    }
}
