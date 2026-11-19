<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Middleware/VerifyAiParkingApiToken.php
| Class    : App\Http\Middleware\VerifyAiParkingApiToken
| Other files that mention this class (1 of 1):
|   routes/api.php
| Public methods on this class: handle
|
|
| How to follow this file
| Class: App\Http\Middleware\VerifyAiParkingApiToken.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyAiParkingApiToken
{
    /**
     * Class: App\Http\Middleware\VerifyAiParkingApiToken.
     *
     * handle — Laravel runs this before the
     * controller.
     *
     * It either lets the request continue or stops it.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('services.ai_parking.api_token', '');

        if ($expected === '') {
            return response()->json([
                'status' => 'error',
                'code' => 'misconfigured',
                'message' => 'AI_PARKING_API_TOKEN is not configured on the server.',
            ], 503);
        }

        // Header-only — never accept token from query/body (leaks via logs/Referer).
        $provided = (string) (
            $request->header('X-AI-TOKEN')
            ?? $request->bearerToken()
            ?? ''
        );

        if (! hash_equals($expected, $provided)) {
            return response()->json([
                'status' => 'error',
                'code' => 'unauthorized',
                'message' => 'Invalid AI parking API token.',
            ], 401);
        }

        return $next($request);
    }
}
