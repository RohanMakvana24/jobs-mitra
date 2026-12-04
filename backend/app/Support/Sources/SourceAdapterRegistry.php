<?php

namespace App\Support\Sources;

final class SourceAdapterRegistry
{
    public const WORKER_ADAPTERS = ['html_listing', 'html_table', 'css_selector', 'rss', 'xml_sitemap', 'json_api'];

    private const LISTING = ['listing.item_selector', 'listing.title_selector', 'listing.link_selector'];

    private const LINK_FIELDS = ['listing.link_attribute', 'listing.date_selector'];

    public static function all(): array
    {
        $adapters = [
            'html_listing' => ['Generic HTML Listing', ['html'], self::LISTING, self::LINK_FIELDS],
            'html_table' => ['HTML Table', ['html'], self::LISTING, self::LINK_FIELDS],
            'css_selector' => ['CSS Selector Listing', ['html'], self::LISTING, self::LINK_FIELDS],
            'rss' => ['RSS Feed', ['rss', 'xml'], [], []],
            'xml_sitemap' => ['XML Sitemap', ['xml'], [], []],
            'json_api' => ['Public JSON API', ['json'], ['mapping.items', 'mapping.title', 'mapping.url'], ['mapping.date']],
            'pdf_listing' => ['PDF Listing', ['html', 'pdf'], self::LISTING, self::LINK_FIELDS],
            'dynamic_javascript' => ['Dynamic JavaScript Page', ['html'], self::LISTING, self::LINK_FIELDS],
            'custom_python' => ['Custom Python Adapter', ['html', 'json', 'xml', 'pdf'], ['mapping.adapter_key'], []],
        ];

        return array_map(static function (string $id, array $adapter): array {
            [$name, $formats, $required, $optional] = $adapter;
            $browser = $id === 'dynamic_javascript';
            $implemented = in_array($id, self::WORKER_ADAPTERS, true);
            $pagination = match ($id) {
                'rss', 'xml_sitemap' => ['none'],
                'json_api' => ['none', 'page_parameter'],
                default => ['none', 'next_link', 'page_parameter'],
            };

            return [
                'id' => $id, 'name' => $name, 'content_formats' => $formats,
                'required_fields' => $required, 'optional_fields' => $optional,
                'schema_version' => 1, 'status' => $implemented ? 'implemented' : 'planned', 'pagination_types' => $pagination,
                'requires_browser' => $browser, 'resource_requirements' => $browser
                    ? 'Requires a future isolated browser adapter.' : ($implemented ? 'Bounded HTTP listing discovery.' : 'Requires a future bounded HTTP adapter.'),
                'production_enabled' => false,
            ];
        }, array_keys($adapters), array_values($adapters));
    }

    public static function find(?string $id): ?array
    {
        foreach (self::all() as $adapter) {
            if ($adapter['id'] === $id) {
                return $adapter;
            }
        }

        return null;
    }
}
