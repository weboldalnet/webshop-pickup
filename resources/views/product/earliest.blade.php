{{--
    webshop-pickup › termékoldal, vásárlás doboz (WebshopProductPage::slot 'buy.after_price'): hány munkanappal előre
    rendelhető, és a legkorábbi átvételi nap — ezzel a termékkel egyedül a kosárban (a pénztár a teljes kosárral számol).
--}}
@php
    $wsPickupCalendar = new \Weboldalnet\WebshopPickup\Services\PickupCalendar();
    $wsPickupLead = $wsPickupCalendar->productLeadDays((int) $product->id, $product->category_id);
    $wsPickupEarliest = $wsPickupCalendar->earliestDate($wsPickupLead);
@endphp
<div class="ws-pickup-product-info mb-4">
    <div class="ws-pickup-product-lead">
        <i class="fa-regular fa-calendar" aria-hidden="true"></i>
        {{ __('webshop-pickup::pickup.product.lead', ['days' => $wsPickupLead]) }}
    </div>
    <div class="ws-pickup-product-earliest">
        <span class="text-muted">{{ __('webshop-pickup::pickup.product.earliest') }}</span>
        <strong>{{ \Weboldalnet\WebshopPickup\Support\PickupSelection::shortDateLabel($wsPickupEarliest) }}</strong>
    </div>
</div>
@once
    @push('styles')
        <style>
            .ws-pickup-product-info { padding: 10px 12px; border-radius: 8px; background: #f8f5ef; font-size: 14px; }
            .ws-pickup-product-lead { font-weight: 600; margin-bottom: 4px; display: flex; gap: 8px; align-items: center; }
            .ws-pickup-product-earliest { display: flex; flex-wrap: wrap; gap: 4px 8px; }
        </style>
    @endpush
@endonce
