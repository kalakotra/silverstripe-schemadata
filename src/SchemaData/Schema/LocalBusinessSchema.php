<?php

declare(strict_types=1);

namespace Kalakotra\SchemaData\Schema;

use Kalakotra\SchemaData\SchemaProvider;

/**
 * Schema.org/LocalBusiness
 *
 * Example usage:
 *
 *   public function getSchemaData(): array
 *   {
 *       $config = SiteConfig::current_site_config();
 *       return (new LocalBusinessSchema(
 *           name:      $config->Title,
 *           street:    $config->Street,
 *           city:      $config->City,
 *           country:   'BA',
 *           phone:     $config->Phone,
 *           latitude:  (float) $config->Latitude,
 *           longitude: (float) $config->Longitude,
 *       ))->getSchemaData();
 *   }
 *
 * Alternatively pass a ready PostalAddress array via `address:` (takes precedence over street/city),
 * `context: false` when used nested (e.g. as Organization subOrganization) and
 * `parentOrganization:` to link it to the main Organization.
 */
final class LocalBusinessSchema implements SchemaProvider
{
    /**
     * @param array<string, mixed> $address PostalAddress as associative array (overrides street/city/postalCode/country)
     * @param array<string, mixed> $parentOrganization Organization as associative array
     */
    public function __construct(
        private readonly string $name,
        private readonly string $street       = '',
        private readonly string $city         = '',
        private readonly string $country      = 'BA',
        private readonly string $postalCode   = '',
        private readonly string $phone        = '',
        private readonly string $email        = '',
        private readonly string $url          = '',
        private readonly float  $latitude     = 0.0,
        private readonly float  $longitude    = 0.0,
        private readonly string $openingHours = '', // e.g. "Mo-Fr 09:00-17:00"
        private readonly bool   $context      = true,
        private readonly string $logo         = '',
        private readonly array  $address      = [],
        private readonly array  $parentOrganization = [],
    ) {}

    public function getSchemaData(): array
    {
        $data = [
            '@type' => 'LocalBusiness',
            'name'  => $this->name,
        ];

        if ($this->context) {
            $data = ['@context' => 'https://schema.org'] + $data;
        }

        if ($this->address !== []) {
            $data['address'] = $this->address;
        } elseif ($this->street !== '' || $this->city !== '') {
            $data['address'] = array_filter([
                '@type'           => 'PostalAddress',
                'streetAddress'   => $this->street,
                'addressLocality' => $this->city,
                'postalCode'      => $this->postalCode,
                'addressCountry'  => $this->country,
            ]);
        }

        if ($this->latitude !== 0.0 && $this->longitude !== 0.0) {
            $data['geo'] = [
                '@type'     => 'GeoCoordinates',
                'latitude'  => $this->latitude,
                'longitude' => $this->longitude,
            ];
        }

        if ($this->phone !== '') {
            $data['telephone'] = $this->phone;
        }

        if ($this->email !== '') {
            $data['email'] = $this->email;
        }

        if ($this->url !== '') {
            $data['@id'] = $this->url . '#business';
            $data['url'] = $this->url;
        }

        if ($this->logo !== '') {
            $data['logo'] = [
                '@type' => 'ImageObject',
                'url'   => $this->logo,
            ];
        }

        if ($this->openingHours !== '') {
            $data['openingHours'] = $this->openingHours;
        }

        if ($this->parentOrganization !== []) {
            $data['parentOrganization'] = $this->parentOrganization;
        }

        return $data;
    }
}
