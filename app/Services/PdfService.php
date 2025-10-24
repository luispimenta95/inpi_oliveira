<?php

namespace App\Services;

use TarfinLabs\EasyPdf\EasyPdf;
use Illuminate\Support\Facades\Log;
use Exception;

class PdfService
{
    /**
     * Divide um PDF em chunks e salva no diretório de saída com logs detalhados.
     *
     * @param string $filePath Caminho do PDF original
     * @param string $outputPath Diretório para salvar os chunks
     * @param int $chunkSize Número de páginas por chunk
     * @return array Lista de caminhos dos arquivos gerados
     *
     * @throws Exception
     */
    public function splitPdf(string $filePath, string $outputPath, int $chunkSize = 50): array
    {
        $outputPath = rtrim($outputPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        Log::info("[PdfService] Iniciando split PDF. Arquivo: {$filePath}, Output: {$outputPath}, ChunkSize: {$chunkSize}");

        // 1️⃣ Verifica se o arquivo existe
        if (!file_exists($filePath)) {
            Log::error("[PdfService] Arquivo não encontrado: {$filePath}");
            throw new Exception("Arquivo PDF não encontrado em: {$filePath}");
        }
        Log::info("[PdfService] Arquivo encontrado.");

        // 2️⃣ Cria diretório de saída se não existir
        if (!is_dir($outputPath)) {
            if (mkdir($outputPath, 0777, true)) {
                Log::info("[PdfService] Diretório criado: {$outputPath}");
            } else {
                Log::error("[PdfService] Falha ao criar diretório: {$outputPath}");
                throw new Exception("Não foi possível criar o diretório: {$outputPath}");
            }
        } else {
            Log::info("[PdfService] Diretório já existe: {$outputPath}");
        }

        // 3️⃣ Verifica permissão de escrita
        if (!is_writable($outputPath)) {
            Log::error("[PdfService] Diretório sem permissão de escrita: {$outputPath}");
            throw new Exception("Diretório sem permissão de escrita: {$outputPath}");
        }
        Log::info("[PdfService] Permissão de escrita OK.");

        try {
            // 4️⃣ Inicializa o parser
            $pdf = EasyPdf::parser($filePath);
            Log::info("[PdfService] Parser PDF inicializado.");

            // 5️⃣ Divide o PDF (retorna array de binários)
            $pdfChunks = $pdf->splitTo($chunkSize, $outputPath);
            Log::info("[PdfService] splitTo executado. Total de pdfs obtidos em memória: " . count($pdfChunks));

            if (empty($pdfChunks)) {
                Log::error("[PdfService] Nenhum pdf retornado.");
                throw new Exception("Nenhum PDF gerado. Verifique o arquivo de origem.");
            }

            // 6️⃣ Salva cada chunk em arquivo físico
            $pdfPaths = [];
            foreach ($pdfChunks as $index => $chunkContent) {
                $chunkFile = $outputPath . "pdf" . ($index + 1) . ".pdf";
                file_put_contents($chunkFile, $chunkContent);
                $pdfPaths[] = $chunkFile;
                Log::info("[PdfService] pdf salvo: {$chunkFile}");
            }

            Log::info("[PdfService] Split concluído com sucesso. Total de pdfs salvos: " . count($pdfPaths));
            return $pdfPaths;

        } catch (\Throwable $e) {
            Log::error("[PdfService] Erro ao dividir PDF: " . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }
}
