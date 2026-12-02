<?php

namespace Weboldalnet\WebshopPickup\Models;

use Illuminate\Database\Eloquent\Model;
use Weboldalnet\WebshopAiDefault\Models\Concerns\UsesWebshopConnection;

/**
 * Naptár-kivétel egy napra (egy helyre vagy mindegyikre): zárva, áthelyezett munkanap / szünnap, kapacitás-felülírás.
 *
 * @property int $id
 * @property int|null $location_id
 * @property \Illuminate\Support\Carbon $date
 * @property bool $is_closed
 * @property bool|null $is_working_day
 * @property int|null $capacity
 * @property string|null $note
 */
class PickupDay extends Model
{
    use UsesWebshopConnection;

    protected $table = 'public.webshop_pickup_days';

    protected $fillable = ['location_id', 'date', 'is_closed', 'is_working_day', 'capacity', 'note'];

    protected $casts = [
        'location_id' => 'integer',
        'date' => 'date',
        'is_closed' => 'boolean',
        'is_working_day' => 'boolean',
        'capacity' => 'integer',
    ];

    public function location()
    {
        return $this->belongsTo(PickupLocation::class, 'location_id');
    }
}
