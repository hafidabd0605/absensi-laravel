@extends('tata-letak.aplikasi', ['title' => ($row ? 'Edit ' : 'Tambah ') . $konfigurasi['title']])
@section('main')
    <form class="card" method="post" action="/admin/{{ $jenisData }}{{ $row ? '/' . $row->{$konfigurasi['key']} : '' }}">
        @csrf @if ($row)
            @method('PUT')
        @endif
        <div class="card-body row">
            @foreach ($konfigurasi['fields'] as $field => $label)
                <div class="col-md-6 mb-3"><label for="{{ $field }}" class="form-label">{{ $label }}</label>
                    @if (isset($options[$field]))
                        <select id="{{ $field }}" name="{{ $field }}{{ $field === 'roles' ? '[]' : '' }}"
                            class="form-select" @if ($field === 'roles') multiple required @endif>
                            @if ($field !== 'roles')
                                <option value="">— Pilih —</option>
                            @endif
                            @foreach ($options[$field] as $value => $text)
                                <option value="{{ $value }}" @selected($field === 'roles' ? in_array($value, old($field, json_decode($row?->$field ?? '[]', true) ?? [])) : (string) old($field, $row?->$field ?? ($field === 'active' ? '1' : '')) === (string) $value)>{{ $text }}
                                </option>
                            @endforeach
                        </select>
                    @else<input id="{{ $field }}" name="{{ $field }}"
                            type="{{ $field === 'password' ? 'password' : ($field === 'tanggal' ? 'date' : ($field === 'email' ? 'email' : 'text')) }}"
                            value="{{ $field === 'password' ? '' : old($field, $row?->$field) }}" class="form-control"
                            @if ($field === 'password') minlength="12" autocomplete="new-password" @endif>
                    @endif
                    @if ($field === 'password')
                        <small class="text-secondary">Minimal 12 karakter. Saat edit, kosongkan untuk mempertahankan
                            password.</small>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="card-footer"><button class="btn btn-primary">Simpan</button> <a class="btn btn-outline-secondary"
                href="/admin/{{ $jenisData }}">Kembali</a></div>
    </form>
@stop
