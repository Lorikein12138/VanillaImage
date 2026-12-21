<?php

namespace App\Http\Controllers\Common;

use App\Services\Seo;
use Illuminate\Database\QueryException;
use Illuminate\Http\Response;
use Illuminate\View\View;
use XMLWriter;

final class SeoController
{
    private const PAGE_SIZE = 1000;

    // Bound URL count and XML size, even for long URL-encoded site addresses.
    private const INDEX_SIZE = 1000;

    public function robots(Seo $seo): Response
    {
        $body = "User-agent: *\nDisallow:\n";
        if ($seo->available() && ($seo->homeIndexable() || $seo->imagesIndexable())) {
            try {
                $indexes = (int) ceil($this->pageCount($seo) / self::INDEX_SIZE);
                $body .= 'Sitemap: '.$seo->url('sitemap.xml')."\n";
                for ($index = 2; $index <= $indexes; $index++) {
                    $body .= 'Sitemap: '.$seo->url("sitemap-index/{$index}.xml")."\n";
                }
            } catch (QueryException) {
                // Do not advertise an index that depends on an unavailable database.
            }
        }

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    private function pageCount(Seo $seo): int
    {
        return $seo->imagesIndexable() ? (int) ceil($seo->publicImages()->count() / self::PAGE_SIZE) : 0;
    }

    public function sitemap(Seo $seo, int $index = 1): Response
    {
        if (! $seo->available()) {
            return $this->emptySitemap();
        }
        try {
            $pages = $this->pageCount($seo);
        } catch (QueryException) {
            return $this->emptySitemap();
        }
        if ($pages === 0 && $index === 1) {
            return $this->page($seo, 1);
        }

        abort_unless($index >= 1 && $index <= (int) ceil($pages / self::INDEX_SIZE), 404);
        $xml = $this->writer('sitemapindex');
        $start = ($index - 1) * self::INDEX_SIZE + 1;
        $end = min($pages, $index * self::INDEX_SIZE);
        for ($page = $start; $page <= $end; $page++) {
            $xml->startElement('sitemap');
            $xml->writeElement('loc', $seo->url("sitemap/{$page}.xml"));
            $xml->endElement();
        }

        return $this->xmlResponse($xml);
    }

    public function page(Seo $seo, int $page): Response
    {
        if (! $seo->available()) {
            return $this->emptySitemap();
        }
        try {
            abort_unless($page >= 1 && ($page === 1 || $page <= $this->pageCount($seo)), 404);
            $images = $seo->imagesIndexable()
                ? $seo->publicImages()->orderBy('id')->forPage($page, self::PAGE_SIZE)->get() : [];
            $seo->prepareImages($images);
        } catch (QueryException) {
            return $this->emptySitemap();
        }
        $xml = $this->writer('urlset');
        $xml->writeAttribute('xmlns:image', 'http://www.google.com/schemas/sitemap-image/1.1');
        if ($page === 1 && $seo->homeIndexable()) {
            $xml->startElement('url');
            $xml->writeElement('loc', $seo->root());
            $xml->endElement();
        }
        foreach ($images as $image) {
            $source = $seo->imageUrl($image);
            if ($source === null) {
                continue;
            }

            $xml->startElement('url');
            $xml->writeElement('loc', $seo->photoUrl($image));
            $xml->startElement('image:image');
            $xml->writeElement('image:loc', $source);
            $xml->endElement();
            $xml->endElement();
        }

        return $this->xmlResponse($xml);
    }

    private function emptySitemap(): Response
    {
        return $this->xmlResponse($this->writer('urlset'));
    }

    private function writer(string $root): XMLWriter
    {
        $xml = new XMLWriter();
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement($root);
        $xml->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');

        return $xml;
    }

    private function xmlResponse(XMLWriter $xml): Response
    {
        $xml->endElement();
        $xml->endDocument();

        return response($xml->outputMemory(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function photo(Seo $seo, string $key): View
    {
        abort_unless($seo->available() && $seo->imagesIndexable(), 404);
        $image = $seo->publicImages()->where('key', $key)->firstOrFail();
        $source = $seo->imageUrl($image);
        abort_if($source === null, 404);

        return view('common.public-image', compact('seo', 'image', 'source'));
    }
}
