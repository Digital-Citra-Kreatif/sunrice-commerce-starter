<?php

declare(strict_types=1);

namespace Furnishop\Storefront;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Drops the templates' indentation from storefront HTML (each line's leading spaces and tabs) before it's
 * sent or kept by the whole-page cache. A product page is ~1 KB smaller compressed, which keeps it inside
 * the first TCP round trip (~14 KB) on a phone; nothing renders differently, since leading whitespace in
 * normal text collapses. <pre> and <textarea> keep theirs; admin pages and non-HTML responses are untouched.
 */
final class CompactHtml
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $type = (string) $response->headers->get('Content-Type');
        if (! $request->isMethod('GET') || $response->getStatusCode() !== 200
            || ($type !== '' && ! str_starts_with($type, 'text/html'))
            || str_starts_with((string) $request->route()?->getName(), 'sunrice.admin')) {
            return $response;
        }
        $html = $response->getContent();
        // A view's Content-Type is often only set when the response is sent: then it must look like a page.
        if (! is_string($html) || $html === '' || ($type === '' && stripos(ltrim(substr($html, 0, 64)), '<!doctype html') !== 0)) {
            return $response;
        }
        $parts = preg_split('#(<(pre|textarea)\b.*?</\2>)#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return $response;
        }
        $out = '';
        for ($i = 0, $n = count($parts); $i < $n; $i++) {
            // preg_split with two groups: [text, whole <pre>/<textarea>, tag name, text, …].
            if ($i % 3 === 0) {
                $out .= preg_replace('/\n[ \t]+/', "\n", $parts[$i]) ?? $parts[$i];
            } elseif ($i % 3 === 1) {
                $out .= $parts[$i];
            }
        }
        $response->setContent($out);

        return $response;
    }
}
