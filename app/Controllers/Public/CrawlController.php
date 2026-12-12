<?php

class CrawlController
{
    public function __construct(private SeoInventory $inventory)
    {
    }

    public function sitemap(): void
    {
        $xml = new DOMDocument('1.0', 'UTF-8');
        $root = $xml->appendChild($xml->createElementNS('http://www.sitemaps.org/schemas/sitemap/0.9', 'urlset'));
        foreach ($this->inventory->metadataRows() as $row) {
            if (array_intersect($row['issues'], ['canonical', 'canonical_override', 'noindex', 'duplicate_url'])) {
                continue;
            }
            $url = $root->appendChild($xml->createElement('url'));
            $loc = $url->appendChild($xml->createElement('loc'));
            $loc->appendChild($xml->createTextNode($row['target']->url));
        }
        header('Content-Type: application/xml; charset=UTF-8');
        echo $xml->saveXML();
    }

    public function robots(): void
    {
        $prefix = rtrim((string) parse_url(APP_URL, PHP_URL_PATH), '/');
        header('Content-Type: text/plain; charset=UTF-8');
        echo "User-agent: *\nDisallow: {$prefix}/admin/\nDisallow: {$prefix}/admin$\nSitemap: " . APP_URL . "/sitemap.xml\n";
    }
}
