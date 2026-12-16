<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Symfony\Component\HttpFoundation\Response;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * Determine whether the current request expects a JSON response.
     */
    protected function isApiOrJson(Request $request): bool
    {
        return $request->expectsJson() || $request->is('api/*');
    }

    /**
     * Render a Blade view when available for web requests, or return a consistent JSON payload.
     *
     * @param  array<string, mixed>  $data
     */
    protected function respondViewOrJson(
        Request $request,
        string $view,
        array $data = [],
        string $message = 'OK',
        int $status = 200
    ): Response {
        if (! $this->isApiOrJson($request) && view()->exists($view)) {
            return response()->view($view, $data, $status);
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    /**
     * Return JSON for API/AJAX requests or redirect with flash message for Blade web forms.
     *
     * @param  array<string, mixed>  $routeParams
     */
    protected function respondAction(
        Request $request,
        string $redirectRoute,
        string $message,
        mixed $data = null,
        int $status = 200,
        array $routeParams = []
    ): Response {
        if ($this->isApiOrJson($request)) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $data,
            ], $status);
        }

        return redirect()
            ->route($redirectRoute, $routeParams)
            ->with('success', $message);
    }

    /**
     * Return a consistent error response for JSON requests or redirect back with error flash.
     */
    protected function respondError(
        Request $request,
        string $message,
        int $status = 422
    ): Response {
        if ($this->isApiOrJson($request)) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], $status);
        }

        return redirect()
            ->back()
            ->withInput()
            ->with('error', $message);
    }
}
