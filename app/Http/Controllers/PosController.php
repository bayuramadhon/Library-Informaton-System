<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use Illuminate\Http\Request;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Barryvdh\DomPDF\Facade\Pdf;

class PosController extends Controller
{
    public function index()
    {
        $books = Book::where('stock', '>', 0)
        ->orderBy('title')
        ->get(['id', 'book_code', 'title', 'price', 'stock']);

        return view('pos.index', ['books' => $books]);
    }

    public function store(Request $request)
    {
        // ---- A. Validasi data kiriman browser ----
    $data = $request->validate([
        'items'           => 'required|array|min:1',
        'items.*.book_id' => 'required|integer|distinct',
        'items.*.qty'     => 'required|integer|min:1|max:1000',
        'paid'            => 'required|integer|min:0',
    ], [
        'items.required' => 'Keranjang masih kosong.',
        'items.min'      => 'Keranjang masih kosong.',
    ]);

    // ---- B. Semua proses di dalam satu transaksi database ----
    $sale = DB::transaction(function () use ($data) {
        $ids = collect($data['items'])->pluck('book_id');

        // Kunci baris buku supaya dua kasir tidak menjual stok yang sama
        $books = Book::whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');

        $total = 0;
        $lines = [];

        foreach ($data['items'] as $item) {
            $book = $books->get($item['book_id']);

            if (!$book) {
                throw ValidationException::withMessages([
                    'items' => 'Ada buku yang sudah tidak tersedia. Muat ulang halaman.',
                ]);
            }

            if ($book->stock < $item['qty']) {
                throw ValidationException::withMessages([
                    'items' => "Stok \"{$book->title}\" tidak cukup (sisa {$book->stock}).",
                ]);
            }

            $subtotal = $book->price * $item['qty'];
            $total += $subtotal;

            $lines[] = [
                'book'     => $book,
                'qty'      => (int) $item['qty'],
                'subtotal' => $subtotal,
            ];
        }

        if ($data['paid'] < $total) {
            throw ValidationException::withMessages([
                'paid' => 'Uang pembayaran kurang dari total belanja.',
            ]);
        }

        // Simpan kepala nota
        $sale = Sale::create([
            'user_id'       => Auth::id(),
            'total'         => $total,
            'paid'          => $data['paid'],
            'change_amount' => $data['paid'] - $total,
        ]);

        // Nomor invoice dibuat dari id supaya pasti unik, misalnya INV-20261129-00007
        $sale->invoice_no = 'INV-' . now(Sale::TIMEZONE)->format('Ymd') . '-' . str_pad($sale->id, 5, '0', STR_PAD_LEFT);
        $sale->save();

        // Simpan isi nota dan kurangi stok
        foreach ($lines as $line) {
            $sale->items()->create([
                'book_id'  => $line['book']->id,
                'title'    => $line['book']->title,
                'price'    => $line['book']->price,
                'qty'      => $line['qty'],
                'subtotal' => $line['subtotal'],
            ]);

            $line['book']->decrement('stock', $line['qty']);
        }

        return $sale;
    });

    // ---- C. Beri tahu browser ke mana harus pindah ----
    return response()->json([
        'message'  => 'Transaksi berhasil.',
        'redirect' => route('pos.receipt', ['sale' => $sale->id, 'print' => 1]),
    ]);
    }

    public function receipt(Request $request, Sale $sale)
    {
        $sale->load(['items', 'cashier']);

    // ?download=1 -> kirim sebagai file PDF
    if ($request->boolean('download')) {
        return Pdf::loadView('pos.receipt', ['sale' => $sale, 'pdf' => true])
            ->setPaper('a6')
            ->download($sale->invoice_no . '.pdf');
    }

    return view('pos.receipt', ['sale' => $sale, 'pdf' => false]);
    }

    public function history()
    {
        $sales = Sale::with('cashier')
        ->withSum('items as items_qty', 'qty')
        ->latest()
        ->paginate(15);

        // "Hari ini" = 00:00 sampai 24:00 WIB, dikonversi ke zona waktu database (UTC)
        $start = now(Sale::TIMEZONE)->startOfDay()->timezone(config('app.timezone'));
        $today = Sale::whereBetween('created_at', [$start, $start->copy()->addDay()]);

        return view('pos.history', [
            'sales'        => $sales,
            'todayCount'   => (clone $today)->count(),
            'todayRevenue' => (clone $today)->sum('total'),
        ]);
    }
}
