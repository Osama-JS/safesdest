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
        foreach ($pdfFiles as $item) {
            $path = $item['path'] ?? null;
            if (!$path || !is_file($path)) {
                continue;
            }

            try {
                $pageCount = $mpdf->SetSourceFile($path);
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

                    // Reserve top 14mm for document label header
                    $pageW = $orientation === 'L' ? 297 : 210;
                    $pageH = $orientation === 'L' ? 210 : 297;
                    $availW = $pageW - 20;
                    $availH = $pageH - 26;

                    $scale = min($availW / max(1, $size['width']), $availH / max(1, $size['height']));
                    $renderW = $size['width'] * $scale;
                    $renderH = $size['height'] * $scale;
                    $posX = 10 + (($availW - $renderW) / 2);
                    $posY = 18;

                    $label = htmlspecialchars($item['label'] ?? 'مستند PDF', ENT_QUOTES, 'UTF-8');
                    $mpdf->WriteHTML("<div style=\"text-align:center; font-family:tajawal; font-size:11px; color:#334155; border-bottom:1px solid #cbd5e1; padding-bottom:3px;\"><strong>{$label}</strong> — صفحة {$i} من {$pageCount}</div>");
                    $mpdf->UseTemplate($tplId, $posX, $posY, $renderW, $renderH);
                }
            } catch (\Throwable $e) {
                Log::warning('FPDI could not merge driver PDF, falling back to separate attachment: ' . $e->getMessage(), [
                    'path' => $path,
                ]);
                $unmerged[] = $item;
            }
        }

        return [
            'pdf'      => $mpdf->Output('', 'S'),
            'unmerged' => $unmerged,
        ];
    }

}
