@extends('tata-letak.aplikasi', ['title' => 'Presensi ' . ucfirst($jenis)])
@section('main')
    @can('settings.manage')
        <a href="/presensi/kegiatan" class="btn btn-outline-primary mb-3">
            Pengaturan kegiatan dan riwayat hari</a>
    @endcan
    <form class="row g-2 mb-3">
        <div class="col-md-2"><label class="form-label">Dari tanggal</label><input type="date" class="form-control"
                name="tanggal" value="{{ $mulai }}" required></div>
        <div class="col-md-2"><label class="form-label">Sampai tanggal</label><input type="date" class="form-control"
                name="tanggal_selesai" value="{{ $selesai }}" required></div>
        @if ($jenis === 'siswa')
            <div class="col-md-3"><label class="form-label">Kelas</label><select name="id_kelas" class="form-select">
                    <option value="">Semua kelas</option>
                    @foreach ($kelas as $k)
                        <option value="{{ $k->id_kelas }}" @selected(request('id_kelas') == $k->id_kelas)>{{ $k->tingkat }} /
                            {{ $k->index_kelas }} (ID {{ $k->id_kelas }})</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="col-md-3"><label class="form-label">Kegiatan</label><select name="id_kegiatan" class="form-select">
                <option value="">Semua kegiatan</option>
                @foreach ($kegiatan as $k)
                    <option value="{{ $k->id }}" @selected(request('id_kegiatan') == $k->id)>{{ $k->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 align-self-end"><button class="btn btn-primary">Tampilkan</button></div>
        <div class="col-12"><small class="text-muted">Maksimal 31 hari. Jadwal mengikuti riwayat yang berlaku pada
                masing-masing tanggal.</small></div>
    </form>
    @foreach ($jadwal as $tanggal => $daftar)
        <div class="card mb-3">
            <div class="card-header"><strong>{{ $tanggal }}</strong></div>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            @foreach ($daftar as $k)
                                <th class="text-nowrap">{{ $k->nama }}<small
                                        class="d-block text-muted">{{ $k->terjadwal ? 'Terjadwal' : 'Tidak dijadwalkan / libur' }}</small>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orang as $p)
                            <tr>
                                <td>{{ $p->{'nama_' . $jenis} }}</td>
                                @foreach ($daftar as $k)
                                    @php
                                        $a = $catatan->get($tanggal . ':' . $p->{'id_' . $jenis} . ':' . $k->id);
                                        $lewat =
                                            $tanggal < today()->toDateString() ||
                                            ($tanggal === today()->toDateString() &&
                                                $k->jadwal &&
                                                now()->format('H:i:s') >= $k->jadwal->jam_selesai);
                                    @endphp
                                    <td class="text-nowrap">
                                        <div class="d-flex align-items-start" style="gap: 1rem">
                                            <div>
                                                @if ($a)
                                                    <span
                                                        class="{{ [
                                                            1 => 'badge text-bg-success',
                                                            2 => 'badge text-bg-warning',
                                                            3 => 'badge text-bg-info',
                                                            4 => 'badge text-bg-danger',
                                                        ][(int) $a->id_kehadiran] ?? 'badge text-bg-secondary' }}">
                                                        {{ [
                                                            1 => 'Hadir',
                                                            2 => 'Sakit',
                                                            3 => 'Izin',
                                                            4 => 'Tanpa keterangan',
                                                        ][(int) $a->id_kehadiran] ?? '—' }}
                                                    </span>
                                                    <div>{{ $a->jam ? substr($a->jam, 0, 5) : '—' }}</div>
                                                    <small>{{ $a->keterangan }}</small>
                                                    @if ($k->kode_lama === 'masuk')
                                                        <small class="d-block">Terlambat:
                                                            {{ $a->menit_keterlambatan ?? 0 }}
                                                            menit</small>
                                                    @endif
                                                    @if (!$k->terjadwal)
                                                        <small class="d-block text-muted">Catatan tersimpan di luar
                                                            jadwal</small>
                                                    @endif
                                                @elseif(!$k->terjadwal)
                                                    <span class="text-muted">Tidak dijadwalkan</span>
                                                @else<span class="text-muted fst-italic">{{ 'Belum tercatat' }}</span>
                                                @endif
                                            </div>
                                            @if (
                                                $k->terjadwal &&
                                                    $tanggal <= today()->toDateString() &&
                                                    \App\Services\AksesService::boleh(auth()->user(), 'attendance.edit') &&
                                                    ($jenis === 'siswa' || \App\Services\AksesService::adminSekolah(auth()->user())))
                                                <button type="button" class="btn btn-sm btn-outline-warning ml-1"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalPresensi{{ $p->{'id_' . $jenis} }}_{{ $k->id }}">
                                                    <i class="bi bi-pencil-square"></i> Edit
                                                </button>

                                                <div class="modal fade"
                                                    id="modalPresensi{{ $p->{'id_' . $jenis} }}_{{ $k->id }}"
                                                    tabindex="-1" aria-hidden="true">

                                                    <div class="modal-dialog modal-dialog-centered">
                                                        <div class="modal-content">

                                                            <div class="modal-header">
                                                                <h5 class="modal-title">
                                                                    <i class="bi bi-pencil-square text-warning"></i>
                                                                    Edit Presensi - {{ $k->nama }}
                                                                </h5>
                                                                <button type="button" class="btn-close"
                                                                    data-bs-dismiss="modal" aria-label="Close"></button>
                                                            </div>

                                                            <form method="post"
                                                                action="/presensi/{{ $jenis }}/{{ $p->{'id_' . $jenis} }}/kegiatan">
                                                                @csrf

                                                                <div class="modal-body">
                                                                    <input type="hidden" name="tanggal"
                                                                        value="{{ $tanggal }}">
                                                                    <input type="hidden" name="id_kegiatan"
                                                                        value="{{ $k->id }}">

                                                                    <div class="form-group mb-3">
                                                                        <label>Status</label>
                                                                        <select class="form-select" name="id_kehadiran">
                                                                            @foreach ([1 => 'Hadir', 2 => 'Sakit', 3 => 'Izin', 4 => 'Tanpa keterangan'] as $nilai => $label)
                                                                                <option value="{{ $nilai }}"
                                                                                    @selected(($a->id_kehadiran ?? 4) == $nilai)>
                                                                                    {{ $label }}
                                                                                </option>
                                                                            @endforeach
                                                                        </select>
                                                                    </div>

                                                                    <div class="form-group mb-3">
                                                                        <label>Jam</label>
                                                                        <input type="time" name="jam"
                                                                            class="form-control"
                                                                            value="{{ substr($a->jam ?? '', 0, 5) }}">
                                                                    </div>

                                                                    <div class="form-group">
                                                                        <label>Keterangan</label>
                                                                        <input class="form-control" name="keterangan"
                                                                            value="{{ $a->keterangan ?? '' }}"
                                                                            maxlength="255">
                                                                    </div>
                                                                </div>

                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary"
                                                                        data-bs-dismiss="modal">
                                                                        Batal
                                                                    </button>

                                                                    <button type="submit" class="btn btn-primary">
                                                                        <i class="bi bi-save"></i> Simpan Perubahan
                                                                    </button>
                                                                </div>
                                                            </form>

                                                        </div>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    </td>
                                @endforeach
                        </tr>@empty<tr>
                                <td colspan="{{ $daftar->count() + 1 }}">Belum ada data pada cakupan Anda.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach
    {{ $orang->links() }}
@stop

@push('scripts')
    <script>
        // Simpan posisi scroll sebelum form disubmit
        document.querySelectorAll('form[action*="/presensi/"]').forEach(form => {
            form.addEventListener('submit', function() {
                sessionStorage.setItem('presensi_scroll', window.scrollY);
            });
        });

        // Kembalikan posisi scroll setelah halaman dimuat
        document.addEventListener('DOMContentLoaded', function() {
            const posisi = sessionStorage.getItem('presensi_scroll');

            if (posisi !== null) {
                window.scrollTo(0, parseInt(posisi));
                sessionStorage.removeItem('presensi_scroll');
            }
        });
    </script>
@endpush
