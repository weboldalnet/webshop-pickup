{{--
    webshop-pickup › 1. „Hol veszed át?” (PickupLocationSection). A rejtett, kijelölt shipping_method=pickup rádió a
    webshop pénztár-JS-ének szól: így a „fizetés átvételkor”, a számlázás és az összesítő személyes átvételként működik.
--}}
<div class="card shadow-sm border-0 mb-4 ws-pickup-section" id="ws-pickup-location">
    <div class="card-header bg-primary text-white font-weight-bold h5">
        @if($checkoutStep)<span class="ws-pickup-step">{{ $checkoutStep }}</span>@endif
        {{ __('webshop-pickup::pickup.location.title') }}
    </div>
    <div class="card-body">
        <p class="text-muted fs-14 mb-3">{{ __('webshop-pickup::pickup.location.subtitle') }}</p>

        <input type="radio" name="shipping_method" value="pickup" class="ws-shipping-radio d-none" checked aria-hidden="true" tabindex="-1">

        <div class="ws-pickup-choices">
            @foreach($pickupLocations as $wsPickupLocation)
                @php
                    $wsPickupMeta = implode(' · ', array_filter([$wsPickupLocation->address, $wsPickupLocation->hoursSummary()]));
                @endphp
                <label class="ws-pickup-choice @if($pickupSelectedLocation === $wsPickupLocation->id) is-selected @endif">
                    <input type="radio" name="pickup_location_id" value="{{ $wsPickupLocation->id }}" class="js-pickup-location"
                           data-name="{{ $wsPickupLocation->name }}"
                           @if($pickupSelectedLocation === $wsPickupLocation->id) checked @endif>
                    <span class="ws-pickup-choice-body">
                        <span class="ws-pickup-choice-title">{{ $wsPickupLocation->name }}</span>
                        @if($wsPickupMeta !== '')
                            <span class="ws-pickup-choice-meta">{{ $wsPickupMeta }}</span>
                        @endif
                    </span>
                </label>
            @endforeach
        </div>
        @error('pickup_location_id')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
</div>

@include('webshop-pickup::checkout.assets')
