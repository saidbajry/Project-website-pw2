@extends('layouts.public')
@section('title', 'Pembayaran — Mejeng Auto')

@section('content')

@php
$untuk = $p->workOrder
? ($p->workOrder->vehicle?->name.' ('.$p->workOrder->vehicle?->plate.')')
: ($p->prospect?->vehicle?->title ?? '-');
@endphp

<style>
.invoice {
    display: none;
    background: #fff;
    color: #222;
    padding: 32px;
    margin-top: 24px;
    border-radius: 12px;
}

.invoice-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    border-bottom: 2px solid #222;
    padding-bottom: 18px;
    margin-bottom: 22px;
}

.invoice-header h2 {
    margin: 0 0 5px;
    font-size: 24px;
}

.invoice-header p,
.invoice-info p {
    margin: 5px 0;
    color: #555;
}

.invoice-status {
    border: 1px solid #198754;
    color: #198754;
    padding: 7px 13px;
    border-radius: 6px;
    font-weight: 700;
}

.invoice-info {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
    margin-bottom: 25px;
}

.invoice-info h3 {
    font-size: 14px;
    margin-bottom: 10px;
}

.invoice-table {
    width: 100%;
    border-collapse: collapse;
    margin: 20px 0;
}

.invoice-table th,
.invoice-table td {
    border-bottom: 1px solid #ddd;
    padding: 12px 8px;
    text-align: left;
}

.invoice-table th:last-child,
.invoice-table td:last-child {
    text-align: right;
}

.invoice-total {
    text-align: right;
    font-size: 20px;
    font-weight: 700;
    margin-top: 20px;
}

.invoice-footer {
    border-top: 1px solid #ddd;
    margin-top: 30px;
    padding-top: 15px;
    text-align: center;
    color: #666;
    font-size: 13px;
}

@media print {
    @page {
        size: A4;
        margin: 15mm;
    }

    body {
        background: #fff !important;
    }

    body * {
        visibility: hidden !important;
    }

    #invoice-print,
    #invoice-print * {
        visibility: visible !important;
    }

    #invoice-print {
        display: block !important;
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        margin: 0;
        padding: 0;
        box-shadow: none !important;
        border: none !important;
    }

    .no-print {
        display: none !important;
    }
}

@media (max-width: 600px) {
    .invoice {
        padding: 18px;
    }

    .invoice-header {
        flex-direction: column;
    }

    .invoice-info {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="pay-wrap">

    <div class="card pay-card no-print">

        <div class="card-h">
            <div>
                <span class="eyebrow">{{ $p->label }}</span>
                <h1 style="margin:6px 0 0">Pembayaran</h1>
            </div>

            <span class="badge {{ $p->badge_class }}">
                {{ $p->status_text }}
            </span>
        </div>

        <div class="pay-total">
            <span>Total tagihan</span>
            <b>@rp($p->amount)</b>
        </div>

        <div class="kv" style="margin:14px 0">
            <div>
                <span>Atas nama</span>
                <b>{{ $p->customerName() }}</b>
            </div>

            <div>
                <span>Untuk</span>
                <b>{{ $untuk }}</b>
            </div>

            <div>
                <span>Nomor tagihan</span>
                <b>{{ $p->order_id }}</b>
            </div>
        </div>

        @if(count($items) > 1)
        <div class="pay-items">
            @foreach($items as $it)
            <div class="rowline">
                <span>
                    {{ $it['name'] }}

                    @if($it['quantity'] > 1)
                    <span class="mute small">
                        × {{ $it['quantity'] }}
                    </span>
                    @endif
                </span>

                <b>@rp($it['price'] * $it['quantity'])</b>
            </div>
            @endforeach
        </div>
        @endif

        @if($p->status === 'pending')

        @if($error)
        <div class="flash bad">{{ $error }}</div>
        @else

        <button type="button" id="pay-btn" class="btn btn-primary btn-block" style="min-height:50px;margin-top:14px">
            Bayar sekarang
        </button>

        <p class="small mute" style="margin:10px 0 0;text-align:center">
            QRIS, transfer bank (Virtual Account), kartu kredit/debit,
            dan e-wallet. Diproses aman oleh Midtrans.
        </p>

        <form id="cek-form" method="POST" action="{{ route('bayar.cek', $p->public_token) }}">
            @csrf
        </form>

        <script src="{{ \App\Services\MidtransService::snapJs() }}"
            data-client-key="{{ config('midtrans.client_key') }}">
        </script>

        <script>
        (function() {
            var done = function() {
                document.getElementById('cek-form').submit();
            };

            document.getElementById('pay-btn').addEventListener('click', function() {
                if (!window.snap) {
                    alert('Layanan pembayaran belum tersedia. Silakan coba lagi.');
                    return;
                }

                // PERBAIKAN: operator -> tidak boleh dipisahkan spasi
                window.snap.pay(@json($p -> snap_token), {
                    onSuccess: done,
                    onPending: done,
                    onClose: done,
                    onError: function() {
                        alert('Pembayaran gagal. Silakan coba lagi.');
                    }
                });
            });
        })();
        </script>

        @endif

        <form method="POST" action="{{ route('bayar.cek', $p->public_token) }}"
            style="margin-top:10px;text-align:center">
            @csrf

            <button class="btn btn-sm btn-ghost">
                Saya sudah membayar — cek status
            </button>
        </form>

        @elseif($p->status === 'paid')

        <div class="flash" style="margin-top:14px">
            <b>Pembayaran diterima.</b>
            Terima kasih.

            Dibayar
            {{ $p->paid_at?->translatedFormat('d F Y H:i') }}

            @if($p->payment_type)
            melalui {{ str_replace('_', ' ', $p->payment_type) }}
            @endif.
        </div>

        <button type="button" class="btn btn-primary btn-sm" style="margin-top:12px" onclick="window.print()">
            Cetak invoice
        </button>

        @elseif(in_array($p->status, ['failed', 'expired']))

        <div class="flash bad" style="margin-top:14px">
            Pembayaran {{ $p->status_text }}.
            Anda bisa membuat tautan pembayaran baru.
        </div>

        <form method="POST" action="{{ route('bayar.ulang', $p->public_token) }}">
            @csrf

            <button class="btn btn-primary">
                Buat pembayaran baru
            </button>
        </form>

        @else

        <div class="flash bad" style="margin-top:14px">
            Tagihan ini {{ $p->status_text }}.
            Hubungi Mejeng Auto bila ada pertanyaan.
        </div>

        @endif

    </div>

    {{-- INVOICE: HANYA MUNCUL JIKA PEMBAYARAN BERHASIL --}}
    @if($p->status === 'paid')

    <div class="invoice card" id="invoice-print">

        <div class="invoice-header">
            <div>
                <h2>MEJENG AUTO</h2>
                <p>Showroom & Service Center</p>
                <p>Bukti pembayaran resmi</p>
            </div>

            <div class="invoice-status">
                LUNAS
            </div>
        </div>

        <h2 style="margin-bottom:20px">INVOICE PEMBAYARAN</h2>

        <div class="invoice-info">

            <div>
                <h3>INFORMASI INVOICE</h3>

                <p>
                    <strong>Nomor Invoice:</strong>
                    INV-{{ $p->order_id }}
                </p>

                <p>
                    <strong>Tanggal:</strong>
                    {{ $p->paid_at?->translatedFormat('d F Y H:i') ?? '-' }}
                </p>

                <p>
                    <strong>Status:</strong>
                    Lunas
                </p>
            </div>

            <div>
                <h3>INFORMASI PELANGGAN</h3>

                <p>
                    <strong>Nama:</strong>
                    {{ $p->customerName() }}
                </p>

                <p>
                    <strong>Keperluan:</strong>
                    {{ $untuk }}
                </p>

                <p>
                    <strong>Nomor Tagihan:</strong>
                    {{ $p->order_id }}
                </p>
            </div>

        </div>

        <table class="invoice-table">
            <thead>
                <tr>
                    <th>Deskripsi</th>
                    <th>Jumlah</th>
                    <th>Total</th>
                </tr>
            </thead>

            <tbody>

                @if(count($items) > 0)

                @foreach($items as $it)
                <tr>
                    <td>{{ $it['name'] }}</td>

                    <td>{{ $it['quantity'] }}</td>

                    <td>
                        @rp($it['price'] * $it['quantity'])
                    </td>
                </tr>
                @endforeach

                @else

                <tr>
                    <td>{{ $p->label }}</td>
                    <td>1</td>
                    <td>@rp($p->amount)</td>
                </tr>

                @endif

            </tbody>
        </table>

        <div class="invoice-total">
            Total Pembayaran: @rp($p->amount)
        </div>

        <div style="margin-top:25px">

            <p>
                <strong>Metode Pembayaran:</strong>
                {{ $p->payment_type ? str_replace('_', ' ', $p->payment_type) : '-' }}
            </p>

            <p>
                <strong>ID Transaksi:</strong>
                {{ $p->transaction_id ?? '-' }}
            </p>

        </div>

        <div class="invoice-footer">
            <p>Terima kasih telah menggunakan layanan Mejeng Auto.</p>
            <p>Invoice ini merupakan bukti pembayaran yang sah dari sistem Mejeng Auto.</p>
        </div>

    </div>

    @endif

</div>

@endsection