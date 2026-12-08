<?php

namespace App\Console\Commands;

use App\Models\GarageVehicle;
use App\Models\ReminderLog;
use App\Services\WhatsAppService;
use Illuminate\Console\Command;

class KirimPengingatServis extends Command
{
    protected $signature = 'servis:pengingat';
    protected $description = 'Kirim pengingat WhatsApp servis pada tahap H-14, H-7, dan H-0 (sekali per tahap per siklus servis)';

    public function handle(): int
    {
        $sent = 0;
        foreach (GarageVehicle::with('user')->get() as $v) {
            $u = $v->user;
            if (! $u || ! $u->phone || ! $u->wa_optin) continue;

            $p = $v->prediksi();
            $stage = $p['hari'] <= 0 ? 'H-0' : ($p['hari'] <= 7 ? 'H-7' : ($p['hari'] <= 14 ? 'H-14' : null));
            if (! $stage) continue;

            $since = $v->last_service_date ?? $v->created_at;
            if (ReminderLog::where('garage_vehicle_id', $v->id)->where('stage', $stage)->where('created_at', '>=', $since)->exists()) continue;

            $tgl = $p['tanggal']->translatedFormat('d F Y');
            $unit = "{$v->name} ({$v->plate})";
            $isi = match ($stage) {
                'H-14' => "diperkirakan perlu servis sekitar 14 hari lagi ({$tgl})",
                'H-7' => "diperkirakan perlu servis 7 hari lagi ({$tgl})",
                default => "sudah waktunya servis berkala",
            };
            $pesan = "Halo {$u->name}, {$unit} {$isi}. Booking servis: " . url('/pelanggan/booking');

            $status = WhatsAppService::send($u->phone, $pesan, [$u->name, $unit, $tgl, url('/pelanggan/booking')]);
            ReminderLog::create(['garage_vehicle_id' => $v->id, 'phone' => $u->phone, 'message' => $pesan, 'stage' => $stage, 'status' => $status]);
            $sent++;
        }
        $this->info("Pengingat diproses: {$sent}");
        return self::SUCCESS;
    }
}
