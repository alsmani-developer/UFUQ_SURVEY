<?php

final class PdfService
{
    private const MAX_IMAGE_SIDE = 1400;

    /** @var list<string> */
    private static array $tempFiles = [];

    public static function downloadSurvey(array $row, bool $includeClient = false): never
    {
        $pdf = self::renderSurvey($row, $includeClient);
        $filename = 'ufuq-survey-' . (int) $row['id'] . '.pdf';
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: private, max-age=0, must-revalidate');
        echo $pdf;
        exit;
    }

    public static function renderSurvey(array $row, bool $includeClient = false): string
    {
        $autoload = BASE_PATH . '/vendor/autoload.php';
        if (!is_file($autoload)) {
            throw new RuntimeException(t('pdf_error'));
        }
        require_once $autoload;

        $tempDir = self::tempDir();
        self::$tempFiles = [];

        try {
            $mpdf = self::makeEngine($tempDir, (int) $row['id']);
            $html = self::buildHtml($row, $tempDir, $includeClient);
            $mpdf->WriteHTML($html);
            return $mpdf->Output('', \Mpdf\Output\Destination::STRING_RETURN);
        } finally {
            self::cleanupTempFiles();
        }
    }

    private static function makeEngine(string $tempDir, int $surveyId): \Mpdf\Mpdf
    {
        $defaultConfig = (new \Mpdf\Config\ConfigVariables())->getDefaults();
        $fontDirs = $defaultConfig['fontDir'];
        $defaultFontConfig = (new \Mpdf\Config\FontVariables())->getDefaults();
        $fontData = $defaultFontConfig['fontdata'];

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 14,
            'margin_right' => 14,
            'margin_top' => 16,
            'margin_bottom' => 18,
            'margin_header' => 8,
            'margin_footer' => 8,
            'tempDir' => $tempDir,
            'fontDir' => array_merge($fontDirs, [PUBLIC_PATH . '/assets/fonts']),
            'fontdata' => $fontData + [
                'ibmplexsansarabic' => [
                    'R' => 'IBMPlexSansArabic-Regular.ttf',
                    'B' => 'IBMPlexSansArabic-Bold.ttf',
                    'useOTL' => 0xFF,
                ],
            ],
            'default_font' => 'ibmplexsansarabic',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);

        $rtl = I18n::dir() === 'rtl';
        $mpdf->SetDirectionality($rtl ? 'rtl' : 'ltr');
        $mpdf->SetTitle('#' . $surveyId);
        $mpdf->SetAuthor(t('app_name'));
        $mpdf->SetHTMLFooter(self::footerHtml());

        return $mpdf;
    }

    private static function buildHtml(array $row, string $tempDir, bool $includeClient): string
    {
        $dir = I18n::dir();
        $lang = I18n::locale();
        $align = $dir === 'rtl' ? 'right' : 'left';
        $logo = self::fileUri(PUBLIC_PATH . '/assets/img/logo.jpg');
        $brandLogo = self::brandLogoUri($row['brand_logo'] ?? null, $tempDir);
        $brandName = place_name($row, 'brand_ar', 'brand_en');
        $regionName = place_name($row, 'region_ar', 'region_en');
        $branchName = !empty($row['branch_ar']) ? place_name($row, 'branch_ar', 'branch_en') : '—';

        $css = self::css($align);
        $html = '<html lang="' . e($lang) . '" dir="' . e($dir) . '"><head><meta charset="utf-8"><style>' . $css . '</style></head><body>';

        $html .= '<table class="hero" width="100%"><tr>';
        $html .= '<td class="hero-logo">' . ($logo ? '<img src="' . e($logo) . '" width="58" height="58">' : '') . '</td>';
        $html .= '<td class="hero-copy">';
        $html .= '<div class="eyebrow">' . e(t('app_name')) . '</div>';
        $html .= '<div class="hero-title">' . e(t('survey_title')) . '</div>';
        $html .= '<div class="hero-sub"><span dir="ltr">#' . (int) $row['id'] . '</span></div>';
        $html .= '</td></tr></table>';

        $html .= '<div class="section-title">' . e(t('visit_data')) . '</div>';
        $html .= '<table class="info" width="100%">';
        if ($includeClient) {
            $html .= '<tr>';
            $html .= self::infoCell(t('name'), (string) $row['name']);
            $html .= self::infoCell(t('phone'), (string) $row['phone'], true);
            $html .= '</tr>';
        }
        $html .= '<tr>';
        $brandValue = ($brandLogo ? '<img class="brand-logo" src="' . e($brandLogo) . '" width="22" height="22"> ' : '') . e($brandName);
        $html .= '<td class="info-cell"><div class="k">' . e(t('brand')) . '</div><div class="v">' . $brandValue . '</div></td>';
        $html .= self::infoCell(t('region'), $regionName);
        $html .= '</tr><tr>';
        $html .= self::infoCell(t('branch'), $branchName);
        $html .= self::infoCell(t('visit_date'), (string) $row['visit_date'], true);
        $html .= '</tr><tr>';
        $html .= self::infoCell(t('visit_time'), substr((string) $row['visit_time'], 0, 5), true);
        $html .= self::infoCell(t('submitted_at'), (string) $row['created_at'], true);
        $html .= '</tr></table>';

        $html .= '<div class="section-title">' . e(t('ratings_title')) . '</div>';
        $answers = $row['answers'] ?? [];
        if (!$answers) {
            $html .= '<div class="empty">—</div>';
        } else {
            $n = 1;
            foreach ($answers as $answer) {
                $text = SurveyService::formatAnswer($answer, (string) ($answer['answer_text'] ?? ''));
                $html .= '<table class="answer" width="100%"><tr>';
                $html .= '<td class="answer-num">' . $n . '</td>';
                $html .= '<td class="answer-body">';
                $html .= '<div class="q">' . e(SurveyService::localizedQuestion($answer)) . '</div>';
                $html .= '<div class="a">' . ($text !== '' ? nl2br(e($text)) : '—') . '</div>';
                $html .= '</td></tr></table>';
                $n++;
            }
        }

        $noteImages = $row['note_images'] ?? [];
        if ($noteImages) {
            $html .= '<div class="section-title">' . e(t('notes_photos_title')) . '</div>';
            $html .= self::galleryHtml($noteImages, $tempDir, false);
        }

        $invoiceImages = $row['invoice_images'] ?? [];
        if ($invoiceImages) {
            $html .= self::galleryHtml($invoiceImages, $tempDir, true, t('invoice_hint'));
        }

        $html .= '</body></html>';
        return $html;
    }

    private static function galleryHtml(array $images, string $tempDir, bool $invoice, string $heading = ''): string
    {
        $html = '<table class="gallery' . ($invoice ? ' keep-together' : '') . '" width="100%">';
        $cols = $invoice ? 1 : 2;
        if ($heading !== '') {
            $html .= '<tr><td class="gallery-heading" colspan="' . $cols . '">' . e($heading) . '</td></tr>';
        }
        $i = 0;
        foreach ($images as $img) {
            if ($i % $cols === 0) {
                $html .= '<tr>';
            }
            $prepared = self::prepareSurveyImage((string) ($img['filename'] ?? ''), $tempDir);
            $html .= '<td class="gallery-cell' . ($invoice ? ' is-invoice' : '') . '">';
            if ($prepared) {
                $html .= '<img src="' . e($prepared) . '">';
            } else {
                $html .= '<div class="missing">' . e(t('pdf_image_unavailable')) . '</div>';
            }
            $html .= '</td>';
            $i++;
            if ($i % $cols === 0) {
                $html .= '</tr>';
            }
        }
        if ($i % $cols !== 0) {
            $html .= '<td class="gallery-cell"></td></tr>';
        }
        $html .= '</table>';
        return $html;
    }

    private static function infoCell(string $label, string $value, bool $ltr = false): string
    {
        $safe = e($value);
        if ($ltr) {
            $safe = '<span dir="ltr">' . $safe . '</span>';
        }
        return '<td class="info-cell"><div class="k">' . e($label) . '</div><div class="v">' . $safe . '</div></td>';
    }

    private static function css(string $align): string
    {
        return '
            body { font-family: ibmplexsansarabic, xbriyaz, sans-serif; color: #2f2f2f; font-size: 11pt; line-height: 1.55; }
            .hero { border-bottom: 2px solid #2f2f2f; padding-bottom: 10px; margin-bottom: 16px; }
            .hero-logo { width: 70px; vertical-align: middle; }
            .hero-logo img { border-radius: 10px; }
            .hero-copy { vertical-align: middle; text-align: ' . $align . '; }
            .eyebrow { color: #6b6b6b; font-size: 9.5pt; }
            .hero-title { font-size: 16.5pt; font-weight: bold; margin-top: 2px; }
            .hero-sub { color: #6b6b6b; font-size: 10pt; margin-top: 2px; }
            .section-title { font-size: 12.5pt; font-weight: bold; margin: 16px 0 8px; padding-bottom: 4px; border-bottom: 1px solid #dcdcdc; }
            .info { border: 1px solid #ececec; background: #fafafa; margin-bottom: 6px; }
            .info-cell { width: 50%; padding: 8px 10px; vertical-align: top; border-bottom: 1px solid #ececec; }
            .k { color: #6b6b6b; font-size: 9pt; }
            .v { font-weight: bold; font-size: 11pt; margin-top: 2px; }
            .brand-logo { vertical-align: middle; }
            .answer { margin-bottom: 8px; border: 1px solid #ececec; background: #ffffff; }
            .answer-num { width: 28px; background: #2f2f2f; color: #ffffff; text-align: center; font-weight: bold; vertical-align: top; padding: 10px 0; }
            .answer-body { padding: 8px 10px; vertical-align: top; }
            .q { color: #6b6b6b; font-size: 9.5pt; }
            .a { font-size: 11.5pt; font-weight: bold; margin-top: 3px; }
            .gallery { margin-top: 4px; }
            .gallery-heading { font-size: 12.5pt; font-weight: bold; padding: 12px 5px 6px; border-bottom: 1px solid #dcdcdc; }
            .gallery-cell { width: 50%; padding: 5px; vertical-align: top; }
            .gallery-cell img { width: 100%; }
            .gallery-cell.is-invoice img { width: 78%; }
            .keep-together { page-break-inside: avoid; }
            .missing { border: 1px dashed #dcdcdc; color: #6b6b6b; padding: 18px 10px; text-align: center; font-size: 9.5pt; }
            .empty { color: #6b6b6b; }
            .footer { width: 100%; border-top: 1px solid #dcdcdc; color: #6b6b6b; font-size: 8.5pt; padding-top: 4px; }
        ';
    }

    private static function footerHtml(): string
    {
        $email = contact_email();
        $left = e(t('app_name')) . ($email !== '' ? ' · ' . e($email) : '');
        return '<table class="footer"><tr><td>' . $left . '</td><td style="text-align: ' . (I18n::dir() === 'rtl' ? 'left' : 'right') . ';">{PAGENO} / {nbpg}</td></tr></table>';
    }

    private static function brandLogoUri(?string $filename, string $tempDir): ?string
    {
        if (!$filename || !preg_match('/^[a-zA-Z0-9._-]+$/', $filename)) {
            return null;
        }
        $path = PUBLIC_PATH . '/uploads/brands/' . $filename;
        return self::prepareImage($path, $tempDir, 240);
    }

    private static function prepareSurveyImage(string $filename, string $tempDir): ?string
    {
        if ($filename === '' || !preg_match('/^[a-zA-Z0-9._-]+$/', $filename)) {
            return null;
        }
        return self::prepareImage(UploadService::dir() . '/' . $filename, $tempDir, self::MAX_IMAGE_SIDE);
    }

    private static function prepareImage(string $path, string $tempDir, int $maxSide): ?string
    {
        if (!is_file($path)) {
            return null;
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $info = @getimagesize($path);
        $width = (int) ($info[0] ?? 0);
        $height = (int) ($info[1] ?? 0);
        $isNative = in_array($ext, ['jpg', 'jpeg', 'png'], true) && $width > 0 && $height > 0;
        $needsResize = $width > $maxSide || $height > $maxSide;

        if ($isNative && !$needsResize) {
            return self::fileUri($path);
        }

        $src = self::loadGdImage($path, $ext);
        if (!$src) {
            return $isNative ? self::fileUri($path) : null;
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);
        $scale = min(1, $maxSide / max($srcW, $srcH, 1));
        $dstW = max(1, (int) round($srcW * $scale));
        $dstH = max(1, (int) round($srcH * $scale));
        $dst = imagecreatetruecolor($dstW, $dstH);
        if ($dst === false) {
            imagedestroy($src);
            return null;
        }

        $keepPng = $ext === 'png' && !$needsResize;
        if ($keepPng) {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
            imagefilledrectangle($dst, 0, 0, $dstW, $dstH, $transparent);
        } else {
            $white = imagecolorallocate($dst, 255, 255, 255);
            imagefilledrectangle($dst, 0, 0, $dstW, $dstH, $white);
        }

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);
        imagedestroy($src);

        $outExt = $keepPng ? 'png' : 'jpg';
        $out = $tempDir . '/img-' . bin2hex(random_bytes(8)) . '.' . $outExt;
        $ok = $keepPng ? imagepng($dst, $out, 6) : imagejpeg($dst, $out, 84);
        imagedestroy($dst);
        if (!$ok || !is_file($out)) {
            return null;
        }
        self::$tempFiles[] = $out;
        return self::fileUri($out);
    }

    /**
     * @return \GdImage|resource|false
     */
    private static function loadGdImage(string $path, string $ext)
    {
        return match ($ext) {
            'jpg', 'jpeg' => @imagecreatefromjpeg($path),
            'png' => @imagecreatefrompng($path),
            'webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            'gif' => @imagecreatefromgif($path),
            default => self::loadGdImageByContents($path),
        };
    }

    /**
     * @return \GdImage|resource|false
     */
    private static function loadGdImageByContents(string $path)
    {
        $data = @file_get_contents($path);
        if ($data === false || $data === '') {
            return false;
        }
        return @imagecreatefromstring($data);
    }

    private static function fileUri(string $path): ?string
    {
        if (!is_file($path)) {
            return null;
        }
        return str_replace('\\', '/', $path);
    }

    private static function tempDir(): string
    {
        $dir = BASE_PATH . '/storage/mpdf';
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            $dir = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'ufuq-mpdf';
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
        }
        return $dir;
    }

    private static function cleanupTempFiles(): void
    {
        foreach (self::$tempFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        self::$tempFiles = [];
    }
}
