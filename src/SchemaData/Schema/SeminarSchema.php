<?php

declare(strict_types=1);

namespace Kalakotra\SchemaData\Schema;

use Kalakotra\SchemaData\SchemaProvider;

/**
 * Schema.org/EducationEvent for a single seminar date.
 *
 * Example usage on SeminarPage (single date):
 *
 *   public function getSchemaData(): array
 *   {
 *       $date    = $this->SeminarDate();
 *       $seminar = $date->Seminar();
 *
 *       return (new SeminarSchema(
 *           context:         true,
 *           type:            ['Course'],
 *           title:           $seminar->Title,
 *           description:     $seminar->Summary,
 *           startDate:       $date->dbObject('StartDate')->Rfc3339(),
 *           endDate:         $date->dbObject('EndDate')->Rfc3339(),
 *           url:             $this->AbsoluteLink(),
 *           registrationUrl: $date->RegistrationLink(),
 *           seriesUrl:       $this->Parent()->AbsoluteLink(),
 *           organizer:       ['@type' => 'Person', 'name' => $seminar->LecturerName],
 *           provider:        ['@type' => 'Organization', 'name' => 'My Company Ltd.'],
 *           attendanceMode:  $seminar->AttendanceMode,
 *           location:        ['@type' => 'Place', 'name' => $date->VenueName, 'address' => [...]],
 *           price:           (float) $seminar->Price,
 *           soldOut:         $date->Seats === 0,
 *       ))->getSchemaData();
 *   }
 */
final class SeminarSchema implements SchemaProvider
{
    /**
     * @param array<string, mixed> $location ready schema.org Place / VirtualLocation array
     * @param array<string, mixed> $organizer ready schema.org Organization / Person array
     * @param array<string, mixed> $provider ready schema.org Organization array
     */
    public function __construct(
        private readonly string $title,
        private readonly string $startDate,
        private readonly string $endDate,
        private readonly string $url,
        private readonly string $registrationUrl,
        private readonly string $seriesUrl,
        private readonly array  $organizer      = [],
        private readonly array  $provider       = [],
        private readonly string $attendanceMode = 'offline', // 'offline'|'online'|'mixed'
        private readonly array  $location       = [],
        private readonly array $superEvent = [],
        private readonly string $description    = '',
        private readonly float  $price          = 0.0,
        private readonly string $currency       = 'EUR',
        private readonly bool   $soldOut        = false,
        private readonly string $imageUrl       = '',
        private readonly bool   $context = false,
        private readonly array $type = ['Event'],
    ) {}

    public function getSchemaData(): array
    {
        $schema = [
            //'@context'            => 'https://schema.org',
            '@type'               => $this->type,
            '@id'                 => $this->url . '#event',
            'name'                => $this->title,
            //'startDate'           => $this->startDate,
            //'endDate'             => $this->endDate,
            //'eventStatus'         => 'https://schema.org/EventScheduled',
            //'eventAttendanceMode' => $this->resolveAttendanceMode(),
            //'location'            => $this->resolveLocation(),
            // 'superEvent'          => [
            //     '@type' => 'EventSeries',
            //     '@id'   => $this->seriesUrl . '#series',
            //     'url'   => $this->seriesUrl,
            // ],
            //'organizer' => $this->resolveOrganizer(),
            'provider' => $this->resolveProvider(),
            'url' => $this->url,
            'hasCourseInstance' => [
                '@type' => 'CourseInstance',
                'startDate' => $this->startDate,
                'endDate' => $this->endDate,
                'courseMode' => $this->attendanceMode === 'online' ? 'online' : 'Onsite',
                'eventAttendanceMode' => $this->resolveAttendanceMode(),
                'location'            => $this->resolveLocation(),
                'organizer' => $this->resolveOrganizer(),
                'offers' => [
                    '@type' => 'Offer',
                    'price' => number_format($this->price, 2, '.', ''),
                    'priceCurrency' => $this->currency,
                    'availability' => $this->soldOut
                        ? 'https://schema.org/SoldOut'
                        : 'https://schema.org/InStock',
                    'url' => $this->registrationUrl,
                ],
            ],
        ];

        if ($this->superEvent) {
            $schema['superEvent'] = array_merge([
                '@type' => 'EventSeries',
                '@id'   => $this->seriesUrl . '#series',
                'url'   => $this->seriesUrl,
            ], $this->superEvent);
        }

        if ($this->context === true) {
            $schema['@context'] = 'https://schema.org';
        }

        if ($this->description !== '') {
            $schema['description'] = $this->description;
        }

        if ($this->imageUrl !== '') {
            $schema['image'] = $this->imageUrl;
        }

        // $schema['offers'] = [
        //     "@type" => "Offer",
        //     "price" => "0",
        //     "priceCurrency" => "EUR",
        //     "availability" => "https://schema.org/InStock",
        // ];

        // if ($this->price > 0) {
        //     $schema['offers'] = [
        //         '@type'         => 'Offer',
        //         'price'         => number_format($this->price, 2, '.', ''),
        //         'priceCurrency' => $this->currency,
        //         'availability'  => $this->soldOut
        //             ? 'https://schema.org/SoldOut'
        //             : 'https://schema.org/InStock',
        //         'url'           => $this->url . '#prijava',
        //     ];
        // }

        return $schema;
    }

    private function resolveAttendanceMode(): string
    {
        return match ($this->attendanceMode) {
            'online' => 'https://schema.org/OnlineEventAttendanceMode',
            'mixed'  => 'https://schema.org/MixedEventAttendanceMode',
            default  => 'https://schema.org/OfflineEventAttendanceMode',
        };
    }

    private function resolveLocation(): array
    {
        return $this->location;

        // if ($this->attendanceMode === 'online') {
        //     return [
        //         '@type' => 'VirtualLocation',
        //         'url'   => $this->location['streamUrl'] ?? '',
        //     ];
        // }

        // return [
        //     '@type'   => 'Place',
        //     'name'    => $this->location['name']    ?? '',
        //     'address' => [
        //         '@type'           => 'PostalAddress',
        //         'streetAddress'   => $this->location['street']  ?? '',
        //         'postalCode'      => $this->location['postalCode'] ?? '',
        //         'addressLocality' => $this->location['city']    ?? '',
        //         'addressCountry'  => $this->location['country'] ?? '',
        //     ],
        // ];
    }

    private function resolveOrganizer(): array
    {
        return $this->organizer;
        // return [
        //     '@type' => 'Person',
        //     'name'  => $this->organizer['name'] ?? '',
        //     'jobTitle' => $this->organizer['jobTitle'] ?? '',
        //     'telephone' => $this->organizer['telephone'] ?? '',
        //     'email' => $this->organizer['email'] ?? '',
        //     'url' => $this->organizer['url'] ?? '',
        // ];
    }

    private function resolveProvider(): array
    {
        return $this->provider;
        // return [
        //     '@type' => 'Organization',
        //     'name'  => $this->provider['name'] ?? '',
        //     'url' => $this->provider['url'] ?? '',
        //     'logo' => $this->provider['logo'] ?? '',
        //     'email' => $this->provider['email'] ?? '',
        //     'telephone' => $this->provider['telephone'] ?? '',
        // ];

    }

    public function resolveAttendanceModeUrl(): string
    {
        return match ($this->attendanceMode) {
            'online' => 'https://schema.org/OnlineEventAttendanceMode',
            'mixed'  => 'https://schema.org/MixedEventAttendanceMode',
            default  => 'https://schema.org/OfflineEventAttendanceMode',
        };
    }
}
