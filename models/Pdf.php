<?php
/**
 * Petit generateur PDF (A4, police Helvetica), sans librairie externe.
 * Usage : $pdf = new Pdf('Titre'); $pdf->table([...]); $pdf->download('fichier.pdf');
 */
class Pdf {
    private array $pages = [];
    private string $buffer = '';
    private float $y = 0;
    private float $width;
    private float $height;
    private const MARGIN = 40;

    public function __construct(private string $title, bool $landscape = false) {
        [$this->width, $this->height] = $landscape ? [842, 595] : [595, 842];
        $this->newPage();
    }

    /** Paragraphe simple. */
    public function line(string $text, int $size = 11, bool $bold = false): void {
        $this->space($size + 10);
        $this->write(self::MARGIN, $this->y - $size - 4, $this->encode($text), $size, $bold);
        $this->y -= $size + 10;
    }

    /** Tableau : $widths en points, les textes longs passent a la ligne. */
    public function table(array $widths, array $rows, array $header = []): void {
        if ($header) {
            $this->row($widths, $header, true);
        }
        foreach ($rows as $row) {
            $this->row($widths, $row, false, $header);
        }
    }

    private function row(array $widths, array $cells, bool $bold, array $header = []): void {
        $lines = [];
        foreach (array_values($cells) as $i => $cell) {
            $max = max(1, (int)floor(($widths[$i] - 8) / 5.0));   // ~5 pt par caractere en taille 9
            $lines[$i] = explode("\n", wordwrap($this->encode((string)$cell), $max, "\n", true));
        }
        $h = max(array_map('count', $lines)) * 12 + 6;
        if ($this->y - $h < self::MARGIN) {
            $this->newPage();
            if ($header) {
                $this->row($widths, $header, true);
            }
        }
        $x = self::MARGIN;
        if ($bold) {
            $this->buffer .= sprintf("0.90 g %.2F %.2F %.2F %.2F re f 0 g\n", $x, $this->y - $h, array_sum($widths), $h);
        }
        foreach ($lines as $i => $cellLines) {
            foreach ($cellLines as $n => $text) {
                $this->write($x + 4, $this->y - 12 - $n * 12, $text, 9, $bold);
            }
            $x += $widths[$i];
        }
        $this->y -= $h;
        $this->buffer .= sprintf("0.8 G %.2F %.2F m %.2F %.2F l S 0 G\n", self::MARGIN, $this->y, $x, $this->y);
    }

    /** QR code centre, dessine en carres noirs. $matrix : true = case noire. */
    public function qr(array $matrix, float $size): void {
        $cell = $size / count($matrix);
        $this->space($size + 50);
        $left = ($this->width - $size) / 2;
        $top = $this->y - 30;
        foreach ($matrix as $row => $cols) {
            foreach ($cols as $col => $dark) {
                if ($dark) {
                    $this->buffer .= sprintf("%.3F %.3F %.3F %.3F re\n", $left + $col * $cell, $top - ($row + 1) * $cell, $cell, $cell);
                }
            }
        }
        $this->buffer .= "0 g f\n";
        $this->y = $top - $size - 20;
    }

    public function output(): string {
        $this->pages[] = $this->buffer;
        $count = count($this->pages);
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];
        $kids = [];
        foreach ($this->pages as $i => $content) {
            $page = 5 + $i * 2;
            $kids[] = "$page 0 R";
            $footer = sprintf("BT /F1 8 Tf %.2F 20 Td (Page %d / %d) Tj ET\n", $this->width - self::MARGIN - 50, $i + 1, $count);
            $content .= $footer;
            $objects[$page] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {$this->width} {$this->height}]"
                . " /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents " . ($page + 1) . " 0 R >>";
            $objects[$page + 1] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "endstream";
        }
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . "] /Count $count >>";
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $n => $body) {
            $offsets[$n] = strlen($pdf);
            $pdf .= "$n 0 obj\n$body\nendobj\n";
        }
        $xref = strlen($pdf);
        $size = count($objects) + 1;
        $pdf .= "xref\n0 $size\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        return $pdf . "trailer\n<< /Size $size /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
    }

    public function download(string $filename): never {
        $data = $this->output();
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($data));
        echo $data;
        exit;
    }

    private function newPage(): void {
        if ($this->buffer !== '') {
            $this->pages[] = $this->buffer;
        }
        $this->buffer = '';
        $this->y = $this->height - self::MARGIN;
        $this->write(self::MARGIN, $this->y - 8, $this->encode('TUNIQUEST - ' . $this->title), 15, true);
        $this->write(self::MARGIN, $this->y - 24, $this->encode('Généré le ' . date('d/m/Y H:i')), 8, false);
        $this->y -= 40;
    }

    private function space(float $needed): void {
        if ($this->y - $needed < self::MARGIN) {
            $this->newPage();
        }
    }

    private function write(float $x, float $y, string $encoded, int $size, bool $bold): void {
        $safe = str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $encoded);
        $this->buffer .= sprintf("BT /F%d %d Tf %.2F %.2F Td (%s) Tj ET\n", $bold ? 2 : 1, $size, $x, $y, $safe);
    }

    private function encode(string $utf8): string {
        return (string)iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $utf8);
    }
}
