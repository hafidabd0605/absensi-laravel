@extends('tata-letak.aplikasi', ['title' => 'Scan QR / RFID'])
@section('main')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <span>Jadwal tanggal <strong>{{ $tanggal }}</strong></span>
        <a href="/scan" class="btn btn-sm btn-outline-secondary">Muat ulang jadwal</a>
    </div>
    @if ($kegiatan->isEmpty())
        <div class="alert alert-info">Tidak ada kegiatan yang dijadwalkan hari ini atau hari ini merupakan hari libur. Scan
            tidak tersedia.</div>
    @endif
    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <video id="preview" class="w-100 rounded bg-dark" style="max-height:420px" muted playsinline></video>
                    <div class="d-flex gap-2 mt-3">
                        <button id="camera-start" type="button" class="btn btn-outline-primary" disabled>Aktifkan
                            kamera</button>
                        <button id="camera-stop" type="button" class="btn btn-outline-secondary">Matikan kamera</button>
                    </div>
                    <small class="text-secondary">Pilih kegiatan terlebih dahulu. Kamera memerlukan HTTPS atau localhost.
                        Scanner USB/RFID dapat digunakan pada kolom kode.</small>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <form id="scan-form" method="post" action="/scan/cek" class="card">
                <div class="card-body">
                    @csrf
                    <input type="hidden" name="tanggal_scan" value="{{ $tanggal }}">
                    <label class="form-label" for="kegiatan">Kegiatan hari ini</label>
                    <select id="kegiatan" name="id_kegiatan" class="form-select mb-3" required
                        @disabled($kegiatan->isEmpty())>
                        <option value="">Pilih kegiatan</option>
                        @foreach ($kegiatan as $item)
                            <option value="{{ $item->id }}">{{ $item->nama }}</option>
                        @endforeach
                    </select>
                    <label class="form-label" for="code">Kode QR / RFID</label>
                    <input id="code" name="unique_code" class="form-control mb-3" required autocomplete="off"
                        maxlength="100" disabled>
                    <button id="scan-submit" class="btn btn-primary w-100" disabled>Catat presensi</button>
                    <div id="result" role="status" aria-live="polite" class="mt-3">Pilih kegiatan sebelum memindai
                        kartu.</div>
                    <noscript>
                        <p class="text-danger mt-3">Aktifkan JavaScript untuk menggunakan pemindai.</p>
                    </noscript>
                </div>
            </form>
        </div>
    </div>
@stop
@push('scripts')
    <script src="{{ asset('assets/zxing.min.js') }}"></script>
    <script>
        const form = document.getElementById('scan-form');
        const pilihan = document.getElementById('kegiatan');
        const kode = document.getElementById('code');
        const hasil = document.getElementById('result');
        const tombolSimpan = document.getElementById('scan-submit');
        const tombolKamera = document.getElementById('camera-start');
        const adaJadwal = pilihan.options.length > 1;
        let sibuk = false,
            kedaluwarsa = false,
            terakhir = '',
            waktuTerakhir = 0,
            pembaca;

        // Suara TIT ketika presensi berhasil
        function bunyiBerhasil() {
            const audioContext = new(window.AudioContext || window.webkitAudioContext)();

            const oscillator = audioContext.createOscillator();
            const gain = audioContext.createGain();

            oscillator.connect(gain);
            gain.connect(audioContext.destination);

            oscillator.type = 'sine';
            oscillator.frequency.setValueAtTime(1500, audioContext.currentTime);

            gain.gain.setValueAtTime(0.5, audioContext.currentTime);
            gain.gain.exponentialRampToValueAtTime(
                0.001,
                audioContext.currentTime + 0.15
            );

            oscillator.start();
            oscillator.stop(audioContext.currentTime + 0.15);

            oscillator.onended = () => audioContext.close();
        }

        function aturTombol() {
            pilihan.disabled = sibuk || kedaluwarsa || !adaJadwal;
            kode.disabled = tombolSimpan.disabled = tombolKamera.disabled = sibuk || kedaluwarsa || !pilihan.value;
        }

        function tampilkan(pesan, berhasil = false) {
            hasil.className = 'mt-3 alert ' + (berhasil ? 'alert-success' : 'alert-danger');
            hasil.textContent = pesan;
        }

        async function scan(nilai) {
            nilai = nilai.trim();
            if (sibuk || kedaluwarsa || !pilihan.value || !nilai) return;
            const kunci = pilihan.value + ':' + nilai;
            if (terakhir === kunci && Date.now() - waktuTerakhir < 4000) return;
            const data = new FormData(form);
            data.set('unique_code', nilai);
            terakhir = kunci;
            waktuTerakhir = Date.now();
            sibuk = true;
            aturTombol();
            try {
                const respons = await fetch(form.action, {
                    method: 'POST',
                    body: data,
                    headers: {
                        Accept: 'application/json'
                    }
                });
                if (respons.status === 401 || respons.status === 419) {
                    kedaluwarsa = true;
                    pembaca?.reset();
                    tampilkan('Sesi berakhir. Muat ulang halaman dan masuk kembali.');
                    return;
                }
                const isi = await respons.json();
                if (respons.ok && !isi.errors) {
                    tampilkan(isi.message || 'Presensi berhasil dicatat.', true);
                    bunyiBerhasil();
                } else {
                    tampilkan(
                        isi.errors ?
                        Object.values(isi.errors).flat().join(' ') :
                        (isi.message || 'Presensi gagal dicatat.'),
                        false
                    );
                }
                if (isi.errors?.tanggal_scan) {
                    kedaluwarsa = true;
                    pembaca?.reset();
                }
            } catch (error) {
                terakhir = '';
                tampilkan('Koneksi gagal. Silakan coba lagi.');
            } finally {
                sibuk = false;
                aturTombol();
                kode.value = '';
                // if (!kode.disabled) kode.focus();
            }
        }

        pilihan.addEventListener('change', () => {
            terakhir = '';
            aturTombol();
            hasil.className = 'mt-3 text-secondary';
            hasil.textContent = pilihan.value ? 'Siap mencatat ' + pilihan.selectedOptions[0].textContent + '.' :
                'Pilih kegiatan sebelum memindai kartu.';
            if (!pilihan.value) pembaca?.reset();
            else kode.focus();
        });
        form.addEventListener('submit', event => {
            event.preventDefault();
            scan(kode.value);
        });
        tombolKamera.addEventListener('click', async () => {
            if (!pilihan.value || sibuk || kedaluwarsa) return;
            try {
                pembaca?.reset();
                pembaca = new ZXing.BrowserMultiFormatReader();
                await pembaca.decodeFromVideoDevice(null, 'preview', hasilScan => {
                    if (hasilScan) scan(hasilScan.text);
                });
            } catch (error) {
                tampilkan('Kamera tidak tersedia. Periksa izin kamera / HTTPS atau gunakan kolom QR/RFID.');
            }
        });
        document.getElementById('camera-stop').addEventListener('click', () => pembaca?.reset());
        window.addEventListener('pagehide', () => pembaca?.reset());
        aturTombol();
    </script>
@endpush
