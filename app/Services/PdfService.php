<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Mpdf\Mpdf;
use Illuminate\Support\Facades\View;

class PdfService
{
    /**
     * توليد PDF من view مع البيانات
     *
     * @param string $view
     * @param array $data
     * @param string|null $filename
     * @param bool $download
     * @return \Illuminate\Http\Response
     */
    public function generate(string $view, array $data = [], ?string $filename = null, bool $download = false)
    {
        $html = View::make($view, $data)->render();

        // إعداد mPDF مع دعم الخط العربي وتحسين الأداء
        $defaultConfig = (new \Mpdf\Config\ConfigVariables())->getDefaults();
        $fontDirs = $defaultConfig['fontDir'];

        $defaultFontConfig = (new \Mpdf\Config\FontVariables())->getDefaults();
        $fontData = $defaultFontConfig['fontdata'];

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 15,
            'margin_bottom' => 15,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'fontDir' => array_merge($fontDirs, [public_path('fonts')]),
            'fontdata' => $fontData + [
                'tajawal' => [
                    'R' => 'Tajawal-Regular.ttf',
                    'B' => 'Tajawal-Bold.ttf',
                ],
            ],
            'default_font' => 'tajawal',
            'tempDir' => storage_path('app/mpdf-temp'),
            'simpleTables' => true,
            'useSubstitutions' => false,
            'packTableData' => true,
        ]);

        if (isset($data['watermark_image']) && !empty($data['watermark_image'])) {
            $mpdf->SetWatermarkImage($data['watermark_image'], 0.1, [150, 150]);
            $mpdf->showWatermarkImage = true;
        }

        $mpdf->WriteHTML($html);

        $fileName = $filename ?? 'document.pdf';

        if ($download) {
            return response($mpdf->Output($fileName, 'D'))
                ->header('Content-Type', 'application/pdf');
        }

        return response($mpdf->Output($fileName, 'I'))
            ->header('Content-Type', 'application/pdf');
    }


    public function generateRaw(string $view, array $data = []): string
    {
        $html = View::make($view, $data)->render();

        $defaultConfig = (new \Mpdf\Config\ConfigVariables())->getDefaults();
        $fontDirs = $defaultConfig['fontDir'];

        $defaultFontConfig = (new \Mpdf\Config\FontVariables())->getDefaults();
        $fontData = $defaultFontConfig['fontdata'];

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 15,
            'margin_bottom' => 15,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'fontDir' => array_merge($fontDirs, [public_path('fonts')]),
            'fontdata' => $fontData + [
                'tajawal' => [
                    'R' => 'Tajawal-Regular.ttf',
                    'B' => 'Tajawal-Bold.ttf',
                ],
            ],
            'default_font' => 'tajawal',
            'tempDir' => storage_path('app/mpdf-temp'),
            'dpi' => 300,
            'img_dpi' => 300,
        ]);

        $mpdf->WriteHTML($html);

        // 🔥 S = String (محتوى PDF)
        return $mpdf->Output('', 'S');
    }

    /**
     * توليد PDF خام بنفس إعدادات A4 القياسية لصفحة قسيمة المهمة (generate).
     */
    public function generateStandardRaw(string $view, array $data = []): string
    {
        $html = View::make($view, $data)->render();

        $defaultConfig = (new \Mpdf\Config\ConfigVariables())->getDefaults();
        $fontDirs = $defaultConfig['fontDir'];

        $defaultFontConfig = (new \Mpdf\Config\FontVariables())->getDefaults();
        $fontData = $defaultFontConfig['fontdata'];

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 15,
            'margin_bottom' => 15,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'fontDir' => array_merge($fontDirs, [public_path('fonts')]),
            'fontdata' => $fontData + [
                'tajawal' => [
                    'R' => 'Tajawal-Regular.ttf',
                    'B' => 'Tajawal-Bold.ttf',
                ],
            ],
            'default_font' => 'tajawal',
            'tempDir' => storage_path('app/mpdf-temp'),
            'simpleTables' => true,
            'useSubstitutions' => false,
            'packTableData' => true,
        ]);

        if (isset($data['watermark_image']) && !empty($data['watermark_image'])) {
            $mpdf->SetWatermarkImage($data['watermark_image'], 0.1, [150, 150]);
            $mpdf->showWatermarkImage = true;
        }

        $mpdf->WriteHTML($html);

        return $mpdf->Output('', 'S');
    }

    /**
     * توليد PDF قياسي A4 مع دمج ملفات PDF إضافية عبر FPDI المدمجة في mPDF.
     * يعيد ['pdf' => string, 'unmerged' => array] بحيث تُرفق الملفات غير القابلة للدمج (مثل PDF 1.5+) مع البريد تلقائياً.
     */
    public function generateStandardRawWithPdfs(string $view, array $data = [], array $pdfFiles = []): array
    {
        $html = View::make($view, $data)->render();

        $defaultConfig = (new \Mpdf\Config\ConfigVariables())->getDefaults();
        $fontDirs = $defaultConfig['fontDir'];

        $defaultFontConfig = (new \Mpdf\Config\FontVariables())->getDefaults();
        $fontData = $defaultFontConfig['fontdata'];

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 15,
            'margin_bottom' => 15,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'fontDir' => array_merge($fontDirs, [public_path('fonts')]),
            'fontdata' => $fontData + [
                'tajawal' => [
                    'R' => 'Tajawal-Regular.ttf',
                    'B' => 'Tajawal-Bold.ttf',
                ],
            ],
            'default_font' => 'tajawal',
            'tempDir' => storage_path('app/mpdf-temp'),
            'simpleTables' => true,
            'useSubstitutions' => false,
            'packTableData' => true,
        ]);

        if (isset($data['watermark_image']) && !empty($data['watermark_image'])) {
            $mpdf->SetWatermarkImage($data['watermark_image'], 0.1, [150, 150]);
            $mpdf->showWatermarkImage = true;
        }

        $mpdf->WriteHTML($html);

        $unmerged = [];
        $tempFilesToClean = [];
        foreach ($pdfFiles as $item) {
            $path = $item['path'] ?? null;
            if (!$path || !is_file($path)) {
                continue;
            }

            $labelText = (string) ($item['label'] ?? 'مستند PDF');
            $merged = false;

            // 1. Try direct FPDI import (fast, works for PDF <= 1.4)
            try {
                $this->importPdfIntoMpdf($mpdf, $path, $labelText);
                $merged = true;
            } catch (\Throwable $e) {
                Log::info('FPDI direct import failed, attempting PDF 1.4 normalization / rasterization: ' . $e->getMessage(), [
                    'path' => $path,
                ]);
            }

            // 2. Fallback A: Normalize PDF 1.5+ to PDF 1.4 via Ghostscript or qpdf, then import via FPDI
            if (!$merged) {
                $normalizedPath = $this->normalizePdfForFpdi($path);
                if ($normalizedPath && is_file($normalizedPath)) {
                    $tempFilesToClean[] = $normalizedPath;
                    try {
                        $this->importPdfIntoMpdf($mpdf, $normalizedPath, $labelText);
                        $merged = true;
                    } catch (\Throwable $e) {
                        Log::warning('FPDI import failed even after PDF normalization: ' . $e->getMessage(), [
                            'path' => $path,
                        ]);
                    }
                }
            }

            // 3. Fallback B: Rasterize PDF pages to PNG via Imagick or pdftoppm and embed as images
            if (!$merged) {
                $pageImages = $this->rasterizePdfToImages($path);
                if (!empty($pageImages)) {
                    $tempFilesToClean = array_merge($tempFilesToClean, $pageImages);
                    try {
                        $totalPages = count($pageImages);
                        foreach ($pageImages as $idx => $imgPath) {
                            $this->addImagePageToMpdf($mpdf, $imgPath, $labelText, $idx + 1, $totalPages);
                        }
                        $merged = true;
                    } catch (\Throwable $e) {
                        Log::warning('Rasterized PDF embedding failed: ' . $e->getMessage(), ['path' => $path]);
                    }
                }
            }

            if (!$merged) {
                Log::warning('Driver PDF could not be merged into main PDF, falling back to separate email attachment', [
                    'path' => $path,
                ]);
                $unmerged[] = $item;
            }
        }

        $output = $mpdf->Output('', 'S');

        foreach ($tempFilesToClean as $tmp) {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }

        return [
            'pdf'      => $output,
            'unmerged' => $unmerged,
        ];
    }

    protected function importPdfIntoMpdf(Mpdf $mpdf, string $path, string $labelText): void
    {
        $pageCount = $mpdf->SetSourceFile($path);
        $label = htmlspecialchars($labelText, ENT_QUOTES, 'UTF-8');

        for ($i = 1; $i <= $pageCount; $i++) {
            $tplId = $mpdf->ImportPage($i);
            $size = $mpdf->GetTemplateSize($tplId);
            $orientation = ($size['width'] > $size['height']) ? 'L' : 'P';

            $mpdf->AddPageByArray([
                'orientation'   => $orientation,
                'margin-left'   => 10,
                'margin-right'  => 10,
                'margin-top'    => 10,
                'margin-bottom' => 10,
            ]);

            $pageW = $orientation === 'L' ? 297 : 210;
            $pageH = $orientation === 'L' ? 210 : 297;
            $availW = $pageW - 20;
            $availH = $pageH - 26;

            $scale = min($availW / max(1, $size['width']), $availH / max(1, $size['height']));
            $renderW = $size['width'] * $scale;
            $renderH = $size['height'] * $scale;
            $posX = 10 + (($availW - $renderW) / 2);
            $posY = 18;

            $mpdf->WriteHTML("<div style=\"text-align:center; font-family:tajawal; font-size:11px; color:#334155; border-bottom:1px solid #cbd5e1; padding-bottom:3px;\"><strong>{$label}</strong> — صفحة {$i} من {$pageCount}</div>");
            $mpdf->UseTemplate($tplId, $posX, $posY, $renderW, $renderH);
        }
    }

    protected function addImagePageToMpdf(Mpdf $mpdf, string $imgPath, string $labelText, int $pageNum, int $totalPages): void
    {
        $info = @getimagesize($imgPath);
        $wPx = $info[0] ?? 1240;
        $hPx = $info[1] ?? 1754;
        $orientation = ($wPx > $hPx) ? 'L' : 'P';

        $mpdf->AddPageByArray([
            'orientation'   => $orientation,
            'margin-left'   => 10,
            'margin-right'  => 10,
            'margin-top'    => 10,
            'margin-bottom' => 10,
        ]);

        $pageW = $orientation === 'L' ? 297 : 210;
        $pageH = $orientation === 'L' ? 210 : 297;
        $availW = $pageW - 20;
        $availH = $pageH - 26;

        $scale = min($availW / max(1, $wPx), $availH / max(1, $hPx));
        $renderW = $wPx * $scale;
        $renderH = $hPx * $scale;
        $posX = 10 + (($availW - $renderW) / 2);
        $posY = 18;

        $label = htmlspecialchars($labelText, ENT_QUOTES, 'UTF-8');
        $mpdf->WriteHTML("<div style=\"text-align:center; font-family:tajawal; font-size:11px; color:#334155; border-bottom:1px solid #cbd5e1; padding-bottom:3px;\"><strong>{$label}</strong> — صفحة {$pageNum} من {$totalPages}</div>");
        $mpdf->Image($imgPath, $posX, $posY, $renderW, $renderH, 'png', '', true, false);
    }

    protected function normalizePdfForFpdi(string $path): ?string
    {
        if (!function_exists('exec')) {
            return null;
        }
        $tempDir = storage_path('app/mpdf-temp');
        if (!is_dir($tempDir)) {
            @mkdir($tempDir, 0775, true);
        }
        $outPath = $tempDir . DIRECTORY_SEPARATOR . 'fpdi_norm_' . uniqid('', true) . '.pdf';

        // Try Ghostscript
        $gsBins = PHP_OS_FAMILY === 'Windows' ? ['gswin64c', 'gswin32c', 'gs'] : ['gs'];
        foreach ($gsBins as $bin) {
            $cmd = escapeshellcmd($bin)
                . ' -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dPDFSETTINGS=/ebook -dNOPAUSE -dQUIET -dBATCH'
                . ' -sOutputFile=' . escapeshellarg($outPath) . ' ' . escapeshellarg($path) . ' 2>&1';
            $out = [];
            $code = 1;
            @exec($cmd, $out, $code);
            if ($code === 0 && is_file($outPath) && filesize($outPath) > 0) {
                return $outPath;
            }
        }

        // Try qpdf
        $cmdQpdf = 'qpdf --decrypt --object-streams=disable ' . escapeshellarg($path) . ' ' . escapeshellarg($outPath) . ' 2>&1';
        $out = [];
        $code = 1;
        @exec($cmdQpdf, $out, $code);
        if ($code === 0 && is_file($outPath) && filesize($outPath) > 0) {
            return $outPath;
        }

        @unlink($outPath);
        return null;
    }

    protected function rasterizePdfToImages(string $path): array
    {
        $tempDir = storage_path('app/mpdf-temp');
        if (!is_dir($tempDir)) {
            @mkdir($tempDir, 0775, true);
        }
        $prefix = $tempDir . DIRECTORY_SEPARATOR . 'pdf_page_' . uniqid('', true);
        $images = [];

        // 1. Imagick extension
        if (extension_loaded('imagick') && class_exists(\Imagick::class)) {
            try {
                $imagick = new \Imagick();
                $imagick->setResolution(150, 150);
                $imagick->readImage($path);
                foreach ($imagick as $idx => $page) {
                    $page->setImageFormat('png');
                    $page->setImageBackgroundColor('white');
                    $page = $page->mergeImageLayers(\Imagick::LAYERMETHOD_FLATTEN);
                    $imgFile = "{$prefix}_{$idx}.png";
                    $page->writeImage($imgFile);
                    if (is_file($imgFile)) {
                        $images[] = $imgFile;
                    }
                }
                $imagick->clear();
                $imagick->destroy();
                if (!empty($images)) {
                    return $images;
                }
            } catch (\Throwable $e) {
                Log::warning('Imagick PDF rasterization failed: ' . $e->getMessage());
            }
        }

        // 2. pdftoppm CLI
        if (function_exists('exec')) {
            $cmd = 'pdftoppm -png -r 150 ' . escapeshellarg($path) . ' ' . escapeshellarg($prefix) . ' 2>&1';
            $out = [];
            $code = 1;
            @exec($cmd, $out, $code);
            if ($code === 0) {
                $files = glob($prefix . '-*.png') ?: [];
                natsort($files);
                return array_values($files);
            }
        }

        return [];
    }

}
