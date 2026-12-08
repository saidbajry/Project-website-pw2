<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    protected $guarded = [];
    protected $casts = ['featured' => 'boolean'];

    public function getTitleAttribute(): string
    {
        return trim("{$this->brand} {$this->model} {$this->variant}");
    }

    public function getPhotoAttribute(): ?string
    {
        return $this->image ? asset($this->image) : ($this->image_url ?: null);
    }

    /** Daftar varian warna dari kolom "colors" (dipisah koma); jatuh ke kolom "color". */
    public function getColorListAttribute(): array
    {
        $list = array_filter(array_map('trim', explode(',', (string) ($this->colors ?: $this->color))));
        return array_values(array_unique($list));
    }

    public static function colorHex(string $name): string
    {
        $map = ['putih' => '#f4f4f2', 'hitam' => '#14181d', 'silver' => '#c3c8cd', 'abu-abu' => '#7b8794', 'abu' => '#7b8794', 'merah' => '#c62828',
            'biru' => '#1e4fa3', 'kuning' => '#f2c200', 'hijau' => '#2e7d32', 'coklat' => '#6d4c41', 'cokelat' => '#6d4c41', 'oranye' => '#ef6c00', 'emas' => '#c9a227'];
        foreach ($map as $k => $hex) if (str_contains(mb_strtolower($name), $k)) return $hex;
        return '#9aa7b4';
    }

    public function prospects() { return $this->hasMany(Prospect::class); }
}
