<?php

namespace App\Http\Controllers;

use App\Services\TrackingService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;

class TrackingController extends Controller
{
    /** Maximum public lookups per IP + code per minute. */
    private const MAX_ATTEMPTS = 10;

    public function show(Request $request, TrackingService $tracking): Response
    {
        $submitted = $request->query('code');
        $code = $submitted !== null ? $tracking->normalize((string) $submitted) : '';
        $order = null;
        $notFound = false;
        $rateLimited = false;

        if ($code !== '') {
            // Rate-limit by IP + code so codes cannot be enumerated from one
            // address, while other customers are unaffected.
            $key = 'tracking:'.hash('sha256', $request->ip().'|'.$code);

            if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
                $rateLimited = true;
            } else {
                RateLimiter::hit($key, 60);
                $order = $tracking->findByCode($code);
                // One generic message for malformed and unknown codes alike:
                // the response never reveals whether a code exists.
                $notFound = $order === null;
            }
        }

        return response()
            ->view('tracking.show', [
                'code' => $code,
                'order' => $order,
                'notFound' => $notFound,
                'rateLimited' => $rateLimited,
            ], $rateLimited ? 429 : 200)
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private');
    }
}
