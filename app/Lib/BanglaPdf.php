<?php

namespace App\Lib;

use Barryvdh\DomPDF\PDF as DomPdfWrapper;
use Mccarlosen\LaravelMpdf\LaravelMpdf;

/**
 * UX-04: dompdf cannot shape Bengali. DejaVu Sans has no Bengali glyphs at all (every letter is a
 * box) and dompdf with SolaimanLipi draws the letters unshaped (conjuncts and vowel signs broken).
 * mPDF shapes it correctly with the same SolaimanLipi file (config/pdf.php).
 *
 * This is bound over `dompdf.wrapper` (AppServiceProvider), so every `Pdf::loadView()` in the app
 * goes through it with no caller edited. A document with NO Bengali character is rendered by
 * dompdf exactly as before; one with Bengali is rendered by mPDF. If mPDF fails, dompdf's
 * output is returned instead, so this can never be worse than what it replaced.
 */
class BanglaPdf extends DomPdfWrapper
{
    public const FONT = 'solaimanlipi';

    protected string $sourceHtml = '';
    protected string $paperName = 'a4';
    protected string $orientation = 'portrait';
    public ?string $engineUsed = null;

    public static function hasBengali(string $text): bool
    {
        // The Bengali block, minus the two currency signs (U+09F2, U+09F3 taka): those are money
        // symbols, not a reason to change engine for an otherwise English page.
        return preg_match('/[\x{0980}-\x{09F1}\x{09F4}-\x{09FF}]/u', $text) === 1;
    }

    public function loadHTML(string $string, ?string $encoding = null): self
    {
        $this->sourceHtml = $string;
        return parent::loadHTML($string, $encoding);
    }

    public function setPaper($paper, $orientation = 'portrait'): self
    {
        $this->paperName = is_string($paper) ? strtolower($paper) : $paper;
        $this->orientation = $orientation;
        // dompdf's own setPaper is reached through __call, which would find THIS method again.
        $this->dompdf->setPaper($paper, $orientation);
        $this->rendered = false;
        return $this;
    }

    public function output(array $options = []): string
    {
        $this->engineUsed = 'dompdf';

        if (! self::hasBengali($this->sourceHtml)) {
            return parent::output($options);
        }

        try {
            $pdf = $this->mpdfOutput();
            $this->engineUsed = 'mpdf';
            return $pdf;
        } catch (\Throwable $e) {
            report($e);
            return parent::output($options);
        }
    }

    protected function mpdfOutput(): string
    {
        $paper = $this->paperName;
        if (is_array($paper)) {
            // dompdf takes points [x0, y0, x1, y1]; mPDF takes millimetres [w, h].
            $format = [round(($paper[2] - $paper[0]) * 25.4 / 72, 1), round(($paper[3] - $paper[1]) * 25.4 / 72, 1)];
        } else {
            $format = strtoupper($paper) . ($this->orientation === 'landscape' ? '-L' : '');
        }

        $font = self::FONT;
        $html = preg_replace('/font-family\s*:[^;}]*/i', 'font-family: ' . $font, $this->sourceHtml);
        $css = "<style>body, table, th, td, div, span, p, h1, h2, h3, h4, h5, h6 { font-family: {$font}; }</style>";
        $html = stripos($html, '</head>') !== false
            ? preg_replace('~</head>~i', $css . '</head>', $html, 1)
            : $css . $html;

        // A long list is one big table; mPDF's regex parser needs room for it.
        @ini_set('pcre.backtrack_limit', '5000000');

        $pdf = new LaravelMpdf(['format' => $format, 'margin_left' => 8, 'margin_right' => 8, 'margin_top' => 8, 'margin_bottom' => 8]);
        // SolaimanLipi has no em dash, arrows or the like (the list footer's "—" drew as a box):
        // let mPDF take such a glyph from DejaVu Sans instead of printing a missing-glyph box.
        $pdf->getMpdf()->useSubstitutions = true;
        $pdf->getMpdf()->backupSubsFont = ['dejavusans'];
        $pdf->getMpdf()->WriteHTML($html);

        return $pdf->output();
    }
}
