@extends('admin.layouts.layout')
@section('title', 'Átvételi naptár')

@section('content')
    @php
        $wsMonthLabel = $month->copy()->locale('hu')->translatedFormat('Y. F');
        $wsQuery = fn (array $extra) => http_build_query(array_merge(['location' => $location->id ?? null, 'month' => $month->format('Y-m')], $extra));
        $wsWeekdays = ['H', 'K', 'Sze', 'Cs', 'P', 'Szo', 'V'];
    @endphp

    <div class="container mt-lg-4 mt-3 mb-150 ws-pickup-admin">
        @include('admin.webshop.partials.alerts')
        @include('admin.webshop.partials.form-errors')

        <div class="row"><div class="col-lg-12"><h2 class="header-box my-2"><i class="fa-regular fa-calendar"></i> Átvételi naptár</h2></div></div>

        @if(!$location)
            <div class="kpi-empty-note">Még nincs átvételi hely. <a href="{{ route('admin.webshop.pickup.locations.create') }}">Vegyél fel egyet.</a></div>
        @else
            <div class="content-box bordered mb-3 d-flex flex-wrap align-items-center" style="gap: 12px">
                <form method="GET" class="d-flex flex-wrap align-items-center mb-0" style="gap: 8px">
                    <select name="location" class="form-control w-auto" onchange="this.form.submit()" aria-label="Átvételi hely">
                        @foreach($locations as $wsLocation)
                            <option value="{{ $wsLocation->id }}" @if($wsLocation->id === $location->id) selected @endif>{{ $wsLocation->name }}</option>
                        @endforeach
                    </select>
                    <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
                </form>
                <a class="btn btn-outline-secondary" href="?{{ $wsQuery(['month' => $month->copy()->subMonth()->format('Y-m')]) }}" aria-label="Előző hónap"><i class="fa-solid fa-chevron-left"></i></a>
                <strong class="fs-18">{{ $wsMonthLabel }}</strong>
                <a class="btn btn-outline-secondary" href="?{{ $wsQuery(['month' => $month->copy()->addMonth()->format('Y-m')]) }}" aria-label="Következő hónap"><i class="fa-solid fa-chevron-right"></i></a>
                <a class="btn btn-outline-primary ml-auto" href="{{ route('admin.webshop.pickup.production.index', ['date' => now()->format('Y-m-d'), 'location' => $location->id]) }}"><i class="fa-solid fa-list-check"></i> Mai gyártási lista</a>
            </div>

            <div class="content-box bordered mb-3">
                <div class="ws-pickup-admin-grid">
                    @foreach($wsWeekdays as $wsWd)
                        <div class="ws-pickup-admin-wd">{{ $wsWd }}</div>
                    @endforeach
                    @for($i = 1; $i < $month->dayOfWeekIso; $i++)
                        <div></div>
                    @endfor
                    @foreach($days as $wsDay)
                        @php
                            $wsRatio = $wsDay['capacity'] > 0 ? $wsDay['used'] / $wsDay['capacity'] : 0;
                            $wsClass = !$wsDay['open'] || $wsDay['closed'] ? 'is-closed' : ($wsRatio >= 1 ? 'is-full' : ($wsRatio >= 0.8 ? 'is-busy' : ''));
                        @endphp
                        <a class="ws-pickup-admin-day {{ $wsClass }}" href="{{ route('admin.webshop.pickup.production.index', ['date' => $wsDay['date']->format('Y-m-d'), 'location' => $location->id]) }}">
                            <span class="ws-pickup-admin-num">{{ $wsDay['date']->day }}</span>
                            @if(!$wsDay['open'] || $wsDay['closed'])
                                <span class="ws-pickup-admin-meta">zárva</span>
                            @else
                                <span class="ws-pickup-admin-meta">{{ rtrim(rtrim(number_format($wsDay['used'], 1, ',', ''), '0'), ',') }} / {{ $wsDay['capacity'] }}</span>
                            @endif
                            @unless($wsDay['working'])
                                <span class="ws-pickup-admin-tag" title="Nem munkanap: az elkészítési idő számításában kimarad">szünnap</span>
                            @endunless
                            @if($wsDay['notes'])
                                <span class="ws-pickup-admin-tag" title="{{ $wsDay['notes'] }}"><i class="fa-solid fa-note-sticky"></i></span>
                            @endif
                        </a>
                    @endforeach
                </div>
                <span class="text-muted fs-14 d-block mt-2">Foglalt / napi kapacitás egységben. Sárga: legalább 80%, piros: betelt. A napra kattintva a gyártási lista nyílik.</span>
            </div>
        @endif

        <div class="row">
            <div class="col-lg-5 mb-3">
                <div class="content-box bordered h-100">
                    <h3 class="fs-18 font-weight-bold mb-3">Nap beállítása</h3>
                    <form method="POST" action="{{ route('admin.webshop.pickup.calendar.days.store') }}">
                        @csrf
                        <div class="form-group">
                            <label for="day_date">Dátum <span class="ws-req">*</span></label>
                            <input type="date" class="form-control" id="day_date" name="date" value="{{ old('date') }}" required>
                        </div>
                        <div class="form-group">
                            <label for="day_location">Átvételi hely</label>
                            <select class="form-control" id="day_location" name="location_id">
                                <option value="">Minden hely</option>
                                @foreach($locations as $wsLocation)
                                    <option value="{{ $wsLocation->id }}" @if((int) old('location_id') === $wsLocation->id) selected @endif>{{ $wsLocation->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="custom-control custom-checkbox mb-1">
                            <input type="checkbox" class="custom-control-input" id="day_closed" name="is_closed" value="1" @if(old('is_closed')) checked @endif>
                            <label class="custom-control-label" for="day_closed">Zárva</label>
                        </div>
                        <span class="text-muted fs-14 d-block mb-3">Aznap nincs átvétel.</span>
                        <div class="form-group">
                            <label for="day_working">Munkanap</label>
                            <select class="form-control" id="day_working" name="is_working_day">
                                <option value="">A naptár szerint</option>
                                <option value="1" @if(old('is_working_day') === '1') selected @endif>Munkanap (áthelyezett)</option>
                                <option value="0" @if(old('is_working_day') === '0') selected @endif>Szünnap</option>
                            </select>
                            <span class="text-muted fs-14">Az elkészítési idő számításához; a hétvégék és a munkaszüneti napok alapból nem munkanapok.</span>
                        </div>
                        <div class="form-group">
                            <label for="day_capacity">Napi kapacitás</label>
                            <input type="number" min="0" class="form-control" id="day_capacity" name="capacity" value="{{ old('capacity') }}">
                            <span class="text-muted fs-14">Csak erre a napra; üresen a hely kapacitása.</span>
                        </div>
                        <div class="form-group">
                            <label for="day_note">Megjegyzés</label>
                            <input type="text" class="form-control" id="day_note" name="note" value="{{ old('note') }}">
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Mentés</button>
                    </form>
                </div>
            </div>
            <div class="col-lg-7 mb-3">
                <div class="content-box bordered h-100 table-responsive">
                    <h3 class="fs-18 font-weight-bold mb-3">Beállított napok</h3>
                    <table class="table table-sm">
                        <thead><tr><th>Dátum</th><th>Hely</th><th>Beállítás</th><th></th></tr></thead>
                        <tbody>
                        @forelse($overrides as $wsOverride)
                            <tr>
                                <td class="text-nowrap">{{ $wsOverride->date->format('Y.m.d.') }}</td>
                                <td>{{ $wsOverride->location->name ?? 'Minden hely' }}</td>
                                <td>
                                    {{ collect([
                                        $wsOverride->is_closed ? 'zárva' : null,
                                        $wsOverride->is_working_day === true ? 'munkanap' : ($wsOverride->is_working_day === false ? 'szünnap' : null),
                                        $wsOverride->capacity !== null ? 'kapacitás: ' . $wsOverride->capacity : null,
                                        $wsOverride->note,
                                    ])->filter()->implode(' · ') }}
                                </td>
                                <td class="text-right">
                                    <form method="POST" action="{{ route('admin.webshop.pickup.calendar.days.destroy', $wsOverride) }}" onsubmit="return confirm('Törlöd ezt a beállítást?');" class="mb-0">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" aria-label="Törlés"><i class="fa fa-trash-alt"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">Nincs beállított nap.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <style>
        .ws-pickup-admin-grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 6px; }
        .ws-pickup-admin-wd { text-align: center; font-weight: 700; color: #64748b; font-size: 13px; }
        .ws-pickup-admin-day { display: flex; flex-direction: column; gap: 2px; min-height: 74px; padding: 6px 8px; border: 1px solid #e2e8f0; border-radius: 8px; color: inherit; text-decoration: none; background: #fff; }
        .ws-pickup-admin-day:hover { border-color: #94a3b8; text-decoration: none; color: inherit; }
        .ws-pickup-admin-day.is-closed { background: #f1f5f9; color: #94a3b8; }
        .ws-pickup-admin-day.is-busy { background: #fef3c7; }
        .ws-pickup-admin-day.is-full { background: #fee2e2; }
        .ws-pickup-admin-num { font-weight: 700; }
        .ws-pickup-admin-meta { font-size: 13px; }
        .ws-pickup-admin-tag { font-size: 11px; color: #64748b; }
        @media (max-width: 575.98px) { .ws-pickup-admin-day { min-height: 56px; padding: 4px; } .ws-pickup-admin-meta { font-size: 11px; } }
    </style>
@endsection
