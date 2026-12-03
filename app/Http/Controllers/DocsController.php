<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;

class DocsController extends Controller
{
    // GET /docs  -> docs/API.md as a page (same file developers can read in the repo)
    public function show()
    {
        $markdown = file_get_contents(base_path('docs/API.md'));

        // docs/APP-INTEGRATION.md goes at the end as one section (its headings one level down)
        $integration = file_get_contents(base_path('docs/APP-INTEGRATION.md'));
        $integration = preg_replace('/^(#{1,2}) /m', '#$1 ', $integration);
        $markdown .= "\n\n---\n\n" . $integration;

        // examples show this server's real address
        $markdown = str_replace('https://yourdomain.pk', rtrim(url('/'), '/'), $markdown);

        $html = Str::markdown($markdown, [
            'html_input'         => 'strip',
            'allow_unsafe_links' => false,
        ]);

        // give every heading an id so the contents links (#how-it-works) work
        $toc  = [];
        $html = preg_replace_callback('#<(h[23])>(.*?)</\1>#s', function ($m) use (&$toc) {
            $text = trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES));
            $id   = $this->anchor($text);

            if ($m[1] === 'h2') {
                $toc[] = ['id' => $id, 'text' => $text];
            }

            return '<' . $m[1] . ' id="' . e($id) . '"><a class="anchor" href="#' . e($id) . '">' . $m[2] . '</a></' . $m[1] . '>';
        }, $html);

        // the "Contents" list in the markdown is replaced by the sidebar
        $html = preg_replace('#<h2 id="contents">.*?</ol>\s*<hr\s*/?>#s', '', $html, 1);
        $toc  = array_values(array_filter($toc, fn ($t) => $t['id'] !== 'contents'));

        $title = preg_match('#<h1>(.*?)</h1>#', $html, $t) ? strip_tags($t[1]) : 'API docs';

        return view('docs', compact('html', 'toc', 'title'));
    }

    // "POST /api/games/{slug}/play" -> "post-apigamesslugplay" (same style GitHub uses)
    private function anchor(string $text): string
    {
        $text = Str::lower($text);
        $text = preg_replace('/[^\p{L}\p{N}\s-]/u', '', $text);

        return trim(preg_replace('/\s+/', '-', $text), '-');
    }
}
