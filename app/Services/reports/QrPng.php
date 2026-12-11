<?php

namespace App\Services\reports;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;

/** A QR code as a PNG data URI, drawn with GD so dompdf can show it. */
class QrPng
{
  public static function dataUri(string $text, int $scale = 4, int $quiet = 2): string
  {
    $matrix = Encoder::encode($text, ErrorCorrectionLevel::M(), 'UTF-8')->getMatrix();
    $n = $matrix->getWidth();
    $size = ($n + $quiet * 2) * $scale;

    $img = imagecreate($size, $size);
    $white = imagecolorallocate($img, 255, 255, 255);
    $black = imagecolorallocate($img, 17, 24, 39);
    imagefill($img, 0, 0, $white);
    for ($y = 0; $y < $n; $y++) {
      for ($x = 0; $x < $n; $x++) {
        if ($matrix->get($x, $y) === 1) {
          $px = ($x + $quiet) * $scale;
          $py = ($y + $quiet) * $scale;
          imagefilledrectangle($img, $px, $py, $px + $scale - 1, $py + $scale - 1, $black);
        }
      }
    }
    ob_start();
    imagepng($img);
    $png = ob_get_clean();
    imagedestroy($img);

    return 'data:image/png;base64,' . base64_encode($png);
  }
}
