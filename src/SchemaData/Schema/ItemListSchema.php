<?php

declare(strict_types=1);

namespace Kalakotra\SchemaData\Schema;

use Kalakotra\SchemaData\SchemaProvider;
use SilverStripe\SiteConfig\SiteConfig;

/**
 * Schema.org/ItemList
 *
 * Use this on listing/holder pages that display heterogeneous items
 * (for example SeminarHolder listing multiple different seminars).
 *
 * Example usage on SeminarHolder:
 *
 *   public function getSchemaData(): array
 *   {
 *       return (new ItemListSchema(
 *           name: $this->Title,
 *           url:  $this->AbsoluteLink(),
 *           items: $this->Children()->map(
 *               fn($page) => [
 *                   'url'  => $page->AbsoluteLink(),
 *                   'name' => $page->Title,        // optional
 *               ]
 *           )->toArray(),
 *       ))->getSchemaData();
 *   }
 *
 * Example usage on any listing page:
 *
 *   public function getSchemaData(): array
 *   {
 *       return (new ItemListSchema(
 *           name:  'Our products',
 *           url:   $this->AbsoluteLink(),
 *           items: $this->Products()->map(
 *               fn($p) => ['url' => $p->Link(), 'name' => $p->Title]
 *           )->toArray(),
 *       ))->getSchemaData();
 *   }
 */
final class ItemListSchema implements SchemaProvider
{
    /**
     * @param array<int, array{url: string, name?: string, description?: string, imageUrl?: string, startDate?: string}> $items
    *   Each item must include 'url'. 'name', 'description', 'imageUrl', and 'startDate' are optional.
     */
    public function __construct(
        private readonly string $name,
        private readonly string $url,
        private readonly array  $items,
        private readonly string $description = '',
        private readonly string $startDate = '',
        private readonly string $endDate = '',
        private readonly string $attendanceMode = 'offline',
        private readonly array  $location = [],
        private readonly array  $organizer = [],
    ) {}

    public function getSchemaData(): array
    {
        $data = [
            '@context'        => 'https://schema.org',
            '@type'           => 'ItemList',
            'name'            => $this->name,
            'url'             => $this->url,
            'numberOfItems'   => count($this->items),
            'itemListElement' => $this->buildElements(),
        ];

        if ($this->description !== '') {
            $data['description'] = $this->description;
        }

        return $data;
    }

    /** @return array<int, array<string, mixed>> */
    private function buildElements(): array
    {
        $elements = [];

        foreach (array_values($this->items) as $position => $item) {
            if (empty($item['url'])) {
                continue;
            }

            if (!empty($item['type'])) {
                $type = $item['type'];
            } elseif (!empty($item['name']) && str_contains(strtolower($item['name']), 'seminar')) {
                $type = 'Event';
            } else {
                $type = 'Thing';
            }

            $element = [
                '@type'    => 'ListItem',
                'position' => $position + 1,
                'url'      => $item['url'],
            ];

            // If name/description/image exists, use a Thing wrapper
            if (!empty($item['name'])) {
                $thing = [
                    '@type' => $type,
                    'url'   => $item['url'],
                    'name'  => $item['name'],
                ];

                if ($type === 'EducationEvent') {
                    // add offering details for EducationEvent
                    $thing['offers'] = [
                        "@type" => "Offer",
                        "price" => "0",
                        "priceCurrency" => "EUR",
                        "availability" => "https://schema.org/InStock",
                    ];
                }

                if (!empty($item['description'])) {
                    $thing['description'] = $item['description'];
                }

                if (!empty($item['imageUrl'])) {
                    $thing['image'] = $item['imageUrl'];
                }

                if (!empty($item['startDate'])) {
                    $thing['startDate'] = $item['startDate'];
                }

                if (!empty($item['endDate'])) {
                    $thing['endDate'] = $item['endDate'];
                }

                if (!empty($item['attendanceMode'])) {
                    $thing['eventAttendanceMode'] = match ($item['attendanceMode']) {
                        'online' => 'https://schema.org/OnlineEventAttendanceMode',
                        'mixed'  => 'https://schema.org/MixedEventAttendanceMode',
                        default  => 'https://schema.org/OfflineEventAttendanceMode',
                    };
                }

                if (!empty($item['location'])) {
                    if (!empty($item['attendanceMode'])) {
                        if ($item['attendanceMode'] === 'online') {
                            $thing['location'] = [
                                '@type' => 'VirtualLocation',
                                'url'   => $item['location']['streamUrl'] ?? '',
                            ];
                        } else {
                            // address - add only used keys/values, ignore empty ones
                            $address = array_filter([
                                '@type'           => 'PostalAddress',
                                'streetAddress'   => $item['location']['street']  ?? '',
                                'postalCode'      => $item['location']['postalCode'] ?? '',
                                'addressLocality' => $item['location']['city']    ?? '',
                                'addressCountry'  => $item['location']['country'] ?? '',
                            ], fn($v) => !empty($v));

                            $thing['location'] = [
                                '@type'   => 'Place',
                                'name'    => $item['location']['name']    ?? '',
                                'address' => $address,
                            ];
                        }
                    } else {
                        // address - add only used keys/values, ignore empty ones
                        $address = array_filter([
                            '@type'           => 'PostalAddress',
                            'streetAddress'   => $item['location']['street']  ?? '',
                            'postalCode'      => $item['location']['postalCode'] ?? '',
                            'addressLocality' => $item['location']['city']    ?? '',
                            'addressCountry'  => $item['location']['country'] ?? '',
                        ], fn($v) => !empty($v));

                        $thing['location'] = [
                            '@type'   => 'Place',
                            'name'    => $item['location']['name']    ?? '',
                            'address' => $address,
                        ];
                    }
                }

                if (!empty($item['organizer'])) {

                    $siteConfig = SiteConfig::current_site_config();

                    // organizer - add only used keys/values, ignore empty ones
                    $organizer = array_filter([
                        '@type' => 'Organization',
                        'name'  => $siteConfig->getOrganizationName(),
                        'url'  => $siteConfig->getOrganisationURL(),
                        'logo' => $siteConfig->getOrganizationLogoURL(),
                        'email' => $siteConfig->getOrganizationContactPointEmail(),
                        'telephone' => $siteConfig->getOrganizationContactPointPhone(),
                        'employee' => [
                            '@type' => 'Person',
                            'name' => $item['organizer']['name'] ?? '',
                            'jobTitle' => $item['organizer']['jobTitle'] ?? '',
                            'telephone' => $item['organizer']['telephone'] ?? '',
                            'email' => $item['organizer']['email'] ?? '',
                            'image' => $item['organizer']['image'] ?? '',
                        ]
                    ], fn($v) => !empty($v));
                    $thing['organizer'] = $organizer;
                }

                $element['item'] = $thing;
                unset($element['url']); // url moves inside item, not directly on ListItem
            }

            $elements[] = $element;
        }

        return $elements;
    }

    // private function resolveLocation(): array
    // {
    //     if ($this->attendanceMode === 'online') {
    //         return [
    //             '@type' => 'VirtualLocation',
    //             'url'   => $this->location['streamUrl'] ?? '',
    //         ];
    //     }

    //     return [
    //         '@type'   => 'Place',
    //         'name'    => $this->location['name']    ?? '',
    //         'address' => [
    //             '@type'           => 'PostalAddress',
    //             'streetAddress'   => $this->location['street']  ?? '',
    //             'postalCode'      => $this->location['postalCode'] ?? '',
    //             'addressLocality' => $this->location['city']    ?? '',
    //             'addressCountry'  => $this->location['country'] ?? '',
    //         ],
    //     ];
    // }
}
