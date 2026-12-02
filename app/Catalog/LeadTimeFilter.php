<?php

namespace Weboldalnet\WebshopPickup\Catalog;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Weboldalnet\WebshopAiDefault\Catalog\WebshopCatalogFilter;
use Weboldalnet\WebshopAiDefault\Models\WebshopCategory;
use Weboldalnet\WebshopAiDefault\Models\WebshopProduct;
use Weboldalnet\WebshopPickup\Services\PickupCalendar;

/**
 * Előrendelés-szűrő a kategóriaoldalon (Kisgergely-terv): „2 munkanap”, „3 munkanap”, „4 vagy több munkanap”.
 * Az előrendelési idő termék → kategória → alapérték öröklésű, ezért a szűrés a kategória termékeire számolt
 * értékből megy (egy kategóriában néhány száz termék).
 */
class LeadTimeFilter extends WebshopCatalogFilter
{
    public const PARAMETER = 'pickup_lead';
    public const OPTIONS = ['2', '3', '4plus'];

    public function key(): string
    {
        return 'pickup_lead';
    }

    public function view(): string
    {
        return 'webshop-pickup::catalog.lead-filter';
    }

    public function sort(): int
    {
        return 5;
    }

    public function visible(WebshopCategory $category): bool
    {
        return count($this->optionsFor($category)) > 1;
    }

    /** A kategóriában előforduló előrendelési idők választható csoportjai (egyetlen csoportnál nincs mit szűrni). */
    public function optionsFor(WebshopCategory $category): array
    {
        $calendar = new PickupCalendar();
        $groups = [];
        // a főkategória listája az alkategóriák termékeit is mutatja (WebshopCategoryListing, 1.2+) — a szűrő is azokból számol
        $query = class_exists(\Weboldalnet\WebshopAiDefault\Catalog\WebshopCategoryListing::class)
            ? \Weboldalnet\WebshopAiDefault\Catalog\WebshopCategoryListing::productQuery($category)
            : $category->products();
        foreach ($query->active()->get(['webshop_products.id', 'webshop_products.category_id']) as $product) {
            $groups[self::group($calendar->productLeadDays((int) $product->id, $product->category_id))] = true;
        }

        return array_values(array_filter(self::OPTIONS, fn ($option) => isset($groups[$option])));
    }

    public function apply(Builder|Relation $query, array $filters): void
    {
        $wanted = (string) ($filters[self::PARAMETER] ?? '');
        if (!in_array($wanted, self::OPTIONS, true)) {
            return;
        }

        // a már szűrt lekérdezés másolatának termékei (Builder és kapcsolat esetén is), az előrendelési idejük szerint
        $calendar = new PickupCalendar();
        $matching = (clone $query)->get(['webshop_products.id', 'webshop_products.category_id'])
            ->filter(fn (WebshopProduct $product) => self::group($calendar->productLeadDays((int) $product->id, $product->category_id)) === $wanted)
            ->pluck('id')
            ->all();

        $query->whereIn('webshop_products.id', $matching ?: [0]);
    }

    public static function group(int $days): string
    {
        return $days >= 4 ? '4plus' : (string) max(2, $days);
    }
}
