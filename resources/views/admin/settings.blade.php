@extends('admin.layouts.layout')
@section('title', 'Átvétel beállításai')

@section('content')
    <div class="container-fluid ws-editor mt-3 mb-150" style="max-width: 900px">
        @include('admin.webshop.partials.alerts')
        @include('admin.webshop.partials.form-errors')

        <div class="ws-editor-head">
            <div>
                <span class="ws-editor-kicker">Webshop</span>
                <h2 class="ws-editor-title mb-0">Átvétel beállításai</h2>
            </div>
            <div class="ws-editor-head-actions">
                <a href="{{ route('admin.webshop.pickup.locations.index') }}" class="btn btn-outline-secondary"><i class="fa-solid fa-store"></i> Átvételi helyek</a>
                <a href="{{ route('admin.webshop.pickup.items.index') }}" class="btn btn-outline-secondary"><i class="fa-solid fa-hourglass-half"></i> Előrendelési idők</a>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.webshop.pickup.settings.store') }}">
            @csrf

            <div class="ws-card">
                <header class="ws-card-head">
                    <span class="ws-card-icon"><i class="fa-solid fa-calendar-check"></i></span>
                    <div class="ws-card-heading">
                        <h3 class="ws-card-title">Átvételi időpontos rendelés</h3>
                        <span class="ws-card-lead">A pénztárban a szállítás helyett átvételi hely, nap és idősáv.</span>
                    </div>
                </header>

                <div class="custom-control custom-switch mb-1">
                    <input type="checkbox" class="custom-control-input" id="enabled" name="enabled" value="1" @if(old('enabled', $settings['enabled'])) checked @endif>
                    <label class="custom-control-label font-weight-bold" for="enabled">Bekapcsolva</label>
                </div>
                <span class="ws-hint d-block mb-2">Bekapcsolva a pénztár lépései: hol veszed át, melyik napon, melyik idősávban, adataid, fizetés. Aktív átvételi helyek: {{ $locationCount }}.</span>
                @unless($onSiteReady)
                    <div class="alert alert-warning fs-14 mb-0">
                        A „Fizetés átvételkor” lehetőséghez a Beállítások › Pénztár alatt a személyes átvételt és a helyszíni fizetést is kapcsold be.
                    </div>
                @endunless
            </div>

            <div class="ws-card">
                <header class="ws-card-head">
                    <span class="ws-card-icon"><i class="fa-solid fa-sliders"></i></span>
                    <div class="ws-card-heading"><h3 class="ws-card-title">Alapértékek</h3></div>
                </header>

                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label for="lead_days">Előrendelési idő <span class="ws-req">*</span></label>
                        <div class="input-group">
                            <input type="number" min="0" max="60" class="form-control" id="lead_days" name="lead_days" value="{{ old('lead_days', $settings['lead_days']) }}" required>
                            <div class="input-group-append"><span class="input-group-text">munkanap</span></div>
                        </div>
                        <span class="ws-hint">Ennyi munkanappal előre rendelhető minden termék; egyben a minimum.</span>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="capacity">Napi kapacitás <span class="ws-req">*</span></label>
                        <div class="input-group">
                            <input type="number" min="0" class="form-control" id="capacity" name="capacity" value="{{ old('capacity', $settings['capacity']) }}" required>
                            <div class="input-group-append"><span class="input-group-text">egység</span></div>
                        </div>
                        <span class="ws-hint">Egy helyen egy napra; a hely és a naptár felülírhatja.</span>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="units">Egység darabonként <span class="ws-req">*</span></label>
                        <input type="number" min="0" step="0.5" class="form-control" id="units" name="units" value="{{ old('units', $settings['units']) }}" required>
                        <span class="ws-hint">Ennyit foglal egy darab, ha a termék vagy a kategória nem ad meg mást (torta 1, pogácsa 0).</span>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label for="cutoff">Napi határidő</label>
                        <input type="time" class="form-control" id="cutoff" name="cutoff" value="{{ old('cutoff', $settings['cutoff']) }}">
                        <span class="ws-hint">Ezután leadott rendelésnél a következő naptól számol. Üresen nincs határidő.</span>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="horizon">Előre választható <span class="ws-req">*</span></label>
                        <div class="input-group">
                            <input type="number" min="7" max="365" class="form-control" id="horizon" name="horizon" value="{{ old('horizon', $settings['horizon']) }}" required>
                            <div class="input-group-append"><span class="input-group-text">nap</span></div>
                        </div>
                        <span class="ws-hint">Legfeljebb ennyi nappal előre választható átvételi nap.</span>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="change_deadline">Módosítási határidő <span class="ws-req">*</span></label>
                        <div class="input-group">
                            <input type="number" min="0" max="30" class="form-control" id="change_deadline" name="change_deadline" value="{{ old('change_deadline', $settings['change_deadline']) }}" required>
                            <div class="input-group-append"><span class="input-group-text">munkanap</span></div>
                        </div>
                        <span class="ws-hint">Az átvétel napja eddig módosítható telefonon (a vásárlónak kiírt szöveg).</span>
                    </div>
                </div>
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
