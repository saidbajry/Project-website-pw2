<?php

namespace App\Services;

use App\Models\Prospect;
use App\Models\User;

/** Mengisi variabel template ({nama}, {mobil}, {cicilan}, ...) dari data prospek dan mobil yang diminati. */
class MessageBuilder
{
    public const VARIABLES = ['{nama}', '{mobil}', '{tahun}', '{warna}', '{harga}', '{spek}', '{link}', '{dp}', '{tenor}', '{cicilan}', '{admin}'];

    public static function rp(int $n): string
    {
        return 'Rp ' . number_format($n, 0, ',', '.');
    }

    public static function vars(?Prospect $p, User $staff, ?User $customer = null): array
    {
        $v = $p?->vehicle;
        $spek = $v ? collect([
            $v->engine_cc ? number_format($v->engine_cc, 0, ',', '.') . ' cc' : null,
            $v->power_hp ? $v->power_hp . ' hp' : null,
            $v->seats ? $v->seats . ' penumpang' : null,
            $v->transmission, $v->fuel,
        ])->filter()->implode(' · ') : '';

        return [
            '{nama}' => $p?->name ?? $customer?->name ?? 'Bapak/Ibu',
            '{mobil}' => $v?->title ?? 'unit yang Anda minati',
            '{tahun}' => (string) ($v?->year ?? ''),
            '{warna}' => $v ? implode(', ', $v->color_list) : '-',
            '{harga}' => $v ? self::rp($v->price) : '-',
            '{spek}' => $spek ?: '-',
            '{link}' => $v ? route('kendaraan', $v) : url('/'),
            '{dp}' => $p ? ($p->metode === 'tunai' ? 'pembayaran tunai' : self::rp($p->down_payment)) : '-',
            '{tenor}' => $p ? ($p->metode === 'tunai' ? 'tunai' : (string) $p->tenor) : '-',
            '{cicilan}' => $p ? ($p->metode === 'tunai' ? '-' : self::rp($p->installment)) : '-',
            '{admin}' => $staff->name,
        ];
    }

    public static function render(string $body, array $vars): string
    {
        return strtr($body, $vars);
    }
}
