<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pelanggan extends Model
{
    use HasFactory;

    protected $table = 'pelanggan';

    protected $fillable = [
        'id_user',
        'nama',
        'no_hp',
        'alamat',
        'id_paket',
        'tarif_khusus',
        'status',
        'siklus_tagihan',
        'kode_aktivasi',
    ];

    /**
     * Membuat kode aktivasi acak 6 karakter tanpa karakter ambigu (0/O/1/I).
     */
    public static function buatKodeAktivasi(): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $kode = '';
        $max = strlen($chars) - 1;

        for ($i = 0; $i < 6; $i++) {
            $kode .= $chars[random_int(0, $max)];
        }

        return $kode;
    }

    protected function casts(): array
    {
        return [
            'tarif_khusus' => 'integer',
            'siklus_tagihan' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function paket(): BelongsTo
    {
        return $this->belongsTo(Paket::class, 'id_paket');
    }

    /**
     * Mengambil tarif efektif pelanggan:
     * jika ada tarif_khusus, pakai itu; jika null, pakai tarif_standar dari paket.
     * Pemakaian di Blade / Controller nanti tinggal: $pelanggan->tarif_aktif
     */
    public function getTarifAktifAttribute(): int
    {
        return $this->tarif_khusus ?? (int) $this->paket?->tarif_standar;
    }

    public function isAktif(): bool
    {
        return $this->status === 'aktif';
    }

    public function tagihan(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Tagihan::class, 'id_pelanggan');
    }
}