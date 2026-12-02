<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            if (app()->bound('sentry')) {
                app('sentry')->captureException($e);
            }
        });

        // External systems on /api/integration/* always get the JSON error envelope,
        // whatever Accept header they send (404s, 429s and 500s included).
        $this->renderable(function (Throwable $e, $request) {
            if ($request->is('api/integration/*')) {
                return IntegrationApiExceptionRenderer::render($e);
            }
        });
    }

    /**
     * Render a styled Inertia error page for SPA (Inertia) requests only.
     * Classic Blade pages keep Laravel's default error handling untouched.
     */
    public function render($request, Throwable $e)
    {
        $response = parent::render($request, $e);

        if ($request->header('X-Inertia') && in_array($response->getStatusCode(), [403, 404, 419, 500, 503], true)) {
            return Inertia::render('system/Error', ['status' => $response->getStatusCode()])
                ->toResponse($request)
                ->setStatusCode($response->getStatusCode());
        }

        return $response;
    }
}
