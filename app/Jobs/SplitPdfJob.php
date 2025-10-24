<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Services\PdfService;
use Illuminate\Support\Facades\Log;

class SplitPdfJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private string $filePath;
    private string $outputPath;
    private const CHUNK_SIZE = 50;

    public $timeout = 600; // 10 minutos

    public function __construct(string $filePath, string $outputPath)
    {
        $this->filePath = $filePath;
        $this->outputPath = $outputPath;
    }

    public function handle(PdfService $pdfService): void
    {
        // Evita timeout de execução quando o job é executado síncronamente no request
        if (function_exists('ini_set')) {
            ini_set('max_execution_time', '0');
        }
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }

        $start = microtime(true);
        $pid = getmypid();
        Log::info("[SplitPdfJob] Iniciando pid={$pid} arquivo={$this->filePath}");

        $pdfService->splitPdf($this->filePath, $this->outputPath, self::CHUNK_SIZE);

        $duration = round(microtime(true) - $start, 2);
        Log::info("[SplitPdfJob] Finalizado em {$duration}s");
    }
}
