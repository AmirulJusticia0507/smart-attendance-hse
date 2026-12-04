<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\SafetyViolation;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class SendSafetyViolationAlert implements ShouldQueue
{
    use Queueable;

    /**
     * @var array<int, int>
     */
    public array $backoff = [10, 60, 300];

    public int $tries = 3;

    public function __construct(public readonly int $violationId) {}

    public function handle(): void
    {
        $violation = SafetyViolation::query()->with('camera')->find($this->violationId);

        if ($violation === null) {
            return;
        }

        $botToken = (string) config('services.hse_telegram.bot_token', '');
        $chatId = (string) config('services.hse_telegram.chat_id', '');

        if ($botToken === '' || $chatId === '') {
            Log::warning('Notifikasi K3 dilewati: kredensial Telegram belum dikonfigurasi.', [
                'violation_id' => $violation->id,
                'violation_type' => $violation->violation_type,
            ]);

            return;
        }

        $disk = Storage::disk((string) config('filesystems.default', 's3'));
        $evidence = $disk->get($violation->evidence_path);

        $response = Http::timeout(15)
            ->attach('photo', $evidence, basename($violation->evidence_path))
            ->post("https://api.telegram.org/bot{$botToken}/sendPhoto", [
                'chat_id' => $chatId,
                'caption' => $this->caption($violation),
                'parse_mode' => 'HTML',
            ]);

        if ($response->failed()) {
            throw new RuntimeException(sprintf(
                'Telegram menolak notifikasi K3 (HTTP %d): %s',
                $response->status(),
                $response->body(),
            ));
        }
    }

    private function caption(SafetyViolation $violation): string
    {
        $label = match ($violation->violation_type) {
            'no-helmet' => 'Tidak memakai helm',
            'no-vest' => 'Tidak memakai rompi',
            default => $violation->violation_type,
        };

        $camera = $violation->camera?->name ?? 'Kamera tidak diketahui';
        $location = $violation->camera?->location;
        $cameraLine = $location !== null ? "{$camera} ({$location})" : $camera;

        return implode("\n", [
            '🚨 <b>Pelanggaran APD terdeteksi</b>',
            "Jenis: {$label}",
            'Kamera: '.e($cameraLine),
            'Waktu: '.$violation->detected_at?->timezone((string) config('app.timezone', 'UTC'))->format('d M Y H:i'),
            'Keyakinan: '.number_format((float) $violation->confidence * 100, 1).'%',
        ]);
    }
}
