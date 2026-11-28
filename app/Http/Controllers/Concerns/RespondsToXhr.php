<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

trait RespondsToXhr
{
    /**
     * Redirect after a successful write, or hand an XHR client the target URL.
     *
     * The flash message is queued either way, so the page the browser navigates
     * to still shows the success banner.
     */
    protected function redirectWithSuccess(Request $request, string $url, string $message): RedirectResponse|JsonResponse
    {
        $redirect = redirect()->to($url)->with('success', $message);

        return $request->wantsJson()
            ? response()->json(['redirect' => $redirect->getTargetUrl()])
            : $redirect;
    }
}
