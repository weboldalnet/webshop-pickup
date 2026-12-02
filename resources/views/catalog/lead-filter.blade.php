{{-- webshop-pickup › előrendelés-szűrő a kategóriaoldal szűrő-oszlopában (LeadTimeFilter). --}}
@php
    $wsLeadOptions = $wsCatalogFilter->optionsFor($category);
    $wsLeadSelected = (string) request(\Weboldalnet\WebshopPickup\Catalog\LeadTimeFilter::PARAMETER, '');
@endphp
<div class="ws-filter-group mb-4">
    <h6 class="font-weight-bold border-bottom pb-2">{{ __('webshop-pickup::pickup.filter.title') }}</h6>
    <div class="custom-control custom-radio mb-1">
        <input type="radio" class="custom-control-input js-filter-input" id="pickup_lead_all" name="pickup_lead" value="" @if($wsLeadSelected === '') checked @endif>
        <label class="custom-control-label" for="pickup_lead_all">{{ __('webshop-pickup::pickup.filter.all') }}</label>
    </div>
    @foreach($wsLeadOptions as $wsLeadOption)
        <div class="custom-control custom-radio mb-1">
            <input type="radio" class="custom-control-input js-filter-input" id="pickup_lead_{{ $wsLeadOption }}" name="pickup_lead"
                   value="{{ $wsLeadOption }}" @if($wsLeadSelected === $wsLeadOption) checked @endif>
            <label class="custom-control-label" for="pickup_lead_{{ $wsLeadOption }}">{{ __('webshop-pickup::pickup.filter.option_' . $wsLeadOption) }}</label>
        </div>
    @endforeach
</div>
