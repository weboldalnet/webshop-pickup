<?php

namespace Weboldalnet\WebshopPickup\Models;

use Illuminate\Database\Eloquent\Model;
use Weboldalnet\WebshopAiDefault\Models\Concerns\UsesWebshopConnection;

/**
 * Előrendelési idő és kapacitás-egység egy termékre vagy kategóriára (a termék felülírja a kategóriát, az a
 * beállítás alapértékét).
 *
 * @property string $scope product | category
 * @property int $scope_id
 * @property int|null $lead_days
 * @property float|null $capacity_units
 */
class PickupItemSetting extends Model
{
    use UsesWebshopConnection;

    public const SCOPE_PRODUCT = 'product';
    public const SCOPE_CATEGORY = 'category';

    protected $table = 'public.webshop_pickup_item_settings';

    protected $fillable = ['scope', 'scope_id', 'lead_days', 'capacity_units'];

    protected $casts = [
        'scope_id' => 'integer',
        'lead_days' => 'integer',
        'capacity_units' => 'float',
    ];
}
