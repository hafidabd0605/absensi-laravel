<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Cetak Kartu QR</title>

    <style>
        @page {
            size: A4 portrait;
            margin: 8mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
        }

        .toolbar {
            padding: 15px;
            text-align: center;
        }

        .qr-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 5px;
        }

        .qr-card {
            text-align: center;
            border: 1px solid #aaa;
            padding: 3px;
            break-inside: avoid;
        }

        .qr-card img {
            width: 100%;
            height: auto;
            display: block;
        }

        @media print {
            .toolbar {
                display: none;
            }
        }
    </style>
</head>

<body>

    <div class="toolbar">
        <button onclick="window.print()">Cetak Semua QR</button>
        <button onclick="window.close()">Tutup</button>
    </div>

    <div class="qr-grid">
        @foreach ($people as $p)
            <div class="qr-card">
                <img src="{{ $p->qr }}" alt="QR">
            </div>
        @endforeach
    </div>

    <script>
        window.onload = function() {
            window.print();
        };
    </script>

</body>

</html>
