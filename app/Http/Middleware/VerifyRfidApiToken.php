<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Middleware/VerifyRfidApiToken.php
| Class    : App\Http\Middleware\VerifyRfidApiToken
| Other files that mention this class (1 of 1):
|   routes/api.php
| Public methods on this class: handle
|
|
| How to follow this file
| Class: App\Http\Middleware\VerifyRfidApiToken.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyRfidApiToken
{
    /**
     * Class: App\Http\Middleware\VerifyRfidApiToken.
     *
     * handle — Laravel runs this before the
     * controller.
     *
     * It either lets the request continue or stops it.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('services.rfid.api_token', '');

        if ($expected === '') {
            return response()->json([
                'status' => 'Access Denied',
                'code' => 'misconfigured',
                'granted' => false,
                'message' => 'RFID_API_TOKEN is not configured on the server.',
            ], 503);
        }

        // Header-only — never accept token from query/body (leaks via logs/Referer).
        $provided = (string) (
            $request->header('X-RFID-TOKEN')
            ?? $request->bearerToken()
            ?? ''
        );

        if (! hash_equals($expected, $provided)) {
            return response()->json([
                'status' => 'Access Denied',
                'code' => 'unauthorized',
                'granted' => false,
                'message' => 'Invalid RFID API token.',
            ], 401);
        }

        return $next($request);
    }
}
