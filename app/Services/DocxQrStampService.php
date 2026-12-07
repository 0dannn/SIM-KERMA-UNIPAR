<?php

namespace App\Services;

class DocxQrStampService
{
    /**
     * Hasilkan gambar PNG QR Code dengan badge verifikasi resmi SIMKERMA UNIPAR.
     */
    public function generateQrCodePng(string $verifyUrl, int $size = 300, ?string $regId = null): string
    {
        $qr = new QRCode($verifyUrl, [
            's' => 'qrm', // Error correction level Medium (15%)
            'sf' => 6,    // Scale factor
        ]);

        $sourceImg = $qr->render_image();
        $srcW = imagesx($sourceImg);
        $srcH = imagesy($sourceImg);

        $canvasW = $size;
        $canvasH = (int) ($size * 1.15); // Ruang bawah untuk teks identitas verifikasi resmi
        $targetImg = imagecreatetruecolor($canvasW, $canvasH);

        $white = imagecolorallocate($targetImg, 255, 255, 255);
        $blue = imagecolorallocate($targetImg, 81, 86, 190);
        $black = imagecolorallocate($targetImg, 30, 41, 59);
        $gray = imagecolorallocate($targetImg, 100, 116, 139);
        $border = imagecolorallocate($targetImg, 203, 213, 225);

        // Latar belakang putih dan bingkai tipis rapi
        imagefilledrectangle($targetImg, 0, 0, $canvasW, $canvasH, $white);
        imagerectangle($targetImg, 0, 0, $canvasW - 1, $canvasH - 1, $border);

        // Resample QR Code di bagian atas
        $qrSize = (int) ($canvasW * 0.88);
        $qrX = (int) (($canvasW - $qrSize) / 2);
        $qrY = 8;
        imagecopyresampled($targetImg, $sourceImg, $qrX, $qrY, 0, 0, $qrSize, $qrSize, $srcW, $srcH);
        imagedestroy($sourceImg);

        // Teks identitas resmi UNIPAR di bawah QR Code
        $textTitle = "SIMKERMA UNIPAR";
        $x1 = (int) (($canvasW - (imagefontwidth(3) * strlen($textTitle))) / 2);
        imagestring($targetImg, 3, $x1, $qrY + $qrSize + 4, $textTitle, $blue);

        $textSub = "VERIFIKASI SAH DOKUMEN";
        $x2 = (int) (($canvasW - (imagefontwidth(2) * strlen($textSub))) / 2);
        imagestring($targetImg, 2, $x2, $qrY + $qrSize + 20, $textSub, $black);

        if ($regId) {
            $x3 = (int) (($canvasW - (imagefontwidth(1) * strlen($regId))) / 2);
            imagestring($targetImg, 1, $x3, $qrY + $qrSize + 34, $regId, $gray);
        }

        // Tangkap buffer PNG
        ob_start();
        imagepng($targetImg, null, 9);
        $pngData = ob_get_clean();
        imagedestroy($targetImg);

        return $pngData;
    }
}
