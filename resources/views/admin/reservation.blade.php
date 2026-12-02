@extends('admin.layouts.layout')
@section('title', 'Átvétel módosítása')

@section('content')
    <div class="container-fluid ws-editor mt-3 mb-150" style="max-width: 700px">
        @include('admin.webshop.partials.alerts')
        @include('admin.webshop.partials.form-errors')

        <div class="ws-editor-head">
            <div>
                <span class="ws-editor-kicker">Rendelés {{ $reservation->order->order_number ?? '#' . $reservation->order_id }}</span>
                <h2 class="ws-editor-title mb-0">Átvétel módosítása</h2>
            </div>
            <div class="ws-editor-head-actions">
                <a href="{{ route('admin.webshop.pickup.production.index', ['date' => $reservation->pickup_date->format('Y-m-d')]) }}" class="btn btn-outline-secondary">
                    <i class="fa-solid fa-arrow-left"></i> Gyártási lista
                </a>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.webshop.pickup.reservations.update', $reservation) }}">
            @csrf @method('PUT')
            <div class="ws-card">
                <div class="form-group">
                    <label for="location_id">Átvételi hely <span class="ws-req">*</span></label>
                    <select class="form-control" id="location_id" name="location_id" required>
                        @foreach($locations as $wsLocation)
                            <option value="{{ $wsLocation->id }}" @if((int) old('location_id', $reservation->location_id) === $wsLocation->id) selected @endif>{{ $wsLocation->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="pickup_date">Átvétel napja <span class="ws-req">*</span></label>
                        <input type="date" class="form-control" id="pickup_date" name="pickup_date" value="{{ old('pickup_date', $reservation->pickup_date->format('Y-m-d')) }}" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="slot">Idősáv <span class="ws-req">*</span></label>
                        <input type="text" class="form-control" id="slot" name="slot" value="{{ old('slot', $reservation->slot) }}" required pattern="\d{2}:\d{2}-\d{2}:\d{2}">
                        <span class="ws-hint">ÓÓ:PP-ÓÓ:PP, pl. 11:00-13:00.</span>
                    </div>
                </div>
                <span class="ws-hint d-block">A módosítás a rendelés adatlapján és a gyártási listán is megjelenik. A kapacitás túllépését jelezzük, de nem tiltjuk.</span>
            </div>

            <div class="admin-save-box">
                <div class="admin-save-btn-container mx-auto">
                    <button type="submit" class="btn btn-primary fs-18 fw-600"><i class="fa fa-save"></i> Mentés</button>
                </div>
            </div>
        </form>
    </div>
    <link rel="stylesheet" href="/packages/webshop/admin/css/webshop-admin.css">
@endsection
