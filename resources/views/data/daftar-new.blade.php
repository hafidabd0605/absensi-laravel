@extends('tata-letak.aplikasi', ['title' => $table->title])
@section('main')
    {{-- Toolbar + search --}}
    <div class="d-flex flex-wrap gap-2 mb-3">
        @foreach ($table->toolbar as $btn)
            <a class="btn {{ $btn['class'] }}" href="{{ $btn['url'] }}">{{ $btn['label'] }}</a>
        @endforeach

        @if ($table->search)
            <form class="d-flex gap-2 ms-auto" method="get">
                {{-- pertahankan filter & urutan saat mencari --}}
                @foreach ($table->filters as $f)
                    @if (filled(request($f['name'])))
                        <input type="hidden" name="{{ $f['name'] }}" value="{{ request($f['name']) }}">
                    @endif
                @endforeach
                @foreach (['sort', 'dir'] as $keep)
                    @if (filled(request($keep)))
                        <input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">
                    @endif
                @endforeach
                <input aria-label="Cari data" name="{{ $table->search['name'] }}"
                    value="{{ request($table->search['name']) }}" class="form-control"
                    placeholder="{{ $table->search['placeholder'] }}">
                <button class="btn btn-outline-primary">Cari</button>
            </form>
        @endif
    </div>

    {{-- Filter --}}
    @if ($table->filters)
        <form method="get" class="card card-body mb-3">
            {{-- pertahankan search & urutan saat memfilter --}}
            @if ($table->search && filled(request($table->search['name'])))
                <input type="hidden" name="{{ $table->search['name'] }}" value="{{ request($table->search['name']) }}">
            @endif
            @foreach (['sort', 'dir'] as $keep)
                @if (filled(request($keep)))
                    <input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">
                @endif
            @endforeach

            <div class="row g-2 align-items-end">
                @foreach ($table->filters as $f)
                    <div class="col-12 col-md-3">
                        <label class="form-label small mb-1" for="f-{{ $f['name'] }}">{{ $f['label'] }}</label>
                        @if ($f['type'] === 'select')
                            <select id="f-{{ $f['name'] }}" name="{{ $f['name'] }}" class="form-select">
                                <option value="">{{ $f['placeholder'] ?? 'Semua' }}</option>
                                @foreach ($f['options'] ?? [] as $val => $text)
                                    <option value="{{ $val }}" @selected((string) request($f['name']) === (string) $val)>
                                        {{ $text }}</option>
                                @endforeach
                            </select>
                        @else
                            <input id="f-{{ $f['name'] }}" name="{{ $f['name'] }}"
                                type="{{ $f['type'] === 'date' ? 'date' : 'text' }}" class="form-control"
                                value="{{ request($f['name']) }}" placeholder="{{ $f['placeholder'] ?? '' }}">
                        @endif
                    </div>
                @endforeach
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button class="btn btn-primary">Terapkan</button>
                    <a href="{{ url()->current() }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </div>
        </form>
    @endif

    {{-- Tabel --}}
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        @if ($table->bulk)
                            <th style="width:1%">Pilih</th>
                        @endif
                        @foreach ($table->columns as $col)
                            <th>
                                @if ($col['sortable'])
                                    <a href="{{ $table->sortUrl($col['field']) }}" class="text-decoration-none text-reset">
                                        {{ $col['label'] }}
                                        <small class="text-secondary">{{ $table->sortIcon($col['field']) }}</small>
                                    </a>
                                @else
                                    {{ $col['label'] }}
                                @endif
                            </th>
                        @endforeach
                        @if ($table->rowActions)
                            <th>Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            @if ($table->bulk)
                                <td>
                                    <input form="bulk-form" type="checkbox" name="{{ $table->bulk['name'] }}[]"
                                        value="{{ $table->rowKey($row) }}"
                                        aria-label="Pilih {{ $table->bulk['labelField'] ? data_get($row, $table->bulk['labelField']) : $table->rowKey($row) }}">
                                </td>
                            @endif

                            @foreach ($table->columns as $col)
                                <td class="{{ $col['class'] ?? '' }}">{{ $table->cell($row, $col) }}</td>
                            @endforeach

                            @if ($table->rowActions)
                                <td class="text-nowrap">
                                    @foreach ($table->rowActions as $act)
                                        @continue($act['when'] && !$act['when']($row))
                                        @if ($act['method'] === 'get')
                                            <a class="btn btn-sm {{ $act['class'] }}"
                                                href="{{ $act['url']($row) }}">{{ $act['label'] }}</a>
                                        @else
                                            <form class="d-inline" method="post" action="{{ $act['url']($row) }}"
                                                @if ($act['confirm']) onsubmit="return confirm(@js($act['confirm']))" @endif>
                                                @csrf
                                                @method(strtoupper($act['method']))
                                                <button
                                                    class="btn btn-sm {{ $act['class'] }}">{{ $act['label'] }}</button>
                                            </form>
                                        @endif
                                    @endforeach
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($table->columns) + ($table->bulk ? 1 : 0) + ($table->rowActions ? 1 : 0) }}"
                                class="text-center py-4 text-secondary">{{ $table->emptyText }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- withQueryString() sudah dipanggil di service --}}
    <div class="mt-3">{{ $rows->links() }}</div>

    {{-- Bulk action --}}
    @if ($table->bulk)
        <form id="bulk-form" method="post" action="{{ $table->bulk['url'] }}" class="my-3"
            @if ($table->bulk['confirm']) onsubmit="return confirm(@js($table->bulk['confirm']))" @endif>
            @csrf
            <button class="btn {{ $table->bulk['class'] }}">{{ $table->bulk['label'] }}</button>
        </form>
    @endif

    {{-- Impor CSV --}}
    @if ($table->import)
        <details class="card mt-3">
            <summary class="card-header">Impor CSV</summary>
            <div class="card-body">
                @if ($table->import['help'])
                    <p>{{ $table->import['help'] }}</p>
                @endif
                <a href="{{ $table->import['template'] }}">Unduh template CSV</a>
                <form class="d-flex gap-2 mt-3" method="post" enctype="multipart/form-data"
                    action="{{ $table->import['action'] }}">
                    @csrf
                    <input aria-label="File CSV" type="file" name="file" accept=".csv" required class="form-control">
                    <button class="btn btn-primary">Impor</button>
                </form>
            </div>
        </details>
    @endif

    {{-- Partial tambahan --}}
    @foreach ($table->extras as $extra)
        @include($extra['view'], $extra['data'])
    @endforeach
@stop
