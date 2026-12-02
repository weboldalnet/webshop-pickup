<?php

namespace Weboldalnet\WebshopPickup\Models;

use Illuminate\Database\Eloquent\Model;
use Weboldalnet\WebshopAiDefault\Models\Concerns\UsesWebshopConnection;
use Weboldalnet\WebshopAiDefault\Models\WebshopOrder;

/**
 * Egy rendelés átvételi foglalása: hely, nap, idősáv, lefoglalt kapacitás-egység. Lemondáskor és sikertelen
 * fizetéskor felszabadul (status = released).
 *
 * @property int $id
 * @property int $order_id
 * @property int $location_id
 * @property \Illuminate\Support\Carbon $pickup_date
 * @property string $slot
 * @property float $units
 * @property string $status
 */
class PickupReservation extends Model
{
    use UsesWebshopConnection;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_RELEASED = 'released';

    protected $table = 'public.webshop_pickup_reservations';

    protected $fillable = ['order_id', 'location_id', 'pickup_date', 'slot', 'units', 'status'];

    protected $casts = [
        'order_id' => 'integer',
        'location_id' => 'integer',
        'pickup_date' => 'date',
        'units' => 'float',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function order()
    {
        return $this->belongsTo(WebshopOrder::class, 'order_id');
    }

    public function location()
    {
        return $this->belongsTo(PickupLocation::class, 'location_id');
    }
}
