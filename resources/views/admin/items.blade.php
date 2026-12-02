@extends('admin.layouts.layout')
@section('title', 'Előrendelési idők')

@section('content')
    @php
        // a kategóriák fába rendezve, behúzással
        $wsTree = [];
        $wsChildren = $categories->groupBy(fn ($category) => (int) $category->parent_id);
        $wsWalk = function (int $parentId, int $depth) use (&$wsWalk, &$wsTree, $wsChildren) {
            foreach ($wsChildren->get($parentId, collect()) as $category) {
                $wsTree[] = ['category' => $category, 'depth' => $depth];
                $wsWalk((int) $category->id, $depth + 1);
            }
        };
        $wsWalk(0, 0);
        $wsCategoryNames = $categories->pluck('name_singular', 'id');
    @endphp

    <div class="container mt-lg-4 mt-3 mb-150">
        @include('admin.webshop.partials.alerts')
        @include('admin.webshop.partials.form-errors')

        <div class="row"><div class="col-lg-12"><h2 class="header-box my-2"><i class="fa-solid fa-hourglass-half"></i> Előrendelési idők</h2></div></div>
        <p class="text-muted fs-14">
            Hány munkanappal előre rendelhető, és mennyit foglal a napi kapacitásból egy darab. Üres mező: örökli a kategóriától,
            végül az alapértéktől ({{ $defaultLeadDays }} munkanap, {{ rtrim(rtrim(number_format($defaultUnits, 2, ',', ''), '0'), ',') }} egység).
            Az előrendelési idő nem lehet kevesebb az alapértéknél.
        </p>

        <form method="POST" action="{{ route('admin.webshop.pickup.items.store') }}">
            @csrf
            <div class="content-box bordered mb-3 table-responsive">
                <h3 class="fs-18 font-weight-bold">Kategóriák</h3>
                <table class="table table-sm mb-0">
                    <thead><tr><th class="text-left">Kategória</th><th style="width: 180px">Munkanap</th><th style="width: 180px">Egység / db</th></tr></thead>
                    <tbody>
                    @foreach($wsTree as $wsRow)
                        @php($wsSetting = $categorySettings->get($wsRow['category']->id))
                        <tr>
                            <td class="text-left" style="padding-left: {{ 8 + $wsRow['depth'] * 20 }}px">{{ $wsRow['category']->name_singular }}</td>
                            <td><input type="number" min="0" max="60" class="form-control form-control-sm" name="items[category][{{ $wsRow['category']->id }}][lead_days]" value="{{ $wsSetting->lead_days ?? '' }}" aria-label="{{ $wsRow['category']->name_singular }} munkanap"></td>
                            <td><input type="number" min="0" step="0.5" class="form-control form-control-sm" name="items[category][{{ $wsRow['category']->id }}][capacity_units]" value="{{ $wsSetting && $wsSetting->capacity_units !== null ? rtrim(rtrim(number_format($wsSetting->capacity_units, 2, '.', ''), '0'), '.') : '' }}" aria-label="{{ $wsRow['category']->name_singular }} egység"></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div class="content-box bordered mb-3 table-responsive">
                <div class="d-flex flex-wrap align-items-center mb-2" style="gap: 8px">
                    <h3 class="fs-18 font-weight-bold mb-0 mr-auto">Termékek</h3>
                    <a href="#" class="btn btn-sm btn-outline-secondary" onclick="document.getElementById('ws-item-search').classList.toggle('d-none'); return false;"><i class="fa fa-search"></i> Szűrés</a>
                </div>
                <table class="table table-sm mb-0">
                    <thead><tr><th class="text-left">Termék</th><th class="text-left">Kategória</th><th style="width: 180px">Munkanap</th><th style="width: 180px">Egység / db</th></tr></thead>
                    <tbody>
                    @foreach($products as $wsProduct)
                        @php($wsSetting = $productSettings->get($wsProduct->id))
                        <tr>
                            <td class="text-left">{{ $wsProduct->name }}</td>
                            <td class="text-left text-muted">{{ $wsCategoryNames[$wsProduct->category_id] ?? '—' }}</td>
                            <td><input type="number" min="0" max="60" class="form-control form-control-sm" name="items[product][{{ $wsProduct->id }}][lead_days]" value="{{ $wsSetting->lead_days ?? '' }}" aria-label="{{ $wsProduct->name }} munkanap"></td>
                            <td><input type="number" min="0" step="0.5" class="form-control form-control-sm" name="items[product][{{ $wsProduct->id }}][capacity_units]" value="{{ $wsSetting && $wsSetting->capacity_units !== null ? rtrim(rtrim(number_format($wsSetting->capacity_units, 2, '.', ''), '0'), '.') : '' }}" aria-label="{{ $wsProduct->name }} egység"></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                <div class="mt-2">{{ $products->links() }}</div>
            </div>

            <div class="admin-save-box">
                <div class="admin-save-btn-container mx-auto">
                    <button type="submit" class="btn btn-primary fs-18 fw-600"><i class="fa fa-save"></i> Mentés</button>
                    <a href="{{ route('admin.webshop.pickup.settings.index') }}" class="btn btn-secondary fs-18">Vissza</a>
                </div>
            </div>
        </form>

        <form method="GET" id="ws-item-search" class="content-box bordered mb-3 d-flex flex-wrap align-items-end @unless(request('search') || request('category_id')) d-none @endunless" style="gap: 8px">
            <div>
                <label for="item_search" class="d-block">Keresés</label>
                <input type="text" class="form-control" id="item_search" name="search" value="{{ request('search') }}" placeholder="Termék neve">
            </div>
            <div>
                <label for="item_category" class="d-block">Kategória</label>
                <select class="form-control" id="item_category" name="category_id">
                    <option value="">Mind</option>
                    @foreach($wsTree as $wsRow)
                        <option value="{{ $wsRow['category']->id }}" @if((int) request('category_id') === $wsRow['category']->id) selected @endif>{{ str_repeat('— ', $wsRow['depth']) }}{{ $wsRow['category']->name_singular }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-dark"><i class="fa fa-search"></i> Szűrés</button>
            <a href="{{ route('admin.webshop.pickup.items.index') }}" class="btn btn-outline-secondary">Törlés</a>
        </form>
    </div>
@endsection
