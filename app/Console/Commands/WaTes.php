<?php

namespace App\Console\Commands;

use App\Services\WhatsAppService;
use Illuminate\Console\Command;

class WaTes extends Command
{
    protected $signature = 'wa:tes {nomor : Nomor tujuan, mis. 0812xxxxxxx} {pesan? : Isi pesan (untuk driver gateway / cloud tanpa template)}';
    protected $description = 'Uji pengiriman WhatsApp memakai konfigurasi .env saat ini';

    public function handle(): int
    {
        $pesan = $this->argument('pesan') ?: 'Tes WhatsApp dari Mejeng Auto. Jika pesan ini masuk, integrasi berhasil.';
        $r = WhatsAppService::deliver($this->argument('nomor'), $pesan, ['Tes', 'Kendaraan Uji (B 0000 XX)', '01 Januari 2027', url('/pelanggan/booking')]);

        $this->line('Driver  : ' . config('mejeng.wa_driver') . (config('mejeng.wa_template') ? ' (template: ' . config('mejeng.wa_template') . ')' : ''));
        $this->line('Tujuan  : ' . WhatsAppService::normalize($this->argument('nomor')));
        $this->line('Status  : ' . $r['status']);
        $this->line('Respons : ' . $r['detail']);
        return $r['status'] === 'gagal' ? self::FAILURE : self::SUCCESS;
    }
}
