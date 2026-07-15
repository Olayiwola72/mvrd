<?php

require_once __DIR__ . '/vendor/autoload.php';

use Unicodeveloper\Mvrd\Mvrd;

$plateNumber = 'XXXXXXXXXX';

try {
    $mvrd = new Mvrd($plateNumber);
    $data = $mvrd->getData();

    echo "Vehicle Details for Plate: {$plateNumber}\n";
    echo str_repeat('-', 40) . "\n";

    foreach ($data as $key => $value) {
        echo "{$key}: {$value}\n";
    }
} catch (\InvalidArgumentException $e) {
    echo "Error: " . $e->getMessage() . "\n";
} catch (\Unicodeveloper\Mvrd\Exceptions\InvalidPlateNumberException $e) {
    echo "Invalid Plate: " . $e->getMessage() . "\n";
} catch (\Unicodeveloper\Mvrd\Exceptions\VerificationFailedException $e) {
    echo "Verification Failed: " . $e->getMessage() . "\n";
}
