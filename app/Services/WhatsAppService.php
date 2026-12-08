<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pengiriman WhatsApp. Driver (WA_DRIVER):
 *  - cloud   : WhatsApp Business API (Meta Cloud API). Pesan inisiatif bisnis wajib memakai template yang sudah disetujui (WA_TEMPLATE).
 *  - gateway : gateway pihak ketiga (mis. Fonnte) lewat WA_URL.
 *  - log     : tidak mengirim, hanya mencatat (mode uji).
 */
class WhatsAppService
{
    /** 08xx / +62 8xx / 8xx -> 628xx (hanya angka, format yang diminta API). */
    public static function normalize(string $phone): string
    {
        $d = preg_replace('/\D+/', '', $phone);
        if (str_starts_with($d, '0')) return '62' . substr($d, 1);
        if (str_starts_with($d, '8')) return '62' . $d;
        return $d;
    }

    /** @param array<int,string> $params parameter berurutan untuk template: {{1}}, {{2}}, ... @return 'terkirim'|'gagal'|'simulasi' */
    public static function send(string $phone, string $text, array $params = [], bool $freeText = false): string
    {
        return self::deliver($phone, $text, $params, $freeText)['status'];
    }

    /** @return array{status: string, detail: string} */
    /** $freeText = true: selalu kirim sebagai teks biasa (bukan template), untuk pesan admin. */
    public static function deliver(string $phone, string $text, array $params = [], bool $freeText = false): array
    {
        $to = self::normalize($phone);
        $driver = config('mejeng.wa_driver');

        try {
            if ($driver === 'cloud') {
                $url = 'https://graph.facebook.com/' . config('mejeng.wa_cloud_version') . '/' . config('mejeng.wa_phone_id') . '/messages';
                $body = (config('mejeng.wa_template') && ! $freeText)
                    ? ['messaging_product' => 'whatsapp', 'to' => $to, 'type' => 'template', 'template' => [
                        'name' => config('mejeng.wa_template'), 'language' => ['code' => config('mejeng.wa_lang')],
                        'components' => [['type' => 'body', 'parameters' => array_map(fn ($t) => ['type' => 'text', 'text' => (string) $t], $params)]]]]
                    : ['messaging_product' => 'whatsapp', 'to' => $to, 'type' => 'text', 'text' => ['body' => $text]];
                $res = Http::withToken((string) config('mejeng.wa_token'))->timeout(15)->post($url, $body);
                $ok = $res->successful() && (bool) $res->json('messages.0.id');
            } elseif ($driver === 'gateway') {
                // Fonnte membalas HTTP 200 walau gagal; keberhasilan ada di field "status".
                $res = Http::withHeaders(['Authorization' => (string) config('mejeng.wa_token')])->asForm()->timeout(15)
                    ->post(config('mejeng.wa_url'), ['target' => $to, 'message' => $text]);
                $ok = $res->successful() && $res->json('status') === true;
            } else {
                return ['status' => 'simulasi', 'detail' => 'WA_DRIVER=log: pesan tidak dikirim, hanya dicatat.'];
            }
        } catch (\Throwable $e) {
            report($e);
            return ['status' => 'gagal', 'detail' => $e->getMessage()];
        }

        if (! $ok) Log::warning('WhatsApp gagal terkirim', ['driver' => $driver, 'to' => $to, 'http' => $res->status(), 'body' => $res->body()]);
        return ['status' => $ok ? 'terkirim' : 'gagal', 'detail' => mb_substr($res->body(), 0, 600)];
    }
}
