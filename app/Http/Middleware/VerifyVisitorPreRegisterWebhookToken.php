<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Middleware/VerifyVisitorPreRegisterWebhookToken.php
| Class    : App\Http\Middleware\VerifyVisitorPreRegisterWebhookToken
| Other project classes used by this file:
|   App\Support\VisitorPreRegister  →  app/Support/VisitorPreRegister.php
| Other files that mention this class (1 of 1):
|   routes/api.php
| Public methods on this class: handle
|
|
| How to follow this file
| Class: App\Http\Middleware\VerifyVisitorPreRegisterWebhookToken.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Middleware;

use App\Support\VisitorPreRegister;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyVisitorPreRegisterWebhookToken
{
    /**
     * Class: App\Http\Middleware\VerifyVisitorPreRegisterWebhookToken.
     *
     * handle — Laravel runs this before the controller.
     * before the controller.
     *
     * It either lets the request continue or stops it.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Google Apps Script often omits Accept: application/json; without this,
        // validation failures redirect (302) instead of returning a JSON 422.
        $request->headers->set('Accept', 'application/json');

        $expected = VisitorPreRegister::webhookToken();

        if ($expected === '') {
            return response()->json([
                'ok' => false,
                'message' => 'VISITOR_PRE_REGISTER_WEBHOOK_TOKEN is not configured on the server.',
            ], 503);
        }

        $provided = (string) (
            $request->header('X-VISITOR-PRE-REGISTER-TOKEN')
            ?? $request->bearerToken()
            ?? ''
        );

        if (! hash_equals($expected, $provided)) {
            return response()->json([
                'ok' => false,
                'message' => 'Invalid visitor pre-register webhook token.',
            ], 401);
        }

        return $next($request);
    }
}
