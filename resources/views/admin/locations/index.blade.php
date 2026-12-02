@extends('admin.layouts.layout')
@section('title', 'Átvételi helyek')

@section('content')
    <div class="container mt-lg-4 mt-3 mb-150">
        @include('admin.webshop.partials.alerts')

        <div class="row"><div class="col-lg-12"><h2 class="header-box my-2"><i class="fa-solid fa-store"></i> Átvételi helyek</h2></div></div>

        <div class="row mt-2 mb-2">
            <div class="col-lg-12 text-center">
                <a href="{{ route('admin.webshop.pickup.settings.index') }}" class="btn btn-outline-secondary fs-18 font-weight-bold mr-2"><i class="fa-solid fa-arrow-left"></i> Beállítások</a>
                <a href="{{ route('admin.webshop.pickup.locations.create') }}" class="btn btn-primary fs-18 font-weight-bold"><i class="fa fa-plus"></i> Új átvételi hely</a>
            </div>
        </div>

        <div class="content-box table-responsive mb-3">
            <table class="table table-hover">
                <thead class="thead-dark">
                <tr>
                    <th class="text-left">Név</th>
                    <th>Cím</th>
                    <th>Idősávok</th>
                    <th>Napi kapacitás</th>
                    <th>Aktív</th>
                    <th><i class="fa fa-pen"></i></th>
                </tr>
                </thead>
                <tbody>
                @forelse($locations as $location)
                    <tr>
                        <td class="text-left font-weight-bold">{{ $location->name }}<br><span class="text-muted fs-14">?atvetel={{ $location->slug }}</span></td>
                        <td>{{ $location->address }}</td>
                        <td>{{ collect($location->slots ?? [])->map(fn ($s) => \Weboldalnet\WebshopPickup\Models\PickupLocation::slotLabel($s['from'] . '-' . $s['to']))->implode(', ') ?: '—' }}</td>
                        <td>{{ $location->daily_capacity ?? 'alapérték' }}</td>
                        <td>{!! $location->is_active ? '<span class="badge badge-success">Igen</span>' : '<span class="badge badge-secondary">Nem</span>' !!}</td>
                        <td class="text-nowrap">
                            <a href="{{ route('admin.webshop.pickup.locations.edit', $location) }}" class="btn btn-sm btn-primary"><i class="fa fa-pen"></i></a>
                            <form method="POST" action="{{ route('admin.webshop.pickup.locations.destroy', $location) }}" class="d-inline"
                                  onsubmit="return confirm('Biztosan törlöd ezt az átvételi helyet?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger"><i class="fa fa-trash-alt"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-muted py-4">Még nincs átvételi hely.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
