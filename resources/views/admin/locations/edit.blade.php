@extends('admin.layouts.layout')
@section('title', $location ? 'Átvételi hely szerkesztése' : 'Új átvételi hely')

@section('content')
    @php
        $wsHours = old('hours', $location ? collect($location->opening_hours ?? [])->map(fn ($h) => $h ?: ['closed' => 1])->all() : []);
        $wsSlots = old('slots', $location ? ($location->slots ?? []) : [
            ['from' => '09:00', 'to' => '11:00'], ['from' => '11:00', 'to' => '13:00'], ['from' => '13:00', 'to' => '15:00'],
            ['from' => '15:00', 'to' => '17:00'], ['from' => '17:00', 'to' => '19:00'],
        ]);
        $wsSlots = array_values($wsSlots);
        $wsSlots[] = ['from' => '', 'to' => ''];
    @endphp

    <div class="container-fluid ws-editor mt-3 mb-150" style="max-width: 900px">
        @include('admin.webshop.partials.alerts')
        @include('admin.webshop.partials.form-errors')

        <div class="ws-editor-head">
            <div>
                <span class="ws-editor-kicker">Átvételi hely</span>
                <h2 class="ws-editor-title mb-0">{{ $location->name ?? 'Új átvételi hely' }}</h2>
            </div>
            <div class="ws-editor-head-actions">
                <a href="{{ route('admin.webshop.pickup.locations.index') }}" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left"></i> Átvételi helyek</a>
            </div>
        </div>

        <form method="POST" action="{{ $location ? route('admin.webshop.pickup.locations.update', $location) : route('admin.webshop.pickup.locations.store') }}">
            @csrf
            @if($location) @method('PUT') @endif

            <div class="ws-card">
                <header class="ws-card-head">
                    <span class="ws-card-icon"><i class="fa-solid fa-store"></i></span>
                    <div class="ws-card-heading"><h3 class="ws-card-title">Alapadatok</h3></div>
                </header>

                <div class="form-row">
                    <div class="form-group col-md-7">
                        <label for="name">Név <span class="ws-req">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" value="{{ old('name', $location->name ?? '') }}" required>
                        <span class="ws-hint">A pénztárban a kártyán, a levélben és a gyártási listán, pl. Diósgyőri cukrászda.</span>
                    </div>
                    <div class="form-group col-md-5">
                        <label for="slug">Rövid név</label>
                        <input type="text" class="form-control" id="slug" name="slug" value="{{ old('slug', $location->slug ?? '') }}">
                        <span class="ws-hint">A landoló gombja ezzel választja elő: /webshop?atvetel=diosgyor. Üresen a névből készül.</span>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-7">
                        <label for="address">Cím</label>
                        <input type="text" class="form-control" id="address" name="address" value="{{ old('address', $location->address ?? '') }}">
                    </div>
                    <div class="form-group col-md-5">
                        <label for="phone">Telefonszám</label>
                        <input type="text" class="form-control" id="phone" name="phone" value="{{ old('phone', $location->phone ?? '') }}">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label for="daily_capacity">Napi kapacitás</label>
                        <input type="number" min="0" class="form-control" id="daily_capacity" name="daily_capacity" value="{{ old('daily_capacity', $location->daily_capacity ?? '') }}">
                        <span class="ws-hint">Egységben; üresen a beállítás alapértéke.</span>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="slot_capacity">Rendelés idősávonként</label>
                        <input type="number" min="1" class="form-control" id="slot_capacity" name="slot_capacity" value="{{ old('slot_capacity', $location->slot_capacity ?? '') }}">
                        <span class="ws-hint">Legfeljebb ennyi átvétel egy idősávban; üresen nincs korlát.</span>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="sort_order">Sorrend</label>
                        <input type="number" min="0" class="form-control" id="sort_order" name="sort_order" value="{{ old('sort_order', $location->sort_order ?? 0) }}">
                    </div>
                </div>
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" @if(old('is_active', $location->is_active ?? true)) checked @endif>
                    <label class="custom-control-label" for="is_active">Aktív</label>
                </div>
                <span class="ws-hint d-block">Kikapcsolva a pénztárban nem választható; a meglévő foglalások megmaradnak.</span>
            </div>

            <div class="ws-card">
                <header class="ws-card-head">
                    <span class="ws-card-icon"><i class="fa-regular fa-clock"></i></span>
                    <div class="ws-card-heading">
                        <h3 class="ws-card-title">Nyitvatartás</h3>
                        <span class="ws-card-lead">Zárt napon nem választható átvétel; az idősávok a nyitvatartáson belül jelennek meg.</span>
                    </div>
                </header>
                @foreach($weekdays as $wsDay => $wsDayName)
                    @php
                        $wsRow = $wsHours[$wsDay] ?? $wsHours[(string) $wsDay] ?? ($location ? ['closed' => 1] : ['open' => '09:00', 'close' => '19:00']);
                    @endphp
                    <div class="form-row align-items-center mb-2">
                        <div class="col-4 col-md-3 font-weight-bold">{{ $wsDayName }}</div>
                        <div class="col-4 col-md-3"><input type="time" class="form-control" name="hours[{{ $wsDay }}][open]" value="{{ $wsRow['open'] ?? '' }}" aria-label="{{ $wsDayName }} nyitás"></div>
                        <div class="col-4 col-md-3"><input type="time" class="form-control" name="hours[{{ $wsDay }}][close]" value="{{ $wsRow['close'] ?? '' }}" aria-label="{{ $wsDayName }} zárás"></div>
                        <div class="col-12 col-md-3 mt-1 mt-md-0">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="closed{{ $wsDay }}" name="hours[{{ $wsDay }}][closed]" value="1" @if(!empty($wsRow['closed'])) checked @endif>
                                <label class="custom-control-label" for="closed{{ $wsDay }}">Zárva</label>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="ws-card">
                <header class="ws-card-head">
                    <span class="ws-card-icon"><i class="fa-solid fa-table-cells"></i></span>
                    <div class="ws-card-heading">
                        <h3 class="ws-card-title">Idősávok</h3>
                        <span class="ws-card-lead">Mettől meddig vehető át a rendelés, pl. 9:00–11:00. Üres sor nem mentődik; mentés után újabb üres sor jelenik meg.</span>
                    </div>
                </header>
                @foreach($wsSlots as $wsIndex => $wsSlot)
                    <div class="form-row mb-2">
                        <div class="col-5 col-md-3"><input type="time" class="form-control" name="slots[{{ $wsIndex }}][from]" value="{{ $wsSlot['from'] ?? '' }}" aria-label="Idősáv eleje"></div>
                        <div class="col-1 text-center pt-2">–</div>
                        <div class="col-5 col-md-3"><input type="time" class="form-control" name="slots[{{ $wsIndex }}][to]" value="{{ $wsSlot['to'] ?? '' }}" aria-label="Idősáv vége"></div>
                    </div>
                @endforeach
            </div>

            <div class="ws-card">
                <div class="form-group mb-0">
                    <label for="note">Belső megjegyzés</label>
                    <textarea class="form-control" id="note" name="note" rows="2">{{ old('note', $location->note ?? '') }}</textarea>
                    <span class="ws-hint">Csak az adminban látszik.</span>
                </div>
            </div>

            <div class="admin-save-box">
                <div class="admin-save-btn-container mx-auto">
                    <button type="submit" class="btn btn-primary fs-18 fw-600"><i class="fa fa-save"></i> Mentés</button>
                    <a href="{{ route('admin.webshop.pickup.locations.index') }}" class="btn btn-secondary fs-18">Vissza</a>
                </div>
            </div>
        </form>
    </div>
    <link rel="stylesheet" href="/packages/webshop/admin/css/webshop-admin.css">
@endsection
