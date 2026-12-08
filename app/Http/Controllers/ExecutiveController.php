<?php

namespace App\Http\Controllers;

use App\Models\GarageVehicle;
use App\Models\Part;
use App\Models\Prospect;
use App\Models\PurchaseOrder;
use App\Models\ServiceBooking;
use App\Models\StockMovement;
use App\Models\WorkOrder;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ExecutiveController extends Controller
{
    private function bengkel(Carbon $from, Carbon $to): int
    {
        $labor = WorkOrder::whereNotNull('finished_at')->whereBetween('finished_at', [$from, $to])->sum('labor_cost');
        $parts = DB::table('work_order_parts')->join('work_orders', 'work_orders.id', '=', 'work_order_parts.work_order_id')
            ->whereNotNull('work_orders.finished_at')->whereBetween('work_orders.finished_at', [$from, $to])
            ->sum(DB::raw('work_order_parts.qty * work_order_parts.price'));
        return (int) ($labor + $parts);
    }

    private function penjualan(Carbon $from, Carbon $to): int
    {
        return (int) DB::table('prospects')->join('vehicles', 'vehicles.id', '=', 'prospects.vehicle_id')
            ->where('prospects.status', 'deal')->whereBetween('prospects.updated_at', [$from, $to])->sum('vehicles.price');
    }

    public function dashboard()
    {
        $bulan = collect(range(5, 0))->map(function ($i) {
            $m = now()->subMonths($i);
            $a = $m->copy()->startOfMonth(); $b = $m->copy()->endOfMonth();
            return ['label' => $m->translatedFormat('M'), 'penjualan' => $this->penjualan($a, $b), 'bengkel' => $this->bengkel($a, $b)];
        });
        $max = max(1, $bulan->max(fn ($x) => max($x['penjualan'], $x['bengkel'])));

        $a = now()->startOfMonth(); $b = now()->endOfMonth();
        return view('eksekutif.dashboard', [
            'bulan' => $bulan, 'max' => $max,
            'penjualanBulanIni' => $this->penjualan($a, $b),
            'bengkelBulanIni' => $this->bengkel($a, $b),
            'unitTerjual' => Prospect::where('status', 'deal')->whereBetween('updated_at', [$a, $b])->count(),
            'woSelesai' => WorkOrder::whereBetween('finished_at', [$a, $b])->count(),
            'funnel' => Prospect::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
            'stokMenipis' => Part::whereColumn('stock', '<=', 'min_stock')->orderBy('stock')->get(),
            'poAktif' => PurchaseOrder::with('part')->whereIn('status', ['draf', 'dikirim'])->latest()->get(),
            'nilaiStok' => (int) Part::sum(DB::raw('stock * unit_price')),
        ]);
    }

    /** Data real-time harian (di-polling dashboard tiap 30 detik). */
    public function live()
    {
        $today = today();
        $daily = collect(range(13, 0))->map(function ($i) {
            $d = today()->subDays($i);
            $a = $d->copy()->startOfDay(); $b = $d->copy()->endOfDay();
            return ['label' => $d->format('d/m'), 'bengkel' => $this->bengkel($a, $b), 'penjualan' => $this->penjualan($a, $b), 'wo' => WorkOrder::whereBetween('finished_at', [$a, $b])->count()];
        })->values();

        return response()->json([
            'at' => now()->format('H:i:s'),
            'kpi' => [
                'booking_hari_ini' => ServiceBooking::whereDate('booking_date', $today)->where('status', '!=', 'batal')->count(),
                'wo_selesai_hari_ini' => WorkOrder::whereDate('finished_at', $today)->count(),
                'wo_aktif' => WorkOrder::whereIn('status', ['antri', 'dikerjakan'])->count(),
                'bengkel_hari_ini' => $this->bengkel($today->copy()->startOfDay(), now()),
                'penjualan_hari_ini' => $this->penjualan($today->copy()->startOfDay(), now()),
                'prospek_baru_hari_ini' => Prospect::whereDate('created_at', $today)->count(),
                'stok_menipis' => Part::whereColumn('stock', '<=', 'min_stock')->count(),
                'servis_mendekati' => GarageVehicle::whereIn('pred_status', ['mendekati', 'terlambat'])->count(),
            ],
            'daily' => $daily,
        ]);
    }

    /** Seluruh angka laporan untuk satu periode (dipakai halaman laporan dan ekspor CSV). */
    private function reportData(Request $r): array
    {
        $r->validate(['dari' => 'nullable|date', 'sampai' => 'nullable|date|after_or_equal:dari'], ['sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.']);
        $from = Carbon::parse($r->input('dari', now()->startOfMonth()))->startOfDay();
        $to = Carbon::parse($r->input('sampai', now()))->endOfDay();
        abort_if($from->diffInDays($to) > 1830, 422, 'Rentang laporan maksimal 5 tahun.');
        $days = max((int) floor($from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay())) + 1, 1);

        // --- Retensi pelanggan bengkel ---
        $cust = fn (Carbon $a, Carbon $b): Collection => DB::table('work_orders')
            ->join('garage_vehicles', 'garage_vehicles.id', '=', 'work_orders.garage_vehicle_id')
            ->whereNotNull('work_orders.finished_at')->whereBetween('work_orders.finished_at', [$a, $b])
            ->distinct()->pluck('garage_vehicles.user_id');
        $now = $cust($from, $to);
        $prev = $cust($from->copy()->subDays($days)->startOfDay(), $from->copy()->subSecond());
        $before = DB::table('work_orders')->join('garage_vehicles', 'garage_vehicles.id', '=', 'work_orders.garage_vehicle_id')
            ->whereNotNull('work_orders.finished_at')->where('work_orders.finished_at', '<', $from)->distinct()->pluck('garage_vehicles.user_id');
        $retensi = [
            'aktif' => $now->count(), 'sebelumnya' => $prev->count(), 'kembali' => $prev->intersect($now)->count(),
            'rasio' => $prev->count() ? round($prev->intersect($now)->count() / $prev->count() * 100, 1) : null,
            'repeat' => $now->count() ? round($now->intersect($before)->count() / $now->count() * 100, 1) : null,
        ];

        // --- Perputaran inventaris suku cadang ---
        $net = fn (Part $p, Carbon $since): int => (int) StockMovement::where('part_id', $p->id)->where('created_at', '>=', $since)
            ->sum(DB::raw("CASE type WHEN 'keluar' THEN -qty ELSE qty END"));
        $inv = Part::orderBy('name')->get()->map(function (Part $p) use ($from, $to, $net, $days) {
            $awal = $p->stock - $net($p, $from);
            $akhir = $p->stock - $net($p, $to->copy()->addSecond());
            $q = StockMovement::where('part_id', $p->id)->whereBetween('created_at', [$from, $to]);
            $keluar = (int) (clone $q)->where('type', 'keluar')->sum('qty');
            $masuk = (int) (clone $q)->where('type', 'masuk')->sum('qty');
            $avg = ($awal + $akhir) / 2;
            return [
                'part' => $p, 'awal' => $awal, 'masuk' => $masuk, 'keluar' => $keluar, 'akhir' => $akhir,
                'turnover' => $avg > 0 ? round($keluar / $avg, 2) : null,
                'hari_stok' => ($avg > 0 && $keluar > 0) ? round($avg / ($keluar / $days), 1) : null,
            ];
        });
        $sumAvg = $inv->sum(fn ($x) => ($x['awal'] + $x['akhir']) / 2);
        $perputaran = $sumAvg > 0 ? round($inv->sum('keluar') / $sumAvg, 2) : null;

        return [
            'from' => $from, 'to' => $to, 'days' => $days,
            'penjualan' => $this->penjualan($from, $to), 'bengkel' => $this->bengkel($from, $to),
            'deals' => Prospect::with('vehicle')->where('status', 'deal')->whereBetween('updated_at', [$from, $to])->get(),
            'orders' => WorkOrder::with(['vehicle', 'parts', 'mechanic'])->whereNotNull('finished_at')->whereBetween('finished_at', [$from, $to])->latest('finished_at')->get(),
            'parts' => Part::orderBy('name')->get(),
            'funnel' => Prospect::whereBetween('created_at', [$from, $to])->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
            'retensi' => $retensi, 'inv' => $inv, 'perputaran' => $perputaran,
        ];
    }

    public function report(Request $r)
    {
        return view('eksekutif.laporan', $this->reportData($r));
    }

    /** Ekspor CSV (dibuka langsung di Excel). */
    public function export(Request $r)
    {
        $d = $this->reportData($r);
        $name = 'laporan-mejeng-auto-' . $d['from']->format('Ymd') . '-' . $d['to']->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($d) {
            $o = fopen('php://output', 'w');
            fwrite($o, "\xEF\xBB\xBF");
            fwrite($o, "sep=;\r\n");
            $row = fn (array $x) => fputcsv($o, $x, ';');
            $row(['LAPORAN MEJENG AUTO']); $row(['Periode', $d['from']->format('d/m/Y') . ' - ' . $d['to']->format('d/m/Y')]); $row([]);
            $row(['RINGKASAN']); $row(['Penjualan unit (Rp)', $d['penjualan']]); $row(['Pendapatan bengkel (Rp)', $d['bengkel']]); $row(['Total (Rp)', $d['penjualan'] + $d['bengkel']]); $row([]);
            $r = $d['retensi'];
            $row(['RETENSI PELANGGAN BENGKEL']); $row(['Pelanggan servis periode ini', $r['aktif']]); $row(['Pelanggan servis periode sebelumnya', $r['sebelumnya']]);
            $row(['Pelanggan yang kembali', $r['kembali']]); $row(['Rasio retensi (%)', $r['rasio'] ?? '-']); $row(['Rasio pelanggan berulang (%)', $r['repeat'] ?? '-']); $row([]);
            $row(['PERPUTARAN INVENTARIS (perputaran keseluruhan: ' . ($d['perputaran'] ?? '-') . 'x)']);
            $row(['SKU', 'Nama', 'Stok awal', 'Masuk', 'Keluar', 'Stok akhir', 'Perputaran (x)', 'Hari stok']);
            foreach ($d['inv'] as $x) $row([$x['part']->sku, $x['part']->name, $x['awal'], $x['masuk'], $x['keluar'], $x['akhir'], $x['turnover'] ?? '-', $x['hari_stok'] ?? '-']);
            $row([]); $row(['WORK ORDER SELESAI']); $row(['Kode', 'Kendaraan', 'Mekanik', 'Selesai', 'Total (Rp)']);
            foreach ($d['orders'] as $w) $row([$w->code, $w->vehicle->name, $w->mechanic->name ?? '-', $w->finished_at->format('d/m/Y'), $w->total]);
            $row([]); $row(['PENJUALAN UNIT']); $row(['Pembeli', 'Unit', 'Harga (Rp)']);
            foreach ($d['deals'] as $p) $row([$p->name, $p->vehicle?->title, $p->vehicle?->price]);
            fclose($o);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
