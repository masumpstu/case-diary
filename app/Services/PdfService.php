<?php

namespace App\Services;

use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Symfony\Component\HttpFoundation\Response;

class PdfService
{
    public function make(string $html, string $orientation = 'P', string $format = 'A4'): Mpdf
    {
        $fontDirs = (new ConfigVariables)->getDefaults()['fontDir'];
        $fontData = (new FontVariables)->getDefaults()['fontdata'];
        $tmp = storage_path('app/mpdf');
        if (! is_dir($tmp)) {
            @mkdir($tmp, 0775, true);
        }
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => $format,
            'orientation' => $orientation,
            'tempDir' => $tmp,
            // GNU FreeSerif ships with mPDF and carries full Bangla shaping (OTL) that mPDF supports.
            'fontDir' => $fontDirs,
            'fontdata' => $fontData,
            'default_font' => 'freeserif',
            'margin_left' => 14,
            'margin_right' => 14,
            'margin_top' => 14,
            'margin_bottom' => 14,
        ]);
        $mpdf->autoScriptToLang = true;
        $mpdf->autoLangToFont = false;
        $mpdf->WriteHTML($html);

        return $mpdf;
    }

    public function download(string $html, string $filename, string $orientation = 'P'): Response
    {
        $content = $this->make($html, $orientation)->Output('', 'S');

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    public function view(string $view, array $data, string $filename, string $orientation = 'P'): Response
    {
        return $this->download(view($view, $data + ['pdf' => true])->render(), $filename, $orientation);
    }
}
