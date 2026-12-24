<?php

namespace Database\Seeders;

/** Ilustrasi sederhana pengganti foto untuk data contoh. */
class DemoArt
{
    private const COLOR = ['cokelat' => '#8A5A34', 'biru' => '#3F6C9B', 'hitam' => '#2B2F38', 'putih' => '#FFFFFF', 'hijau' => '#4C7A57', 'merah' => '#B5533C', 'abu-abu' => '#8B93A1', 'kuning' => '#E0B04B'];

    public static function render(string $kind, string $color): string
    {
        $im = imagecreatetruecolor(960, 720);
        imageantialias($im, true);
        $col = function (string $hex, int $a = 0) use ($im) {
            [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');

            return imagecolorallocatealpha($im, $r, $g, $b, $a);
        };
        imagefill($im, 0, 0, $col('#ECEEF0'));
        $main = $col(self::COLOR[$color] ?? '#8B93A1');
        $dark = $col('#0F172A', 85);
        $light = $col('#FFFFFF', 70);
        $metal = $col('#C3C8D0');
        $ink = $col('#2B2F38');
        $bg = $col('#ECEEF0');
        $box = function ($x, $y, $w, $h, $r, $c) use ($im) {
            imagefilledrectangle($im, $x + $r, $y, $x + $w - $r, $y + $h, $c);
            imagefilledrectangle($im, $x, $y + $r, $x + $w, $y + $h - $r, $c);
            foreach ([[$x + $r, $y + $r], [$x + $w - $r, $y + $r], [$x + $r, $y + $h - $r], [$x + $w - $r, $y + $h - $r]] as [$a, $b]) {
                imagefilledellipse($im, $a, $b, $r * 2, $r * 2, $c);
            }
        };
        imagefilledellipse($im, 480, 610, 520, 44, $col('#0F172A', 112));
        switch ($kind) {
            case 'wallet': $box(250, 210, 460, 370, 40, $main); $box(270, 230, 420, 6, 3, $light); $box(270, 552, 420, 6, 3, $light); $box(560, 345, 170, 100, 40, $ink); imagefilledellipse($im, 605, 395, 34, 34, $metal); break;
            case 'bottle': $box(425, 110, 110, 90, 20, $ink); $box(375, 180, 210, 425, 48, $main); $box(400, 210, 16, 360, 8, $light); imagefilledpolygon($im, [430, 440, 490, 340, 550, 440], $light); break;
            case 'key': imagefilledellipse($im, 380, 300, 210, 210, $main); imagefilledellipse($im, 350, 270, 60, 60, $bg); $box(440, 345, 300, 44, 10, $metal); $box(640, 389, 30, 44, 6, $metal); $box(700, 389, 30, 34, 6, $metal); $box(280, 420, 110, 160, 30, $col('#B98A56')); break;
            case 'bag': imagesetthickness($im, 22); imagearc($im, 480, 190, 150, 150, 180, 360, $ink); $box(310, 180, 340, 420, 80, $main); $box(350, 380, 260, 180, 30, $col('#474D5A')); $box(370, 410, 220, 8, 4, $metal); break;
            case 'buds': $box(330, 300, 300, 270, 90, $main); $box(330, 400, 300, 5, 2, $dark); imagefilledellipse($im, 480, 470, 16, 16, $col('#3A5A40')); imagefilledellipse($im, 400, 210, 90, 90, $main); $box(385, 210, 30, 80, 14, $main); imagefilledellipse($im, 560, 210, 90, 90, $main); $box(545, 210, 30, 80, 14, $main); break;
            case 'umbrella': imagefilledarc($im, 480, 350, 560, 440, 180, 360, $main, IMG_ARC_PIE); $box(471, 340, 18, 230, 8, $ink); imagesetthickness($im, 18); imagearc($im, 445, 565, 72, 72, 0, 180, $ink); break;
            case 'book': $box(300, 150, 370, 450, 22, $main); $box(330, 150, 14, 450, 4, $dark); $box(400, 230, 210, 90, 12, $light); break;
            case 'watch': $box(425, 90, 110, 520, 30, $main); imagefilledellipse($im, 480, 350, 260, 260, $metal); imagefilledellipse($im, 480, 350, 214, 214, $col('#FFFFFF')); $box(476, 270, 8, 82, 3, $ink); $box(476, 346, 66, 8, 3, $ink); break;
            case 'glasses': foreach ([350, 610] as $x) { imagefilledellipse($im, $x, 370, 230, 200, $main); imagefilledellipse($im, $x, 370, 186, 156, $col('#DCE6EA')); } $box(455, 350, 50, 18, 8, $main); break;
            case 'jacket': $box(330, 180, 300, 400, 50, $main); imagefilledpolygon($im, [340, 210, 210, 470, 290, 510, 360, 360], $main); imagefilledpolygon($im, [620, 210, 750, 470, 670, 510, 600, 360], $main); imagefilledellipse($im, 480, 190, 170, 110, $dark); $box(476, 240, 8, 340, 3, $dark); break;
            case 'cap': imagefilledarc($im, 460, 420, 380, 380, 180, 360, $main, IMG_ARC_PIE); $box(440, 400, 330, 44, 22, $col('#474D5A')); break;
            case 'box': $box(260, 260, 440, 150, 36, $main); $box(260, 420, 440, 150, 36, $main); $box(240, 240, 480, 40, 18, $ink); break;
            case 'usb': $box(300, 300, 290, 150, 30, $main); $box(590, 325, 130, 100, 6, $metal); $box(630, 350, 22, 18, 2, $ink); $box(630, 385, 22, 18, 2, $ink); break;
        }
        ob_start();
        imagejpeg($im, null, 88);

        return ob_get_clean();
    }
}
