<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * System manual (panel revision): the User Manual (buyers, sellers, riders)
 * at /help and the Administrator Manual at /admin/manual, written in
 * docs/manual/*.md so the same text is in the repository and in the app.
 * Both pages print cleanly (Print → Save as PDF gives the hand-in copy).
 */
class ManualController extends Controller
{
    public function user()
    {
        return view('manual.user', $this->render('user-manual.md'));
    }

    public function admin()
    {
        return view('manual.admin', $this->render('admin-manual.md'));
    }

    /** Markdown → HTML, with an id on every ## heading for the table of contents. */
    private function render(string $file): array
    {
        $path = base_path("docs/manual/{$file}");
        abort_unless(is_file($path), 404);
        $site = (string) SiteSetting::current()->site_name;

        // Rendering the Markdown takes longer than the rest of the page; the
        // result only changes when the file or the site name does.
        return Cache::remember(
            'manual:' . $file . ':' . filemtime($path) . ':' . md5($site),
            now()->addDay(),
            fn () => $this->renderFile($path, $site),
        );
    }

    private function renderFile(string $path, string $site): array
    {
        $markdown = str_replace('{{site}}', $site, file_get_contents($path));
        $html = Str::markdown($markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]);

        $toc = [];
        $html = preg_replace_callback('/<h2>(.*?)<\/h2>/s', function ($m) use (&$toc) {
            $id = Str::slug(strip_tags($m[1]));
            $toc[] = ['id' => $id, 'title' => strip_tags($m[1])];

            return "<h2 id=\"{$id}\">{$m[1]}</h2>";
        }, $html);

        return ['html' => $html, 'toc' => $toc, 'updated' => date('F j, Y', filemtime($path))];
    }
}
