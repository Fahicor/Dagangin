<?php
declare(strict_types=1);

/**
 * Penulis PDF sederhana tanpa pustaka eksternal (tidak perlu Composer / Dompdf).
 * Mendukung teks Helvetica (WinAnsi), garis, kotak, gambar logo, dan banyak halaman A4.
 * Koordinat memakai satuan poin dengan titik asal di kiri-ATAS halaman.
 */
final class LaporanPdf
{
    public const W = 595.28;
    public const H = 841.89;

    /** Lebar glyph Helvetica reguler untuk ASCII 32..126 (per 1000 em). */
    private const W_REG = [
        278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278,
        556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556,
        1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778,
        667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556,
        333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556,
        556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584,
    ];

    /** Lebar glyph Helvetica Bold untuk ASCII 32..126. */
    private const W_BOLD = [
        278, 333, 474, 556, 556, 889, 722, 238, 333, 333, 389, 584, 278, 333, 278, 278,
        556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 333, 333, 584, 584, 584, 611,
        975, 722, 722, 722, 722, 667, 611, 778, 722, 278, 556, 722, 611, 833, 722, 778,
        667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 333, 278, 333, 584, 556,
        333, 556, 611, 556, 611, 556, 333, 611, 611, 278, 278, 556, 278, 889, 611, 611,
        611, 611, 389, 556, 333, 611, 556, 778, 556, 556, 500, 389, 280, 389, 584,
    ];

    /** @var list<string> */
    private array $pages = [];
    /** @var list<array<string, bool>> */
    private array $pageImages = [];
    /** @var array<string, array{data: string, w: int, h: int}> */
    private array $images = [];
    private int $cur = -1;

    public function addPage(): void
    {
        $this->pages[]      = '';
        $this->pageImages[] = [];
        $this->cur          = count($this->pages) - 1;
    }

    public function pageCount(): int
    {
        return count($this->pages);
    }

    public function gotoPage(int $index): void
    {
        if ($index >= 0 && $index < count($this->pages)) {
            $this->cur = $index;
        }
    }

    private static function n(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    private static function rgb(array $c): string
    {
        return self::n($c[0] / 255) . ' ' . self::n($c[1] / 255) . ' ' . self::n($c[2] / 255);
    }

    private function raw(string $op): void
    {
        if ($this->cur < 0) {
            $this->addPage();
        }
        $this->pages[$this->cur] .= $op . "\n";
    }

    /** UTF-8 -> Windows-1252 (karakter di luar kode tersebut menjadi '?'). */
    private static function enc(string $s): string
    {
        $s = str_replace(["\r", "\n", "\t"], ' ', $s);
        if (function_exists('mb_convert_encoding')) {
            $out = @mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
            if (is_string($out)) {
                return $out;
            }
        }
        if (function_exists('iconv')) {
            $out = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s);
            if (is_string($out)) {
                return $out;
            }
        }

        return preg_replace('/[^\x20-\x7E]/', '?', $s) ?? '';
    }

    public function textWidth(string $s, bool $bold = false, float $size = 9.0): float
    {
        $table = $bold ? self::W_BOLD : self::W_REG;
        $total = 0;
        foreach (str_split(self::enc($s)) as $ch) {
            $code   = ord($ch);
            $total += ($code >= 32 && $code <= 126) ? $table[$code - 32] : 556;
        }

        return $total * $size / 1000;
    }

    /** Tulis teks; $y adalah garis dasar (baseline) dari tepi atas halaman. */
    public function text(float $x, float $y, string $s, bool $bold = false, float $size = 9.0, array $color = [16, 41, 63]): void
    {
        if ($s === '') {
            return;
        }
        $esc = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], self::enc($s));
        $this->raw(sprintf(
            '%s rg BT /%s %s Tf %s %s Td (%s) Tj ET',
            self::rgb($color),
            $bold ? 'F2' : 'F1',
            self::n($size),
            self::n($x),
            self::n(self::H - $y),
            $esc
        ));
    }

    public function textRight(float $xRight, float $y, string $s, bool $bold = false, float $size = 9.0, array $color = [16, 41, 63]): void
    {
        $this->text($xRight - $this->textWidth($s, $bold, $size), $y, $s, $bold, $size, $color);
    }

    public function textCenter(float $xCenter, float $y, string $s, bool $bold = false, float $size = 9.0, array $color = [16, 41, 63]): void
    {
        $this->text($xCenter - $this->textWidth($s, $bold, $size) / 2, $y, $s, $bold, $size, $color);
    }

    public function rect(float $x, float $y, float $w, float $h, ?array $fill, ?array $stroke = null, float $lineWidth = 0.5): void
    {
        $op = self::n($x) . ' ' . self::n(self::H - $y - $h) . ' ' . self::n($w) . ' ' . self::n($h) . ' re';
        if ($fill !== null && $stroke !== null) {
            $this->raw(self::rgb($fill) . ' rg ' . self::rgb($stroke) . ' RG ' . self::n($lineWidth) . ' w ' . $op . ' B');
        } elseif ($fill !== null) {
            $this->raw(self::rgb($fill) . ' rg ' . $op . ' f');
        } elseif ($stroke !== null) {
            $this->raw(self::rgb($stroke) . ' RG ' . self::n($lineWidth) . ' w ' . $op . ' S');
        }
    }

    public function line(float $x1, float $y1, float $x2, float $y2, array $color = [215, 225, 219], float $lineWidth = 0.5): void
    {
        $this->raw(sprintf(
            '%s RG %s w %s %s m %s %s l S',
            self::rgb($color),
            self::n($lineWidth),
            self::n($x1),
            self::n(self::H - $y1),
            self::n($x2),
            self::n(self::H - $y2)
        ));
    }

    /** Pecah teks menjadi baris-baris yang muat dalam lebar $maxW. */
    public function wrap(string $s, float $maxW, bool $bold = false, float $size = 9.0): array
    {
        $s = trim(preg_replace('/\s+/u', ' ', $s) ?? '');
        if ($s === '') {
            return [''];
        }

        $lines = [];
        $cur   = '';
        foreach (explode(' ', $s) as $word) {
            $try = $cur === '' ? $word : $cur . ' ' . $word;
            if ($this->textWidth($try, $bold, $size) <= $maxW) {
                $cur = $try;
                continue;
            }
            if ($cur !== '') {
                $lines[] = $cur;
                $cur     = '';
            }
            while ($word !== '' && $this->textWidth($word, $bold, $size) > $maxW) {
                $cut = mb_strlen($word);
                while ($cut > 1 && $this->textWidth(mb_substr($word, 0, $cut), $bold, $size) > $maxW) {
                    $cut--;
                }
                $lines[] = mb_substr($word, 0, $cut);
                $word    = mb_substr($word, $cut);
            }
            $cur = $word;
        }
        if ($cur !== '') {
            $lines[] = $cur;
        }

        return $lines !== [] ? $lines : [''];
    }

    /**
     * Muat gambar (PNG/JPEG/GIF/WebP) sebagai JPEG berlatar putih agar ringan dan aman.
     * Mengembalikan false bila berkas tidak ada / tidak bisa dibaca (logo dilewati tanpa galat).
     */
    public function loadImage(string $name, string $path, int $maxPx = 300): bool
    {
        if (!is_file($path) || !is_readable($path)) {
            return false;
        }
        $bytes = @file_get_contents($path);
        if (!is_string($bytes) || $bytes === '') {
            return false;
        }

        if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
            $src = @imagecreatefromstring($bytes);
            if ($src !== false) {
                $w     = imagesx($src);
                $h     = imagesy($src);
                $scale = min(1.0, $maxPx / max(1, max($w, $h)));
                $nw    = max(1, (int) round($w * $scale));
                $nh    = max(1, (int) round($h * $scale));
                $dst   = imagecreatetruecolor($nw, $nh);
                imagefill($dst, 0, 0, (int) imagecolorallocate($dst, 255, 255, 255));
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
                ob_start();
                imagejpeg($dst, null, 88);
                $jpeg = (string) ob_get_clean();
                imagedestroy($src);
                imagedestroy($dst);
                if ($jpeg !== '') {
                    $this->images[$name] = ['data' => $jpeg, 'w' => $nw, 'h' => $nh];

                    return true;
                }
            }
        }

        // Tanpa ekstensi GD: hanya JPEG RGB asli yang bisa disisipkan langsung.
        $info = @getimagesizefromstring($bytes);
        if (is_array($info) && ($info[2] ?? 0) === IMAGETYPE_JPEG && (int) ($info['channels'] ?? 3) === 3) {
            $this->images[$name] = ['data' => $bytes, 'w' => (int) $info[0], 'h' => (int) $info[1]];

            return true;
        }

        return false;
    }

    public function image(string $name, float $x, float $y, float $w, float $h): void
    {
        if (!isset($this->images[$name])) {
            return;
        }
        $this->pageImages[$this->cur][$name] = true;
        $this->raw(sprintf('q %s 0 0 %s %s %s cm /%s Do Q', self::n($w), self::n($h), self::n($x), self::n(self::H - $y - $h), $name));
    }

    /** Hasilkan byte PDF utuh. */
    public function output(): string
    {
        if ($this->pages === []) {
            $this->addPage();
        }

        $objs    = [];
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $n      = 4;
        $imgIds = [];
        foreach ($this->images as $name => $img) {
            $n++;
            $imgIds[$name] = $n;
            $objs[$n]      = '<< /Type /XObject /Subtype /Image /Width ' . $img['w'] . ' /Height ' . $img['h']
                . ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' . strlen($img['data'])
                . " >>\nstream\n" . $img['data'] . "\nendstream";
        }

        $kids = [];
        foreach ($this->pages as $i => $content) {
            $zip    = function_exists('gzcompress') ? gzcompress($content, 6) : false;
            $filter = $zip !== false ? ' /Filter /FlateDecode' : '';
            $stream = $zip !== false ? $zip : $content;

            $n++;
            $contentId = $n;
            $objs[$n]  = '<< /Length ' . strlen($stream) . $filter . " >>\nstream\n" . $stream . "\nendstream";

            $xobjects = '';
            foreach (array_keys($this->pageImages[$i]) as $name) {
                $xobjects .= '/' . $name . ' ' . $imgIds[$name] . ' 0 R ';
            }

            $n++;
            $objs[$n] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . self::n(self::W) . ' ' . self::n(self::H) . ']'
                . ' /Resources << /Font << /F1 3 0 R /F2 4 0 R >> /XObject << ' . $xobjects . '>> >>'
                . ' /Contents ' . $contentId . ' 0 R >>';
            $kids[] = $n . ' 0 R';
        }
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
        ksort($objs);

        $out     = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objs as $id => $body) {
            $offsets[$id] = strlen($out);
            $out         .= $id . " 0 obj\n" . $body . "\nendobj\n";
        }

        $xref = strlen($out);
        $out .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $out .= sprintf("%010d 00000 n \n", $offset);
        }
        $out .= "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF";

        return $out;
    }
}
