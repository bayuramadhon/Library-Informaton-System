@extends('layouts.mainlayout')

@section('title', 'Riwayat Penjualan')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Riwayat Penjualan</h2>
    <a href="{{ route('pos.index') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> Transaksi Baru
    </a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <div class="text-muted">Transaksi hari ini</div>
                <div class="fs-3 fw-bold">{{ $todayCount }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <div class="text-muted">Pendapatan hari ini</div>
                <div class="fs-3 fw-bold">Rp {{ number_format($todayRevenue, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Invoice</th>
                    <th>Tanggal</th>
                    <th>Kasir</th>
                    <th class="text-center">Jumlah Item</th>
                    <th class="text-end">Total</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sales as $sale)
                    <tr>
                        <td>{{ $sale->invoice_no }}</td>
                        <td>{{ $sale->localTime()->format('d/m/Y H:i') }}</td>
                        <td>{{ $sale->cashier->username ?? '-' }}</td>
                        <td class="text-center">{{ $sale->items_qty }}</td>
                        <td class="text-end">Rp {{ number_format($sale->total, 0, ',', '.') }}</td>
                        <td class="text-end">
                            <a href="{{ route('pos.receipt', $sale) }}" class="btn btn-sm btn-outline-primary">Lihat Struk</a>
                            <a href="{{ route('pos.receipt', ['sale' => $sale->id, 'download' => 1]) }}" class="btn btn-sm btn-outline-secondary">PDF</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Belum ada transaksi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">
    {{ $sales->links('pagination::bootstrap-5') }}
</div>
@endsection
