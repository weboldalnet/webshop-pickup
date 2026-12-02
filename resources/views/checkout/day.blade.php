{{--
    webshop-pickup › 2. „Melyik napon?” (PickupDaySection). A naptárt a JS rajzolja a hely és a hónap szerint
    (site.webshop-pickup.calendar); a választott nap a rejtett pickup_date mezőbe kerül.
--}}
@php
    // a naptár JS-ének szövegei (a többsoros @json(...) a Blade-ben nem fordul le: a tömb előbb itt áll össze)
    $wsPickupI18n = [
        'weekdays' => __('webshop-pickup::pickup.day.weekdays'),
        'prev' => __('webshop-pickup::pickup.day.prev'),
        'next' => __('webshop-pickup::pickup.day.next'),
        'none_selected' => __('webshop-pickup::pickup.day.none_selected'),
        'pick_day_first' => __('webshop-pickup::pickup.slot.pick_day_first'),
        'no_slots' => __('webshop-pickup::pickup.slot.none'),
        'slot_full' => __('webshop-pickup::pickup.slot.full'),
        'summary_title' => __('webshop-pickup::pickup.summary.title'),
    ];
@endphp
<div class="card shadow-sm border-0 mb-4 ws-pickup-section" id="ws-pickup-day"
     data-calendar-url="{{ route('site.webshop-pickup.calendar') }}"
     data-slots-url="{{ route('site.webshop-pickup.slots') }}"
     data-i18n='@json($wsPickupI18n)'>
    <div class="card-header bg-primary text-white font-weight-bold h5">
        @if($checkoutStep)<span class="ws-pickup-step">{{ $checkoutStep }}</span>@endif
        {{ __('webshop-pickup::pickup.day.title') }}
    </div>
    <div class="card-body">
        <p class="text-muted fs-14 mb-3">{{ __('webshop-pickup::pickup.day.subtitle') }}</p>

        <div class="ws-pickup-day-layout">
            <div class="ws-pickup-calendar js-pickup-calendar" aria-live="polite"></div>
            <div class="ws-pickup-day-info">
                <div class="ws-pickup-info js-pickup-earliest">
                    <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                    <span></span>
                </div>
                <div class="ws-pickup-info ws-pickup-info-warn js-pickup-full d-none">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span></span>
                </div>
                <div class="ws-pickup-selected js-pickup-selected">
                    <i class="fa-regular fa-calendar-check" aria-hidden="true"></i>
                    <span>{{ __('webshop-pickup::pickup.day.none_selected') }}</span>
                </div>
            </div>
        </div>
        <ul class="ws-pickup-legend">
            <li><span class="ws-pickup-legend-mark is-selected"></span>{{ __('webshop-pickup::pickup.day.legend_selected') }}</li>
            <li><span class="ws-pickup-legend-mark is-available"></span>{{ __('webshop-pickup::pickup.day.legend_available') }}</li>
            <li><span class="ws-pickup-legend-mark is-full"></span>{{ __('webshop-pickup::pickup.day.legend_full') }}</li>
        </ul>

        <input type="hidden" name="pickup_date" class="js-pickup-date" value="{{ $pickupSelectedDate }}">
        @error('pickup_date')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
</div>
