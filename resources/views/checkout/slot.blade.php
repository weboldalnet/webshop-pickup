{{--
    webshop-pickup › 3. „Melyik idősávban?” (PickupSlotSection). A sávokat a JS tölti a választott naphoz.
--}}
<div class="card shadow-sm border-0 mb-4 ws-pickup-section" id="ws-pickup-slot" data-selected="{{ $pickupSelectedSlot }}">
    <div class="card-header bg-primary text-white font-weight-bold h5">
        @if($checkoutStep)<span class="ws-pickup-step">{{ $checkoutStep }}</span>@endif
        {{ __('webshop-pickup::pickup.slot.title') }}
    </div>
    <div class="card-body">
        <p class="text-muted fs-14 mb-3 js-pickup-slot-subtitle">{{ __('webshop-pickup::pickup.slot.subtitle_plain') }}</p>
        <div class="ws-pickup-slots js-pickup-slots" role="radiogroup" aria-label="{{ __('webshop-pickup::pickup.slot.title') }}">
            <span class="text-muted">{{ __('webshop-pickup::pickup.slot.pick_day_first') }}</span>
        </div>
        @error('pickup_slot')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
</div>
