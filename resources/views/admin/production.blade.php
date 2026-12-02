@extends('admin.layouts.layout')
@section('title', 'Gyártási lista')

@section('content')
    <div class="container mt-lg-4 mt-3 mb-150 ws-pickup-production">
        @include('admin.webshop.partials.alerts')

        <div class="row"><div class="col-lg-12"><h2 class="header-box my-2"><i class="fa-solid fa-list-check"></i> Gyártási lista</h2></div></div>

        <div class="content-box bordered mb-3 ws-no-print">
            <form method="GET" class="d-flex flex-wrap align-items-end mb-0" style="gap: 12px">
                <div>
                    <label for="prod_date" class="d-block font-weight-bold">Átvétel napja</label>
                    <input type="date" class="form-control" id="prod_date" name="date" value="{{ $date->format('Y-m-d') }}">
                </div>
                <div>
                    <label for="prod_location" class="d-block font-weight-bold">Átvételi hely</label>
                    <select class="form-control" id="prod_location" name="location">
                        <option value="">Minden hely</option>
                        @foreach($locations as $wsLocation)
                            <option value="{{ $wsLocation->id }}" @if($locationId === $wsLocation->id) selected @endif>{{ $wsLocation->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-dark"><i class="fa fa-search"></i> Mutasd</button>
                <a class="btn btn-outline-secondary" href="?{{ http_build_query(['date' => $date->copy()->subDay()->format('Y-m-d'), 'location' => $locationId ?: null]) }}">Előző nap</a>
                <a class="btn btn-outline-secondary" href="?{{ http_build_query(['date' => $date->copy()->addDay()->format('Y-m-d'), 'location' => $locationId ?: null]) }}">Következő nap</a>
                <button type="button" class="btn btn-outline-primary ml-auto" onclick="window.print()"><i class="fa-solid fa-print"></i> Nyomtatás</button>
            </form>
        </div>

        <h3 class="fs-22 font-weight-bold mb-3">{{ $dateLabel }}</h3>

        @if($groups->isEmpty())
            <div class="kpi-empty-note mb-3">Erre a napra nincs átvétel.</div>
        @else
            <div class="content-box bordered mb-3">
                <h4 class="fs-18 font-weight-bold">Összesítő termékenként</h4>
                <table class="table table-sm mb-0">
                    <thead><tr><th class="text-left">Termék</th><th class="text-left">Termékmezők</th><th class="text-right">Darab</th></tr></thead>
                    <tbody>
                    @foreach($totals as $wsTotal)
                        <tr>
                            <td class="text-left font-weight-bold">{{ $wsTotal['name'] }}</td>
                            <td class="text-left">{{ $wsTotal['options'] ?: '—' }}</td>
                            <td class="text-right">{{ $wsTotal['quantity'] }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            @foreach($groups as $wsLocationName => $wsReservations)
                <div class="content-box bordered mb-3">
                    <h4 class="fs-18 font-weight-bold">{{ $wsLocationName }} <span class="text-muted font-weight-normal">· {{ $wsReservations->count() }} rendelés</span></h4>
                    <table class="table table-sm mb-0">
                        <thead>
                        <tr>
                            <th class="text-left">Idősáv</th>
                            <th class="text-left">Rendelés</th>
                            <th class="text-left">Vevő</th>
                            <th class="text-left">Tételek</th>
                            <th class="ws-no-print"></th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($wsReservations as $wsReservation)
                            @php($wsOrder = $wsReservation->order)
                            <tr>
                                <td class="text-left text-nowrap font-weight-bold">{{ \Weboldalnet\WebshopPickup\Models\PickupLocation::slotLabel($wsReservation->slot) }}</td>
                                <td class="text-left text-nowrap">
                                    <a href="{{ route('admin.webshop.orders.edit', $wsOrder) }}">{{ $wsOrder->order_number }}</a><br>
                                    <span class="text-muted fs-14">{{ $wsOrder->payment_status_label }}</span>
                                </td>
                                <td class="text-left">{{ $wsOrder->customer_name }}<br><span class="text-muted fs-14">{{ $wsOrder->customer_phone }}</span></td>
                                <td class="text-left">
                                    @foreach($wsOrder->items as $wsItem)
                                        <div>
                                            <strong>{{ $wsItem->quantity }} ×</strong> {{ $wsItem->product_name }}
                                            @if($wsItem->optionsDescription() !== '')
                                                <div class="text-muted fs-14">{{ $wsItem->optionsDescription() }}</div>
                                            @endif
                                        </div>
                                    @endforeach
                                    @if($wsOrder->note)
                                        <div class="fs-14 mt-1"><i class="fa-solid fa-comment"></i> {{ $wsOrder->note }}</div>
                                    @endif
                                </td>
                                <td class="ws-no-print text-right">
                                    <a href="{{ route('admin.webshop.pickup.reservations.edit', $wsReservation) }}" class="btn btn-sm btn-outline-primary">Átvétel módosítása</a>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endforeach
        @endif
    </div>

    <style>
        @media print {
            .ws-no-print, .admin-sidebar, header, nav, .navbar { display: none !important; }
            .ws-pickup-production { max-width: none; margin: 0; }
            .ws-pickup-production .content-box { box-shadow: none; border: 1px solid #999; break-inside: avoid; }
        }
    </style>
@endsection
