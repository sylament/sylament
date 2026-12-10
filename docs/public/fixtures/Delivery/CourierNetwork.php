<?php

declare(strict_types=1);

namespace App\Delivery;

/**
 * An in-memory stand-in for the client of a courier's API, knowing the cities it delivers to.
 */
final class CourierNetwork
{
    private const array CITIES = ['Bratislava', 'Brno', 'Košice', 'Prague'];

    public function delivers(string $city): bool
    {
        return in_array($city, self::CITIES, true);
    }
}
