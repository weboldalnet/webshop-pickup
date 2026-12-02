<?php

namespace Weboldalnet\WebshopPickup\Models;

use Illuminate\Database\Eloquent\Model;
use Weboldalnet\WebshopAiDefault\Models\Concerns\UsesWebshopConnection;

/**
 * Átvételi hely (pl. „Diósgyőri cukrászda”): cím, nyitvatartás naponta, idősávok, napi és idősávonkénti kapacitás.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $address
 * @property string|null $phone
 * @property array|null $opening_hours  1 (hétfő) … 7 (vasárnap) => ['open' => '09:00', 'close' => '19:00'] | null
 * @property array|null $slots          [['from' => '09:00', 'to' => '11:00'], …]
 * @property int|null $daily_capacity
 * @property int|null $slot_capacity
 * @property bool $is_active
 */
class PickupLocation extends Model
{
    use UsesWebshopConnection;

    protected $table = 'public.webshop_pickup_locations';

    protected $fillable = [
        'name', 'slug', 'address', 'phone', 'opening_hours', 'slots', 'daily_capacity', 'slot_capacity', 'note',
        'sort_order', 'is_active',
    ];

    protected $casts = [
        'opening_hours' => 'array',
        'slots' => 'array',
        'daily_capacity' => 'integer',
        'slot_capacity' => 'integer',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /** Egy nap (ISO: 1 = hétfő) nyitvatartása, vagy null, ha zárva. */
    public function hoursFor(int $isoWeekday): ?array
    {
        $hours = ($this->opening_hours ?? [])[$isoWeekday] ?? ($this->opening_hours ?? [])[(string) $isoWeekday] ?? null;

        return is_array($hours) && !empty($hours['open']) && !empty($hours['close']) ? $hours : null;
    }

    /**
     * Az idősávok egy napra: csak a nyitvatartáson belüliek.
     *
     * @return array<int, array{from: string, to: string, value: string, label: string}>
     */
    public function slotsFor(int $isoWeekday): array
    {
        $hours = $this->hoursFor($isoWeekday);
        if (!$hours) {
            return [];
        }

        $slots = [];
        foreach ((array) ($this->slots ?? []) as $slot) {
            $from = (string) ($slot['from'] ?? '');
            $to = (string) ($slot['to'] ?? '');
            if ($from === '' || $to === '' || $from < $hours['open'] || $to > $hours['close'] || $from >= $to) {
                continue;
            }
            $slots[] = ['from' => $from, 'to' => $to, 'value' => $from . '-' . $to, 'label' => self::slotLabel($from . '-' . $to)];
        }

        return $slots;
    }

    /** „09:00-11:00” → „9:00–11:00”. */
    public static function slotLabel(string $value): string
    {
        return implode('–', array_map(fn ($t) => ltrim($t, '0') ?: '0', explode('-', $value, 2)));
    }

    /** A nyitvatartás rövid szövege (ha minden nyitvatartási nap egyforma: „nyitva 9–19”). */
    public function hoursSummary(): string
    {
        $distinct = collect(range(1, 7))->map(fn ($d) => $this->hoursFor($d))->filter()->unique(fn ($h) => $h['open'] . $h['close']);
        if ($distinct->count() !== 1) {
            return '';
        }
        $h = $distinct->first();

        return __('webshop-pickup::pickup.open_hours', [
            'from' => self::shortTime($h['open']),
            'to' => self::shortTime($h['close']),
        ]);
    }

    private static function shortTime(string $time): string
    {
        [$hour, $minute] = array_pad(explode(':', $time), 2, '00');

        return ltrim($hour, '0') . ($minute !== '00' ? ':' . $minute : '');
    }
}
