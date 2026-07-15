# Mvrd Library — Nigerian Vehicle Registration Data

[![License](https://poser.pugx.org/unicodeveloper/mvrd/license.svg)](LICENSE.md)

> PHP library to verify Nigerian vehicle plate numbers via the FRSC National Vehicle Identification System (NVIS).

## About

Mvrd queries the official [FRSC NVIS portal](https://nvis.frsc.gov.ng) to retrieve vehicle registration details for any valid Nigerian plate number.

### Available Data

| Field | Description |
|-------|-------------|
| Vehicle Make | Manufacturer and model (e.g. Toyota RAV4) |
| Vehicle Color | Colour of the vehicle |

> **Note:** The FRSC portal returns limited public data. Owner details, chassis number, and dates are not available through this portal.

## Requirements

- PHP 8.1+
- [Composer](https://getcomposer.org)

## Installation

```bash
composer require unicodeveloper/mvrd
```

Or add to your `composer.json`:

```json
{
    "require": {
        "unicodeveloper/mvrd": "^2.0"
    }
}
```

Then run:

```bash
composer install
```

## Usage

### Get Vehicle Details

```php
<?php

require_once 'vendor/autoload.php';

use Unicodeveloper\Mvrd\Mvrd;

$plateNumber = 'ABC-123-DE';

try {
    $mvrd = new Mvrd($plateNumber);
    $data = $mvrd->getData();

    print_r($data);
    // [
    //     'VehicleMake'  => 'Toyota  RAV4',
    //     'VehicleColor' => 'White',
    // ]
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
```

### Get a Specific Detail

```php
$mvrd = new Mvrd('ABC-123-DE');
$vehicleMake = $mvrd->getData()['VehicleMake'];
echo "Make: {$vehicleMake}\n";
```

### Handle Errors

```php
use Unicodeveloper\Mvrd\Mvrd;
use Unicodeveloper\Mvrd\Exceptions\InvalidPlateNumberException;
use Unicodeveloper\Mvrd\Exceptions\VerificationFailedException;

try {
    $data = (new Mvrd('INVALID'))->getData();
} catch (InvalidPlateNumberException $e) {
    echo "Plate not found: " . $e->getMessage() . "\n";
} catch (VerificationFailedException $e) {
    echo "FRSC portal error: " . $e->getMessage() . "\n";
}
```

## Migrating from v1.x

The original library scraped `lsmvaapvs.org` which is now defunct. Version 2.x uses the official FRSC NVIS portal instead.

**Breaking changes:**
- Requires PHP 8.1+ (was 5.4+)
- Returns `[VehicleMake, VehicleColor]` instead of the previous 8 fields
- New exception classes replace generic failures
- No longer depends on Symfony DomCrawler

## Contributing

Please feel free to fork this package and contribute by submitting a pull request.

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
