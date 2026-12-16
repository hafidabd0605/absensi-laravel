@extends('tata-letak.aplikasi', ['title' => 'Audit Log'])
@section('main')<div class="card">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>User ID</th>
                        <th>Aksi</th>
                        <th>Tabel / ID</th>
                        <th>IP</th>
                        <th>Perubahan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $a)
                        <tr>
                            <td>{{ $a->created_at }}</td>
                            <td>{{ $a->id_user }}</td>
                            <td>{{ $a->aksi }}</td>
                            <td>{{ $a->tabel }} / {{ $a->id_record }}</td>
                            <td>{{ $a->ip_address }}</td>
                            <td>
                                <details>
                                    <summary>Lihat</summary>
                                    <pre>{{ $a->data_lama }}</pre>
                                    <pre>{{ $a->data_baru }}</pre>
                                </details>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>{{ $rows->links() }}@stop
