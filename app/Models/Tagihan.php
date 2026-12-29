<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

use Carbon\Carbon;

class Tagihan extends Model
{
    use HasFactory;

    protected $table = 'tagihan';

    protected $fillable = [
        'id_pelanggan',
        'periode',
        'jumlah_tagihan',
        'jatuh_tempo',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_tagihan' => 'integer',
            'jatuh_tempo' => 'date',
        ];
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'id_pelanggan');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'id_tagihan');
    }

    public function pembayaranAktif(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'id_tagihan')
            ->whereNull('dibatalkan_pada');
    }

    public function pengingat(): HasMany
    {
        return $this->hasMany(Pengingat::class, 'id_tagihan');
    }

    /**
     * Menghitung total pembayaran sah (yang tidak dibatalkan).
     * Otomatis memanfaatkan hasil withSum('total_terbayar_sum') jika sudah di-load agar hemat query.
     */
    public function getTotalTerbayarAttribute(): int
    {
        if (array_key_exists('total_terbayar_sum', $this->attributes)) {
            return (int) ($this->attributes['total_terbayar_sum'] ?? 0);
        }

        if ($this->relationLoaded('pembayaranAktif')) {
            return (int) $this->pembayaranAktif->sum('jumlah_bayar');
        }

        if ($this->relationLoaded('pembayaran')) {
            return (int) $this->pembayaran
                ->whereNull('dibatalkan_pada')
                ->sum('jumlah_bayar');
        }

        return (int) $this->pembayaranAktif()->sum('jumlah_bayar');
    }

    public function getSisaTagihanAttribute(): int
    {
        return max(0, $this->jumlah_tagihan - $this->total_terbayar);
    }

    public function getLebihBayarAttribute(): int
    {
        return max(0, $this->total_terbayar - $this->jumlah_tagihan);
    }

    /**
     * Aturan status dinamis sesuai Proposal Bagian 5.2:
     * 1. lunas        : total pembayaran >= jumlah_tagihan
     * 2. kurang_bayar : 0 < total pembayaran < jumlah_tagihan
     * 3. menunggak    : total pembayaran == 0 DAN sudah melewati jatuh_tempo
     * 4. belum_bayar  : total pembayaran == 0 DAN belum melewati jatuh_tempo
     */
    public function getStatusKodeAttribute(): string
    {
        $totalTerbayar = $this->total_terbayar;

        if ($totalTerbayar >= $this->jumlah_tagihan) {
            return 'lunas';
        }

        if ($totalTerbayar > 0) {
            return 'kurang_bayar';
        }

        if ($this->jatuh_tempo && today()->gt($this->jatuh_tempo)) {
            return 'menunggak';
        }

        return 'belum_bayar';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status_kode) {
            'lunas' => 'Lunas',
            'kurang_bayar' => 'Kurang Bayar',
            'menunggak' => 'Menunggak',
            default => 'Belum Bayar',
        };
    }

    /**
     * Scope query untuk memfilter status langsung di MySQL (pagination tetap akurat).
     */
    public function scopeFilterStatus(Builder $query, string $status): Builder
    {
        $subTotalBayar = 'COALESCE((SELECT SUM(jumlah_bayar) FROM pembayaran WHERE pembayaran.id_tagihan = tagihan.id AND pembayaran.dibatalkan_pada IS NULL), 0)';

        return match ($status) {
            'lunas' => $query->whereRaw("{$subTotalBayar} >= tagihan.jumlah_tagihan"),
            'kurang_bayar' => $query->whereRaw("{$subTotalBayar} > 0 AND {$subTotalBayar} < tagihan.jumlah_tagihan"),
            'menunggak' => $query->whereRaw("{$subTotalBayar} = 0")->whereDate('jatuh_tempo', '<', today()),
            'belum_bayar' => $query->whereRaw("{$subTotalBayar} = 0")->whereDate('jatuh_tempo', '>=', today()),
            'belum_lunas' => $query->whereRaw("{$subTotalBayar} < tagihan.jumlah_tagihan"), // <-- TAMBAHAN BARU
            default => $query,
        };
    }

    // Tambahkan method ini di dalam class Tagihan:
    public function getPeriodeLabelAttribute(): string
    {
        return Carbon::parse($this->periode . '-01')
            ->locale('id')
            ->translatedFormat('F Y');
    }
}