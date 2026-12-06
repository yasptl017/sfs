<?php

namespace App\Http\Middleware;

use App\Support\PdfRenderer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Any GET page with ?format=pdf is returned as a PDF of that same page (headless Edge / Chrome, see PdfRenderer).
 * Pages that already answer with a non-HTML response (Excel, CSV, their own PDF) are left alone.
 */
class PdfResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if (! $request->isMethod('GET') || $request->query('format') !== 'pdf' || $response->getStatusCode() !== 200
            || ! str_contains((string) $response->headers->get('content-type'), 'text/html')) {
            return $response;
        }
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', ($request->route()?->getName() ?? 'page').'_'.now()->format('Ymd'));

        return response(PdfRenderer::fromHtml($response->getContent()), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$name.'.pdf"',
        ]);
    }
}
