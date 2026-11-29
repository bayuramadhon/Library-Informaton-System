<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;

class Sale extends Model
{
    public const TIMEZONE = 'Asia/Jakarta';

    protected $fillable = [
        'invoice_no', 'user_id', 'total', 'paid', 'change_amount',
    ];

    // Kasir yang memproses transaksi
    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    // Isi nota: satu transaksi punya banyak item
    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    // Waktu transaksi dalam WIB, untuk ditampilkan
    public function localTime(): Carbon
    {
        return $this->created_at->copy()->timezone(self::TIMEZONE);
    }
}


