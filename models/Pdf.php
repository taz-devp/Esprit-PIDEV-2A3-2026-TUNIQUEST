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
    private array $images = [];   // nom => données JPEG
    private const MARGIN = 40;

    public function __construct(private string $title, bool $landscape = false, private bool $heading = true) {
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
        $this->space($size + 50);
        $top = $this->y - 30;
        $this->qrAt($matrix, ($this->width - $size) / 2, $top, $size);
        $this->y = $top - $size - 20;
    }

    private function qrAt(array $matrix, float $left, float $top, float $size): void {
        $cell = $size / count($matrix);
        foreach ($matrix as $row => $cols) {
            foreach ($cols as $col => $dark) {
                if ($dark) {
                    $this->buffer .= sprintf("%.3F %.3F %.3F %.3F re\n", $left + $col * $cell, $top - ($row + 1) * $cell, $cell, $cell);
                }
            }
        }
        $this->buffer .= "0 g f\n";
    }

    /** Réservation d'événement : une page avec photo, informations et QR code. */
    public function ticket(string $title, string $photo, string $logo, array $infos, array $qr, string $note): void {
        $w = $this->width;
        $this->box(0, 0, $w, $this->height, '0.965 0.957 0.945');
        $this->box(0, 582, $w, 260, '0.07 0.23 0.32');
        $this->banner($photo, $logo, 0, 582, $w, 260);
        $y = 650;
        $lines = explode("\n", wordwrap($this->encode($title), 32, "\n", true));
        foreach (array_reverse(array_slice($lines, 0, 2)) as $i => $line) {
            $this->write(40, $y + $i * 34, $line, 28, true, '1 1 1');
        }
        $this->write(40, 618, $this->encode($infos['Lieu']), 13, false, '1 1 1');
        $this->box(0, 576, $w, 6, '0.91 0.44 0.04');

        $this->box(40, 90, $w - 80, 456, '1 1 1');
        $y = 510;
        foreach ($infos as $label => $value) {
            if ($label === 'Événement' || $label === 'Lieu') {   // déjà dans le bandeau
                continue;
            }
            $this->write(64, $y, $this->encode($label), 9, false, '0.4 0.44 0.5');
            foreach (array_slice(explode("\n", wordwrap($this->encode((string)$value), 32, "\n", true)), 0, 2) as $n => $part) {
                $this->write(64, $y - 17 - $n * 15, $part, 13, true, '0.13 0.15 0.18');
                $y -= $n * 15;
            }
            $y -= 52;
        }
        $this->buffer .= sprintf("0.8 G [4 4] 0 d 318 110 m 318 526 l S [] 0 d 0 G\n");
        $this->qrAt($qr, 340, 480, 190);
        $this->write(340, 262, $this->encode($infos['Réservation']), 15, true, '0.13 0.15 0.18');
        foreach (explode("\n", wordwrap($this->encode($note), 36, "\n", true)) as $n => $part) {
            $this->write(340, 238 - $n * 15, $part, 10, false, '0.4 0.44 0.5');
        }
        $this->write(40, 56, $this->encode('TuniQuest · généré le ' . date('d/m/Y H:i')), 9, false, '0.4 0.44 0.5');
    }

    private function box(float $x, float $y, float $w, float $h, string $rgb): void {
        $this->buffer .= sprintf("%s rg %.2F %.2F %.2F %.2F re f 0 g\n", $rgb, $x, $y, $w, $h);
    }

    /** Photo recadrée et assombrie, avec le logo en haut à gauche. */
    private function banner(string $photo, string $logo, float $x, float $y, float $w, float $h): void {
        $src = $this->openImage($photo);
        if (!$src) {
            return;   // sans l'extension GD, le bandeau uni suffit
        }
        [$iw, $ih] = [imagesx($src), imagesy($src)];
        [$tw, $th] = [(int)($w * 2), (int)($h * 2)];
        $cw = (int)min($iw, $ih * $w / $h);
        $ch = (int)min($ih, $iw * $h / $w);
        $img = imagecreatetruecolor($tw, $th);
        imagecopyresampled($img, $src, 0, 0, intdiv($iw - $cw, 2), intdiv($ih - $ch, 2), $tw, $th, $cw, $ch);
        for ($row = 0; $row < $th; $row++) {   // plus sombre en bas, sous le titre
            $alpha = (int)(80 - 58 * $row / $th);
            imageline($img, 0, $row, $tw, $row, imagecolorallocatealpha($img, 8, 26, 38, $alpha));
        }
        if ($mark = $this->openImage($logo)) {
            $mh = 150;
            $mw = (int)(imagesx($mark) * $mh / imagesy($mark));
            imagecopyresampled($img, $mark, 74, 44, 0, 0, $mw, $mh, imagesx($mark), imagesy($mark));
        }
        ob_start();
        imagejpeg($img, null, 84);
        $name = 'Im' . (count($this->images) + 1);
        $this->images[$name] = ['data' => (string)ob_get_clean(), 'w' => $tw, 'h' => $th];
        $this->buffer .= sprintf("q %.2F 0 0 %.2F %.2F %.2F cm /%s Do Q\n", $w, $h, $x, $y, $name);
    }

    private function openImage(string $file): ?GdImage {
        if (!function_exists('imagecreatefromstring') || !is_file($file)) {
            return null;
        }
        return @imagecreatefromstring((string)file_get_contents($file)) ?: null;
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
        $first = 5 + 2 * $count;
        $xobjects = '';
        foreach (array_keys($this->images) as $k => $name) {
            $img = $this->images[$name];
            $xobjects .= "/$name " . ($first + $k) . ' 0 R ';
            $objects[$first + $k] = "<< /Type /XObject /Subtype /Image /Width {$img['w']} /Height {$img['h']} /ColorSpace /DeviceRGB"
                . ' /BitsPerComponent 8 /Filter /DCTDecode /Length ' . strlen($img['data']) . " >>\nstream\n" . $img['data'] . "\nendstream";
        }
        foreach ($this->pages as $i => $content) {
            $page = 5 + $i * 2;
            $kids[] = "$page 0 R";
            $footer = sprintf("BT /F1 8 Tf %.2F 20 Td (Page %d / %d) Tj ET\n", $this->width - self::MARGIN - 50, $i + 1, $count);
            $content .= $footer;
            $objects[$page] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {$this->width} {$this->height}]"
                . " /Resources << /Font << /F1 3 0 R /F2 4 0 R >> /XObject << $xobjects>> >> /Contents " . ($page + 1) . " 0 R >>";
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
        if (!$this->heading) {
            return;
        }
        $this->write(self::MARGIN, $this->y - 8, $this->encode('TUNIQUEST - ' . $this->title), 15, true);
        $this->write(self::MARGIN, $this->y - 24, $this->encode('Généré le ' . date('d/m/Y H:i')), 8, false);
        $this->y -= 40;
    }

    private function space(float $needed): void {
        if ($this->y - $needed < self::MARGIN) {
            $this->newPage();
        }
    }

    private function write(float $x, float $y, string $encoded, int $size, bool $bold, string $rgb = '0 0 0'): void {
        $safe = str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $encoded);
        $this->buffer .= sprintf("%s rg BT /F%d %d Tf %.2F %.2F Td (%s) Tj ET 0 g\n", $rgb, $bold ? 2 : 1, $size, $x, $y, $safe);
    }

    private function encode(string $utf8): string {
        return (string)iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', tq_t($utf8));   // PDF dans la langue du site
    }
}
