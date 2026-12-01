<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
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
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        // Upload bigger than php.ini allows (post_max_size). PHP drops the file before Laravel
        // sees it, and there's no session yet, so show a plain page with the fix.
        $this->renderable(function (PostTooLargeException $e, Request $request) {
            $limits = [
                'upload_max_filesize' => ini_get('upload_max_filesize'),
                'post_max_size'       => ini_get('post_max_size'),
                'ini'                 => php_ini_loaded_file() ?: 'php.ini',
            ];

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => "Upload is bigger than the server allows (post_max_size = {$limits['post_max_size']}).",
                ], 413);
            }

            return response()->view('errors.upload-too-large', $limits, 413);
        });

        // JSON 404 for the API (unknown or hidden game)
        $this->renderable(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Game not found.',
                ], 404);
            }
        });
    }

    // Every /api/* error is JSON (422 validation, 429 rate limit...), even without an Accept header
    protected function shouldReturnJson($request, Throwable $e)
    {
        return $request->is('api/*') || parent::shouldReturnJson($request, $e);
    }
}
