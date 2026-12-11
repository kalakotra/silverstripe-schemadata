# kalakotra/silverstripe-schemadata

Schema.org JSON-LD generator module for SilverStripe 6.x.

Automatically injects a `<script type="application/ld+json">` block into the page `<head>` based on interface implementation, with no configuration and no assumptions about your model.

---

## Installation

```bash
composer require kalakotra/silverstripe-schemadata
sake dev/build flush=1
```

---

## How It Works

The module adds `SchemaExtension` to `ContentController`. On every request it checks whether the current Page class implements the `SchemaProvider` interface. If it does, it injects JSON-LD into the head. Nothing more.

**You control the data.** Schema classes accept scalar values, not `DataObject` instances. You construct them inside your Page class using data from your own model.

---

## Available Schema Classes

| Class | Schema.org type | Description |
|---|---|---|
| `OrganizationSchema` | Organization | Company / organization |
| `LocalBusinessSchema` | LocalBusiness | Local business with address and geo coordinates |
| `ProductSchema` | Product | Product with price and availability |
| `SeminarSchema` | Course (+ CourseInstance) / Event | Seminar with one concrete date as `hasCourseInstance` |
| `EventSeriesSchema` | EventSeries | Listing page with multiple dates of the same event |

---

## Quick Start

### 1. Single JSON-LD block (Product, Organization, LocalBusiness, single event...)

Implement `SchemaProvider` on your Page class:

```php
use Kalakotra\SchemaData\SchemaProvider;
use Kalakotra\SchemaData\Schema\ProductSchema;

class ProductPage extends Page implements SchemaProvider
{
    public function getSchemaData(): array
    {
        return (new ProductSchema(
            title:        $this->Title,
            url:          $this->AbsoluteLink(),
            description:  $this->Summary,
            price:        (float) $this->Price,
            currency:     'BAM',
            availability: $this->InStock ? 'in_stock' : 'out_of_stock',
            sku:          $this->SKU,
        ))->getSchemaData();
    }
}
```

### 2. EventSeries + multiple dates (listing page)

Implement `EventSeriesProvider`, which extends `SchemaProvider`:

```php
use Kalakotra\SchemaData\Contract\EventSeriesProvider;
use Kalakotra\SchemaData\Schema\EventSeriesSchema;
use Kalakotra\SchemaData\Schema\SeminarSchema;

class SeminarListingPage extends Page implements EventSeriesProvider
{
    public function getSchemaData(): array
    {
        $seminar = $this->Seminar();

        return (new EventSeriesSchema(
            title:         $seminar->Title,
            description:   $seminar->Summary,
            url:           $this->AbsoluteLink(),
            organizerName: 'My Company Ltd.',
            lecturerName:  $seminar->LecturerName,
        ))->getSchemaData();
    }

    public function getSubEventProviders(): array
    {
        $seminar = $this->Seminar();

        return $seminar->UpcomingDates()->map(
            fn($date) => new SeminarSchema(
                title:           $seminar->Title,
                startDate:       $date->dbObject('StartDate')->Rfc3339(),
                endDate:         $date->dbObject('EndDate')->Rfc3339(),
                url:             $date->SeminarPage()->AbsoluteLink(),
                registrationUrl: $date->RegistrationLink(),
                seriesUrl:       $this->AbsoluteLink(),
                organizer:       ['@type' => 'Person', 'name' => $seminar->LecturerName],
                attendanceMode:  $seminar->AttendanceMode,
                location: [
                    '@type'   => 'Place',
                    'name'    => $date->VenueName,
                    'address' => ['@type' => 'PostalAddress', 'streetAddress' => $date->Street, 'addressLocality' => $date->City],
                ],
                price:   (float) $seminar->Price,
                soldOut: $date->Seats === 0,
            )
        )->toArray();
    }
}
```

### 3. Single date (child page)

```php
use Kalakotra\SchemaData\SchemaProvider;
use Kalakotra\SchemaData\Schema\SeminarSchema;

class SeminarPage extends Page implements SchemaProvider
{
    public function getSchemaData(): array
    {
        $date    = $this->SeminarDate();
        $seminar = $date->Seminar();

        return (new SeminarSchema(
            context:         true,
            type:            ['Course'],
            title:           $seminar->Title,
            description:     $seminar->Summary,
            startDate:       $date->dbObject('StartDate')->Rfc3339(),
            endDate:         $date->dbObject('EndDate')->Rfc3339(),
            url:             $this->AbsoluteLink(),
            registrationUrl: $date->RegistrationLink(),
            seriesUrl:       $this->Parent()->AbsoluteLink(),
            organizer:       ['@type' => 'Organization', 'name' => 'My Company Ltd.'],
            provider:        ['@type' => 'Organization', 'name' => 'My Company Ltd.'],
            attendanceMode:  $seminar->AttendanceMode,
            location: [
                '@type'   => 'Place',
                'name'    => $date->VenueName,
                'address' => ['@type' => 'PostalAddress', 'streetAddress' => $date->Street, 'addressLocality' => $date->City],
            ],
            price:   (float) $seminar->Price,
            soldOut: $date->Seats === 0,
        ))->getSchemaData();
    }
}
```

---

## SeminarSchema: Location Format

`location` is passed through as a ready schema.org object.

**Offline:**
```php
location: [
    '@type'   => 'Place',
    'name'    => 'Venue name',
    'address' => [
        '@type'           => 'PostalAddress',
        'streetAddress'   => 'Main Street 1',
        'postalCode'      => '3100',
        'addressLocality' => 'St. Pölten',
        'addressCountry'  => 'AT',
    ],
]
```

**Online:**
```php
attendanceMode: 'online',
location: [
    '@type' => 'VirtualLocation',
    'url'   => 'https://zoom.us/j/...',
]
```

---

## Custom Schema Class

You can create any custom schema class, as long as it implements `SchemaProvider`:

```php
use Kalakotra\SchemaData\SchemaProvider;

final class CourseSchema implements SchemaProvider
{
    public function __construct(
        private readonly string $name,
        private readonly string $provider,
        // ...
    ) {}

    public function getSchemaData(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type'    => 'Course',
            'name'     => $this->name,
            'provider' => ['@type' => 'Organization', 'name' => $this->provider],
        ];
    }
}
```

---

## Disable on a Specific Page

Return an empty array from `getSchemaData()` and the module will inject nothing:

```php
public function getSchemaData(): array
{
    if (!$this->ShowSchema) {
        return [];
    }
    // ...
}
```

---

## Upgrading from 1.x

- `SeminarSchema` has a new constructor: `lecturerName` was removed; `registrationUrl` is required;
  `organizer`, `provider` and `location` are ready schema.org arrays; new `context` and `type` (default `['Event']`).
  The date is rendered as `hasCourseInstance` (CourseInstance) and the default currency is `EUR`.
- `OrganizationSchema` always outputs `@id` (defaults to `<url>#organization`) and accepts `subOrganization`
  (array of `SchemaProvider`, e.g. `LocalBusinessSchema` with `context: false`).
- `LocalBusinessSchema`: `street` and `city` are now optional; new `context`, `logo`, `address` (ready PostalAddress,
  takes precedence) and `parentOrganization`. Existing positional calls keep working.
- `ItemListSchema` items accept `type`, `startDate`, `endDate`, `attendanceMode`, `location` and `organizer`.
- `SiteConfig` gets `OrganisationStreet`, `OrganisationPostalCode` and `OrganisationCity` (run `sake db:build`).

---

## Compatibility

- PHP 8.2+
- SilverStripe 6.x
- No external dependencies
