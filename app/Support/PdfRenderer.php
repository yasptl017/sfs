<?php

namespace App\Support;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Server-side PDF of an existing print page: the page is rendered to HTML and printed by headless Edge / Chrome
 * (already installed on Windows PCs), so the output is identical to the browser's Save as PDF - bundled Noto Sans
 * Gujarati, the page's own @page size and margins, repeated table headers. No PHP library or Node needed.
 * A different browser can be set with PDF_BROWSER in .env.
 */
class PdfRenderer
{
    public static function browser(): ?string
    {
        $candidates = array_filter([
            env('PDF_BROWSER'),
            'C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe',
            'C:\Program Files\Microsoft\Edge\Application\msedge.exe',
            'C:\Program Files\Google\Chrome\Application\chrome.exe',
            'C:\Program Files (x86)\Google\Chrome\Application\chrome.exe',
            '/usr/bin/google-chrome', '/usr/bin/chromium', '/usr/bin/chromium-browser',
        ]);
        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    /** HTML string -> PDF bytes. */
    public static function fromHtml(string $html): string
    {
        $browser = self::browser() ?? throw new RuntimeException('No Edge / Chrome found for PDF output. Use the Print button and Save as PDF, or set PDF_BROWSER in .env.');

        // the page's assets are read straight from disk (no web request, no login needed)
        $root = rtrim(url('/'), '/').'/';
        $html = str_replace($root, 'file:///'.str_replace('\\', '/', rtrim(public_path(), '\\/')).'/', $html);
        $html = preg_replace('#<script\b[^>]*>\s*(?:setTimeout\(\s*\(\)\s*=>\s*window\.print\(\)[^<]*|[^<]*window\.print\(\)[^<]*)</script>#s', '', $html) ?? $html;

        $dir = storage_path('app/pdf-tmp');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $id = bin2hex(random_bytes(6));
        $in = "$dir/$id.html";
        $out = "$dir/$id.pdf";
        $profile = "$dir/profile-$id";
        file_put_contents($in, $html);

        try {
            $p = new Process([
                $browser, '--headless=new', '--disable-gpu', '--no-sandbox', '--no-first-run',
                '--allow-file-access-from-files', '--no-pdf-header-footer',
                '--user-data-dir='.$profile, '--print-to-pdf='.$out,
                'file:///'.str_replace('\\', '/', $in),
            ]);
            $p->setTimeout(90);
            $p->run();
            if (! is_file($out) || filesize($out) === 0) {
                throw new RuntimeException('PDF was not produced: '.trim($p->getErrorOutput() ?: $p->getOutput()));
            }

            return file_get_contents($out);
        } finally {
            @unlink($in);
            @unlink($out);
            if (is_dir($profile)) {
                self::rrmdir($profile);
            }
        }
    }

    /** Render a view as a PDF download / inline response. */
    public static function response(View $view, string $filename, bool $download = false): Response
    {
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', $filename);

        return response(self::fromHtml($view->render()), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($download ? 'attachment' : 'inline').'; filename="'.$name.'.pdf"',
        ]);
    }

    private static function rrmdir(string $dir): void
    {
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST) as $f) {
            $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
        }
        @rmdir($dir);
    }
}
