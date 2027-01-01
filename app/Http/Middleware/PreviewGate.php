<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
/**
 * Access gate for the temporary protected development preview (development only).
 * Enabled only via local .env values; never enabled with committed credentials.
 */
class PreviewGate
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = null;
        if (filter_var(env('PREVIEW_GATE_ENABLED', false), FILTER_VALIDATE_BOOLEAN)) {
            $user = (string) env('PREVIEW_GATE_USERNAME', '');
            $pass = (string) env('PREVIEW_GATE_PASSWORD', '');
            $ok = $user !== '' && $pass !== ''
                && hash_equals($user, (string) $request->getUser())
                && hash_equals($pass, (string) $request->getPassword());
            if (! $ok) {
                return response('Preview protected.', 401, [
                    'WWW-Authenticate' => 'Basic realm="Khayati preview", charset="UTF-8"',
                    'X-Robots-Tag' => 'noindex, nofollow',
                ]);
            }
        }
        $response = $next($request);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        return $response;
    }
}
