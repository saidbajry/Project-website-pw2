<?php

namespace Database\Seeders;

use App\Models\MessageTemplate;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;

/** Idempoten: php artisan db:seed --class=V4Seeder */
class V4Seeder extends Seeder
{
    public function run(): void
    {
        if (! MessageTemplate::whereNull('vehicle_id')->exists()) {
            $rows = [
                ['sapa', 'Sapaan pertama', "Halo {nama}, terima kasih sudah menghubungi Mejeng Auto. Saya {admin}.\nKami lihat Anda tertarik dengan {mobil} ({warna}). Ada yang bisa kami bantu, misalnya info stok, simulasi kredit, atau jadwal test drive?"],
                ['kredit', 'Info kredit & cicilan', "Halo {nama}, berikut simulasi untuk {mobil}:\n- Harga: {harga}\n- DP: {dp}\n- Tenor: {tenor} bulan\n- Estimasi angsuran: {cicilan}/bulan\n\nAngka final menyesuaikan perusahaan pembiayaan. Mau kami hitungkan dengan DP atau tenor lain? Salam, {admin} - Mejeng Auto"],
                ['ketersediaan', 'Ketersediaan unit', "Halo {nama}, unit {mobil} saat ini tersedia dengan pilihan warna: {warna}.\nSpesifikasi singkat: {spek}.\nDetail lengkap: {link}\n\nMau kami bantu booking unitnya? Salam, {admin}"],
                ['testdrive', 'Ajak test drive', "Halo {nama}, mau mencoba langsung {mobil}? Kami bisa jadwalkan test drive di showroom. Hari dan jam berapa yang nyaman untuk Anda? Salam, {admin} - Mejeng Auto"],
                ['followup', 'Follow-up', "Halo {nama}, kami menindaklanjuti ketertarikan Anda pada {mobil}. Apakah ada pertanyaan, atau perlu simulasi kredit lain? Kami siap membantu. Salam, {admin}"],
                ['deal', 'Konfirmasi pemesanan', "Halo {nama}, terima kasih telah memilih {mobil} di Mejeng Auto. Pemesanan Anda kami proses.\nEstimasi angsuran {cicilan}/bulan (DP {dp}, tenor {tenor} bulan).\nKami akan mengirim daftar dokumen yang diperlukan. Salam, {admin}"],
            ];
            foreach ($rows as [$purpose, $title, $body]) MessageTemplate::create(['purpose' => $purpose, 'title' => $title, 'body' => $body]);
        }
        // Setiap mobil punya set template sendiri yang bisa diedit
        foreach (Vehicle::all() as $v) {
            if (! MessageTemplate::where('vehicle_id', $v->id)->exists()) MessageTemplate::cloneGeneralTo($v);
        }
    }
}
