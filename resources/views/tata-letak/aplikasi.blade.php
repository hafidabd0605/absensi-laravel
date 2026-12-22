@extends('adminlte::page')
@section('title', $title ?? 'Absensi Sekolah')
@section('content_header')<h1 class="fs-3">
    {{ $title ?? 'Absensi Sekolah' }}</h1>@stop
@section('content')
    @if (session('success'))
        <div role="status" class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @yield('main')
@stop
@section('footer')<span>Absensi Sekolah &middot; {{ now()->format('Y') }}</span>@stop
@section('css')<style>
        .card {
            border: 0;
            box-shadow: 0 2px 10px #152b4510
        }

        .table td {
            vertical-align: middle
        }

        .qr-card {
            break-inside: avoid
        }

        .app-content {
            padding-bottom: 2rem
        }

        @media print {

            .app-sidebar,
            .app-header,
            .app-footer,
            .no-print,
            .pagination {
                display: none !important
            }

            .app-main {
                margin: 0 !important
            }

            .qr-card {
                width: 32%;
                display: inline-block
            }

            .card {
                box-shadow: none
            }
        }
    </style>
@stop
@section('js')
    @stack('scripts')
@stop
