<?php

namespace Webklex\PDFMerger\Test\Support;

use FPDF;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;

/**
 * Builds small PDF fixtures on the fly and inspects merged documents.
 */
final class Pdf
{
    /**
     * Create a PDF with one page per entry. Each entry is [width, height] in millimetres.
     *
     * @param array<int, array{0: float|int, 1: float|int}> $pageSizes
     */
    public static function make(array $pageSizes): string
    {
        $pdf = new FPDF('P', 'mm', 'A4');
        $pdf->SetFont('Helvetica', '', 12);

        foreach ($pageSizes as $number => $size) {
            $orientation = $size[0] > $size[1] ? 'L' : 'P';
            $pdf->AddPage($orientation, $size);
            $pdf->Cell(0, 10, 'Page ' . ($number + 1));
        }

        return $pdf->Output('S');
    }

    /**
     * Create a PDF with $pages pages of the same size.
     */
    public static function pages(int $pages, float $width = 210, float $height = 297): string
    {
        return self::make(array_fill(0, $pages, [$width, $height]));
    }

    /**
     * Return the size of every page as [width, height] in millimetres, rounded to one decimal.
     *
     * @return array<int, array{0: float, 1: float}>
     */
    public static function pageSizes(string $content): array
    {
        $reader = new Fpdi();
        $count = $reader->setSourceFile(StreamReader::createByString($content));

        $sizes = [];
        for ($i = 1; $i <= $count; $i++) {
            $size = $reader->getTemplateSize($reader->importPage($i));
            $sizes[] = [round($size['width'], 1), round($size['height'], 1)];
        }

        return $sizes;
    }
}
