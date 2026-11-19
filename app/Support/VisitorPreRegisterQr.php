<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Support/VisitorPreRegisterQr.php
| Class    : App\Support\VisitorPreRegisterQr
| Other files that mention this class (2 of 2):
|   app/Http/Controllers/VisitorController.php
|   app/Http/Controllers/VisitorPreRegistrationController.php
|
|
| How to follow this file
| Class: App\Support\VisitorPreRegisterQr.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class VisitorPreRegisterQr
{
    /**
     * Class: App\Support\VisitorPreRegisterQr.
     *
     * preRegisterUrl — Pre Register Url.
     */
    public static function preRegisterUrl(): string
    {
        return VisitorPreRegister::preRegisterUrl();
    }

    /**
     * Class: App\Support\VisitorPreRegisterQr.
     *
     * svg — Svg.
     *
     * Used by: VisitorController.php, VisitorPreRegistrationController.php.
     */
    public static function svg(string $url, int $size = 240): string
    {
        $writer = new Writer(new ImageRenderer(
            new RendererStyle($size, 1),
            new SvgImageBackEnd
        ));

        return $writer->writeString($url);
    }
}
