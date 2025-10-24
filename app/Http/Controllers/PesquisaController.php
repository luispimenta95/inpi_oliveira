<?php

namespace App\Http\Controllers;

use App\Jobs\SplitPdfJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Exception;

        // TODO: --- Next Step is create integration with Groq API ---

class PesquisaController extends Controller
{
    /**
     * Inicia o processamento do PDF em background.
     */
    public function execute(): JsonResponse
    {
        $file = storage_path('app/public/exemplo.pdf');
        $outputPath = storage_path('app/public/pdfs/');

        // Checa se o arquivo existe antes de continuar
        if (!file_exists($file)) {
            Log::error("[PesquisaController] Arquivo não encontrado: {$file}");
            return response()->json([
                'status' => 'error',
                'message' => 'Arquivo de origem não encontrado',
                'details' => ['arquivo' => $file],
            ], 404);
        }


        try {
            Log::info("[PesquisaController] Enviando job de processamento do PDF para background: {$file}");

            // 🔹 Aqui usamos dispatch() em vez de dispatchSync() para rodar em background
            SplitPdfJob::dispatch($file, $outputPath);

            // Retorna imediatamente para o usuário
            return response()->json([
                'status' => 'success',
                'message' => 'O processamento do PDF começou. Você será notificado quando terminar.',
                'details' => [
                    'arquivo' => $file,
                    'saida' => $outputPath,
                ]
            ]);
        } catch (Exception $e) {
            Log::error('[PesquisaController] Erro ao processar PDF: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json([
                'status' => 'error',
                'message' => 'Erro ao processar o arquivo',
                'details' => ['error' => $e->getMessage()],
            ], 500);
        }
    }
}
