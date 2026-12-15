<?php
/** @var array $_ */
$trip = $_['trip'];
$travelers = is_array($trip['travelers'] ?? null) ? array_values($trip['travelers']) : [];
$categories = is_array($trip['categories'] ?? null) ? array_values($trip['categories']) : [];
$paymentModes = is_array($trip['paymentModes'] ?? null)
    ? array_values($trip['paymentModes'])
    : (is_array($trip['paymentMethods'] ?? null) ? array_values($trip['paymentMethods']) : []);
$budgetSource = $trip['budgets'] ?? ($trip['budget'] ?? []);
$currencySource = $trip['currencies'] ?? ($trip['currencyCodes'] ?? []);
$scalarText = static function ($value): string {
    return is_scalar($value) ? trim((string)$value) : '';
};
$extractCurrencyCode = static function ($value) use ($scalarText): string {
    if (is_array($value)) {
        foreach (['currencyCode', 'code', 'currency', 'isoCode'] as $key) {
            if (array_key_exists($key, $value)) {
                $code = strtoupper($scalarText($value[$key]));
                if (preg_match('/^[A-Z]{3}$/', $code) === 1) {
                    return $code;
                }
            }
        }
        return '';
    }

    $code = strtoupper($scalarText($value));
    return preg_match('/^[A-Z]{3}$/', $code) === 1 ? $code : '';
};
$primaryCurrency = $extractCurrencyCode($trip['currencyCode'] ?? '');
if ($primaryCurrency === '') {
    $primaryCurrency = $extractCurrencyCode($trip['currency'] ?? '');
}
/* Snapshot schema v2: trip.currencies lists the additional currencies with
 * their conversion rate to the main currency (rateToMain, decimal point,
 * value of one unit expressed in the main currency: 1 USD = 0.92 EUR) and
 * their display order. Rates are validated defensively: numeric, finite,
 * positive and different from zero. Invalid or missing rates keep the
 * currency listed but leave it without a conversion factor. */
$extractRate = static function ($value) use ($scalarText): ?float {
    if (is_int($value) || is_float($value)) {
        $rate = (float)$value;
    } elseif (is_string($value)) {
        $normalized = str_replace(',', '.', $scalarText($value));
        if (!is_numeric($normalized)) {
            return null;
        }
        $rate = (float)$normalized;
    } else {
        return null;
    }
    if (!is_finite($rate) || $rate <= 0.0) {
        return null;
    }
    return $rate;
};
$currencyCodes = [];
$currencyRates = [];
$configuredCurrencyEntries = [];
$addCurrency = static function ($value, ?float $rate = null) use (&$currencyCodes, &$currencyRates, $extractCurrencyCode): void {
    $code = $extractCurrencyCode($value);
    if ($code === '') {
        return;
    }
    $currencyCodes[$code] = true;
    if ($rate !== null) {
        $currencyRates[$code] = $rate;
    }
};
$currencySymbol = static function (string $code): string {
    return match ($code) {
        'EUR' => '€',
        'USD' => '$',
        'GBP' => '£',
        'JPY', 'CNY' => '¥',
        'CHF' => 'Fr.',
        'CAD' => 'C$',
        'AUD' => 'A$',
        'NZD' => 'NZ$',
        'INR' => '₹',
        'KRW' => '₩',
        'SEK', 'NOK', 'DKK' => 'kr',
        'PLN' => 'zł',
        'CZK' => 'Kč',
        'HUF' => 'Ft',
        'RON' => 'lei',
        'BGN' => 'лв',
        'TRY' => '₺',
        'ZAR' => 'R',
        default => '💱',
    };
};
if ($primaryCurrency !== '') {
    $currencyRates[$primaryCurrency] = 1.0;
    $addCurrency($primaryCurrency);
}
if (is_array($currencySource)) {
    $entryIndex = 0;
    foreach ($currencySource as $key => $currency) {
        if (is_array($currency)) {
            $entryCode = $extractCurrencyCode($currency);
            if ($entryCode === '') {
                $entryCode = $extractCurrencyCode($key);
            }
            if ($entryCode !== '') {
                $entryRate = $extractRate($currency['rateToMain'] ?? ($currency['rate'] ?? null));
                $entryOrder = isset($currency['order']) && is_numeric($currency['order'])
                    ? (int)$currency['order']
                    : $entryIndex;
                $configuredCurrencyEntries[] = [
                    'code' => $entryCode,
                    'rate' => $entryRate,
                    'order' => $entryOrder,
                    'index' => $entryIndex,
                ];
            }
            $addCurrency($currency);
        } else {
            $keyCode = $extractCurrencyCode($key);
            $mappedRate = $extractRate($currency);
            $addCurrency($keyCode !== '' ? $keyCode : $currency, $mappedRate);
            if ($keyCode !== '') {
                $configuredCurrencyEntries[] = [
                    'code' => $keyCode,
                    'rate' => $mappedRate,
                    'order' => $entryIndex,
                    'index' => $entryIndex,
                ];
            }
        }
        $entryIndex++;
    }
} else {
    $addCurrency($currencySource);
}
/* Additional currencies of the trip: configured entries without the main
 * currency, deduplicated, in their stored order (falling back to the
 * position within the list). */
$additionalCurrencies = [];
$configuredCurrencySeen = [];
foreach ($configuredCurrencyEntries as $configuredEntry) {
    if ($configuredEntry['code'] === $primaryCurrency || isset($configuredCurrencySeen[$configuredEntry['code']])) {
        continue;
    }
    $configuredCurrencySeen[$configuredEntry['code']] = true;
    $additionalCurrencies[] = $configuredEntry;
}
usort($additionalCurrencies, static function (array $a, array $b): int {
    return $a['order'] <=> $b['order'] ?: $a['index'] <=> $b['index'];
});
foreach ($additionalCurrencies as $additionalCurrency) {
    if ($additionalCurrency['rate'] !== null) {
        $currencyRates[$additionalCurrency['code']] = $additionalCurrency['rate'];
    }
}

$roleLabels = [
    'owner' => $l->t('Owner role'),
    'edit' => $l->t('Can edit'),
    'read' => $l->t('Read only'),
];
$formatDateTime = static function ($value): string {
    if (!is_string($value) || trim($value) === '') {
        return '—';
    }
    $timestamp = strtotime($value);
    return $timestamp === false ? $value : date('d.m.Y, H:i', $timestamp);
};
$parseLocalDateTime = static function ($value, $timeZoneId = null): ?\DateTimeImmutable {
    if (!is_scalar($value) || trim((string)$value) === '') {
        return null;
    }
    try {
        $date = new \DateTimeImmutable((string)$value);
        if (is_scalar($timeZoneId) && trim((string)$timeZoneId) !== '') {
            $date = $date->setTimezone(new \DateTimeZone(trim((string)$timeZoneId)));
        }
        return $date;
    } catch (\Throwable $e) {
        return null;
    }
};
$formatDay = static function (\DateTimeImmutable $date) use ($l): string {
    if (class_exists(\IntlDateFormatter::class)) {
        $formatter = new \IntlDateFormatter(
            $l->getLanguageCode(),
            \IntlDateFormatter::FULL,
            \IntlDateFormatter::NONE,
            $date->getTimezone()->getName(),
            \IntlDateFormatter::GREGORIAN,
            'EEEE, d. MMMM yyyy',
        );
        $formatted = $formatter->format($date);
        if (is_string($formatted) && $formatted !== '') {
            return $formatted;
        }
    }
    return $date->format('d.m.Y');
};
$formatTime = static fn(?\DateTimeImmutable $date): string => $date?->format('H:i') ?? '—';
$formatDuration = static function (?\DateTimeImmutable $start, ?\DateTimeImmutable $end, $storedMinutes = null): string {
    $minutes = is_numeric($storedMinutes) ? max(0, (int)round((float)$storedMinutes)) : null;
    if ($minutes === null && $start !== null && $end !== null && $end >= $start) {
        $minutes = (int)round(($end->getTimestamp() - $start->getTimestamp()) / 60);
    }
    if ($minutes === null || $minutes <= 0) {
        return '';
    }
    $hours = intdiv($minutes, 60);
    $remaining = $minutes % 60;
    if ($hours > 0 && $remaining > 0) {
        return $hours . ' h ' . $remaining . ' min';
    }
    return $hours > 0 ? $hours . ' h' : $remaining . ' min';
};
$activityTypes = [
    'activity' => ['✦', 'Activity'],
    'flight' => ['✈️', 'Flight'],
    'plane' => ['✈️', 'Flight'],
    'train' => ['🚆', 'Train'],
    'bus' => ['🚌', 'Bus'],
    'car' => ['🚗', 'Car'],
    'taxi' => ['🚕', 'Taxi'],
    'ferry' => ['⛴️', 'Ferry'],
    'hotel' => ['🛏️', 'Accommodation'],
    'stay' => ['🛏️', 'Accommodation'],
    'accommodation' => ['🛏️', 'Accommodation'],
    'breakfast' => ['☕', 'Breakfast'],
    'lunch' => ['🍽️', 'Lunch'],
    'dinner' => ['🍽️', 'Dinner'],
    'food' => ['🍽️', 'Meal'],
    'meal' => ['🍽️', 'Meal'],
    'restaurant' => ['🍽️', 'Meal'],
    'event' => ['🎟️', 'Event'],
    'sightseeing' => ['◎', 'Sightseeing'],
    'walk' => ['🚶', 'Walk'],
    'hike' => ['🥾', 'Hike'],
    'shopping' => ['🛍️', 'Shopping'],
    'other' => ['•', 'Other'],
];
$formatActivityType = static function ($value) use ($activityTypes, $l, $scalarText): array {
    $raw = $scalarText($value);
    $key = strtolower($raw);
    if (isset($activityTypes[$key])) {
        return [
            'icon' => $activityTypes[$key][0],
            'label' => $l->t($activityTypes[$key][1]),
        ];
    }

    $readable = trim(str_replace(['_', '-'], ' ', $raw));
    return [
        'icon' => '•',
        'label' => $readable === '' ? $l->t('Other') : mb_convert_case($readable, MB_CASE_TITLE, 'UTF-8'),
    ];
};
$normalizeColor = static function ($value): ?string {
    if (!is_scalar($value)) {
        return null;
    }
    $color = trim((string)$value);
    if (preg_match('/^#[0-9a-fA-F]{6}([0-9a-fA-F]{2})?$/', $color) === 1) {
        return $color;
    }
    if (preg_match('/^[0-9a-fA-F]{6}([0-9a-fA-F]{2})?$/', $color) === 1) {
        return '#' . $color;
    }
    return null;
};
$entryName = static function ($entry, array $keys, string $fallback): string {
    if (is_scalar($entry)) {
        $value = trim((string)$entry);
        return $value !== '' ? $value : $fallback;
    }
    if (!is_array($entry)) {
        return $fallback;
    }
    foreach ($keys as $key) {
        if (isset($entry[$key]) && is_scalar($entry[$key])) {
            $value = trim((string)$entry[$key]);
            if ($value !== '') {
                return $value;
            }
        }
    }
    return $fallback;
};
$entryIcon = static function ($entry, string $fallback): string {
    if (!is_array($entry)) {
        return $fallback;
    }
    foreach (['icon', 'emoji', 'symbol', 'iconName', 'symbolName', 'sfSymbol'] as $key) {
        if (isset($entry[$key]) && is_scalar($entry[$key]) && trim((string)$entry[$key]) !== '') {
            return trim((string)$entry[$key]);
        }
    }
    return $fallback;
};
$entryColor = static function ($entry) use ($normalizeColor): ?string {
    if (!is_array($entry)) {
        return null;
    }
    foreach (['colorHex', 'hexColor', 'color'] as $key) {
        if (isset($entry[$key])) {
            $color = $normalizeColor($entry[$key]);
            if ($color !== null) {
                return $color;
            }
        }
    }
    return null;
};
$linkedUser = static function ($entry): string {
    if (!is_array($entry)) {
        return '';
    }
    foreach (['nextcloudUserId', 'linkedUserId', 'userId'] as $key) {
        if (isset($entry[$key]) && is_scalar($entry[$key])) {
            $value = trim((string)$entry[$key]);
            if ($value !== '') {
                return $value;
            }
        }
    }
    return '';
};
$entryIdentifiers = static function ($entry): array {
    if (!is_array($entry)) {
        return [];
    }
    $identifiers = [];
    foreach (['uuid', 'id', 'categoryId', 'categoryUUID', 'categoryUuid', 'travelerId', 'travelerUUID', 'travelerUuid', 'memberId', 'memberUUID', 'typeRaw', 'rawValue', 'type', 'systemName'] as $key) {
        if (isset($entry[$key]) && is_scalar($entry[$key])) {
            $value = trim((string)$entry[$key]);
            if ($value !== '') {
                $identifiers[] = mb_strtolower($value, 'UTF-8');
            }
        }
    }
    return array_values(array_unique($identifiers));
};
$itemReference = static function (array $item, array $keys) use ($scalarText): string {
    foreach ($keys as $key) {
        if (!array_key_exists($key, $item)) {
            continue;
        }
        $value = $item[$key];
        if (is_array($value)) {
            foreach (['uuid', 'id', 'name', 'title', 'label'] as $nestedKey) {
                if (array_key_exists($nestedKey, $value)) {
                    $nested = $scalarText($value[$nestedKey]);
                    if ($nested !== '') {
                        return mb_strtolower($nested, 'UTF-8');
                    }
                }
            }
            continue;
        }
        $reference = $scalarText($value);
        if ($reference !== '') {
            return mb_strtolower($reference, 'UTF-8');
        }
    }
    return '';
};
$isOwnerTraveler = static function (string $name): bool {
    $normalized = mb_strtolower(trim($name), 'UTF-8');
    return in_array($normalized, ['ich', 'me', 'moi', 'io', 'yo'], true);
};
$categorySymbolEmoji = [
    'dinner' => '🍽️',
    'activity' => '✨',
    'car' => '🚗',
    'bus' => '🚌',
    'checkIn' => '🛎️',
    'checkOut' => '🚪',
    'flight' => '✈️',
    'breakfast' => '☕',
    'hotel' => '🏨',
    'rentalCar' => '🚙',
    'lunch' => '🥪',
    'route' => '🗺️',
    'walk' => '🚶',
    'train' => '🚆',
];
$categoryTypeDefaults = [
    'dinner' => ['iconSystemName' => 'fork.knife.circle.fill', 'hidesRoutePlanning' => false],
    'activity' => ['iconSystemName' => 'sparkles', 'hidesRoutePlanning' => false],
    'car' => ['iconSystemName' => 'car.fill', 'hidesRoutePlanning' => true],
    'bus' => ['iconSystemName' => 'bus.fill', 'hidesRoutePlanning' => true],
    'checkIn' => ['iconSystemName' => 'arrow.right.to.line.compact', 'hidesRoutePlanning' => false],
    'checkOut' => ['iconSystemName' => 'arrow.left.to.line.compact', 'hidesRoutePlanning' => false],
    'flight' => ['iconSystemName' => 'airplane', 'hidesRoutePlanning' => true],
    'breakfast' => ['iconSystemName' => 'cup.and.saucer.fill', 'hidesRoutePlanning' => false],
    'hotel' => ['iconSystemName' => 'building.2.fill', 'hidesRoutePlanning' => false],
    'rentalCar' => ['iconSystemName' => 'car.fill', 'hidesRoutePlanning' => true],
    'lunch' => ['iconSystemName' => 'fork.knife', 'hidesRoutePlanning' => false],
    'route' => ['iconSystemName' => 'map.fill', 'hidesRoutePlanning' => true],
    'walk' => ['iconSystemName' => 'figure.walk', 'hidesRoutePlanning' => true],
    'train' => ['iconSystemName' => 'tram.fill', 'hidesRoutePlanning' => true],
];
$categoryTypeOptions = [
    'dinner' => $l->t('Dinner'),
    'activity' => $l->t('Activity'),
    'car' => $l->t('Car'),
    'bus' => $l->t('Bus'),
    'checkIn' => $l->t('Check-in'),
    'checkOut' => $l->t('Check-out'),
    'flight' => $l->t('Flight'),
    'breakfast' => $l->t('Breakfast'),
    'hotel' => $l->t('Hotel'),
    'rentalCar' => $l->t('Rental car'),
    'lunch' => $l->t('Lunch'),
    'route' => $l->t('Route'),
    'walk' => $l->t('Walk'),
    'train' => $l->t('Train'),
];
$paymentSymbolOptions = [
    ['iconSystemName' => 'banknote', 'emoji' => '💵'],
    ['iconSystemName' => 'creditcard', 'emoji' => '💳'],
    ['iconSystemName' => 'building.columns.fill', 'emoji' => '🏦'],
    ['iconSystemName' => 'gift.fill', 'emoji' => '🎁'],
    ['iconSystemName' => 'cart.fill', 'emoji' => '🛒'],
    ['iconSystemName' => 'ticket.fill', 'emoji' => '🎟️'],
    ['iconSystemName' => 'wallet.pass.fill', 'emoji' => '👛'],
];
$symbolEmoji = [];
foreach ($categoryTypeDefaults as $typeRaw => $typeDefaults) {
    $symbolEmoji[$typeDefaults['iconSystemName']] = $categorySymbolEmoji[$typeRaw];
}
foreach ($paymentSymbolOptions as $paymentSymbol) {
    $symbolEmoji[$paymentSymbol['iconSystemName']] = $paymentSymbol['emoji'];
}
/* Icon catalog for the symbol pickers: a curated set of iOS-compatible SF
 * Symbol names, grouped into tabs, each with a localized search label and a
 * default category type (used when a new category is created from an icon). */
$iconCatalogTabs = [
    'transport' => ['label' => $l->t('Transport'), 'icons' => [
        ['systemName' => 'airplane', 'emoji' => '✈️', 'typeRaw' => 'flight', 'labels' => ['de' => 'Flugzeug', 'en' => 'Airplane', 'es' => 'Avión', 'fr' => 'Avion', 'it' => 'Aereo']],
        ['systemName' => 'tram.fill', 'emoji' => '🚆', 'typeRaw' => 'train', 'labels' => ['de' => 'Straßenbahn', 'en' => 'Tram', 'es' => 'Tranvía', 'fr' => 'Tram', 'it' => 'Tram']],
        ['systemName' => 'bus.fill', 'emoji' => '🚌', 'typeRaw' => 'bus', 'labels' => ['de' => 'Bus', 'en' => 'Bus', 'es' => 'Bus', 'fr' => 'Bus', 'it' => 'Bus']],
        ['systemName' => 'car.fill', 'emoji' => '🚗', 'typeRaw' => 'car', 'labels' => ['de' => 'Auto', 'en' => 'Car', 'es' => 'Coche', 'fr' => 'Voiture', 'it' => 'Auto']],
        ['systemName' => 'bicycle', 'emoji' => '🚲', 'typeRaw' => 'route', 'labels' => ['de' => 'Fahrrad', 'en' => 'Bicycle', 'es' => 'Bicicleta', 'fr' => 'Vélo', 'it' => 'Bicicletta']],
        ['systemName' => 'figure.walk', 'emoji' => '🚶', 'typeRaw' => 'walk', 'labels' => ['de' => 'Zu Fuß', 'en' => 'Walk', 'es' => 'A pie', 'fr' => 'À pied', 'it' => 'A piedi']],
        ['systemName' => 'ship.fill', 'emoji' => '⛴️', 'typeRaw' => 'route', 'labels' => ['de' => 'Schiff', 'en' => 'Ship', 'es' => 'Barco', 'fr' => 'Bateau', 'it' => 'Nave']],
        ['systemName' => 'fuelpump.fill', 'emoji' => '⛽', 'typeRaw' => 'car', 'labels' => ['de' => 'Tankstelle', 'en' => 'Fuel station', 'es' => 'Gasolinera', 'fr' => 'Station-service', 'it' => 'Stazione di servizio']],
    ]],
    'accommodation' => ['label' => $l->t('Accommodation'), 'icons' => [
        ['systemName' => 'building.2.fill', 'emoji' => '🏨', 'typeRaw' => 'hotel', 'labels' => ['de' => 'Hotel', 'en' => 'Hotel', 'es' => 'Hotel', 'fr' => 'Hôtel', 'it' => 'Hotel']],
        ['systemName' => 'house.fill', 'emoji' => '🏠', 'typeRaw' => 'hotel', 'labels' => ['de' => 'Haus', 'en' => 'House', 'es' => 'Casa', 'fr' => 'Maison', 'it' => 'Casa']],
        ['systemName' => 'bed.double.fill', 'emoji' => '🛏️', 'typeRaw' => 'hotel', 'labels' => ['de' => 'Bett', 'en' => 'Bed', 'es' => 'Cama', 'fr' => 'Lit', 'it' => 'Letto']],
        ['systemName' => 'tent.fill', 'emoji' => '⛺', 'typeRaw' => 'activity', 'labels' => ['de' => 'Zelt', 'en' => 'Tent', 'es' => 'Tienda', 'fr' => 'Tente', 'it' => 'Tenda']],
        ['systemName' => 'arrow.right.to.line.compact', 'emoji' => '🛎️', 'typeRaw' => 'checkIn', 'labels' => ['de' => 'Check-in', 'en' => 'Check-in', 'es' => 'Check-in', 'fr' => 'Check-in', 'it' => 'Check-in']],
        ['systemName' => 'arrow.left.to.line.compact', 'emoji' => '🚪', 'typeRaw' => 'checkOut', 'labels' => ['de' => 'Check-out', 'en' => 'Check-out', 'es' => 'Check-out', 'fr' => 'Check-out', 'it' => 'Check-out']],
        ['systemName' => 'key.fill', 'emoji' => '🗝️', 'typeRaw' => 'activity', 'labels' => ['de' => 'Schlüssel', 'en' => 'Key', 'es' => 'Llave', 'fr' => 'Clé', 'it' => 'Chiave']],
    ]],
    'food' => ['label' => $l->t('Food & drink'), 'icons' => [
        ['systemName' => 'cup.and.saucer.fill', 'emoji' => '☕', 'typeRaw' => 'breakfast', 'labels' => ['de' => 'Kaffee', 'en' => 'Coffee', 'es' => 'Café', 'fr' => 'Café', 'it' => 'Caffè']],
        ['systemName' => 'fork.knife', 'emoji' => '🍽️', 'typeRaw' => 'lunch', 'labels' => ['de' => 'Essen', 'en' => 'Meal', 'es' => 'Comida', 'fr' => 'Repas', 'it' => 'Pasto']],
        ['systemName' => 'fork.knife.circle.fill', 'emoji' => '🍴', 'typeRaw' => 'dinner', 'labels' => ['de' => 'Abendessen', 'en' => 'Dinner', 'es' => 'Cena', 'fr' => 'Dîner', 'it' => 'Cena']],
        ['systemName' => 'wineglass', 'emoji' => '🍷', 'typeRaw' => 'dinner', 'labels' => ['de' => 'Wein', 'en' => 'Wine', 'es' => 'Vino', 'fr' => 'Vin', 'it' => 'Vino']],
        ['systemName' => 'mug.fill', 'emoji' => '🍺', 'typeRaw' => 'dinner', 'labels' => ['de' => 'Bier', 'en' => 'Beer', 'es' => 'Cerveza', 'fr' => 'Bière', 'it' => 'Birra']],
        ['systemName' => 'birthday.cake', 'emoji' => '🎂', 'typeRaw' => 'activity', 'labels' => ['de' => 'Kuchen', 'en' => 'Cake', 'es' => 'Tarta', 'fr' => 'Gâteau', 'it' => 'Torta']],
        ['systemName' => 'popcorn.fill', 'emoji' => '🍿', 'typeRaw' => 'activity', 'labels' => ['de' => 'Kino', 'en' => 'Popcorn', 'es' => 'Palomitas', 'fr' => 'Pop-corn', 'it' => 'Popcorn']],
    ]],
    'activities' => ['label' => $l->t('Activities'), 'icons' => [
        ['systemName' => 'sparkles', 'emoji' => '✨', 'typeRaw' => 'activity', 'labels' => ['de' => 'Aktivität', 'en' => 'Activity', 'es' => 'Actividad', 'fr' => 'Activité', 'it' => 'Attività']],
        ['systemName' => 'ticket.fill', 'emoji' => '🎟️', 'typeRaw' => 'activity', 'labels' => ['de' => 'Ticket', 'en' => 'Ticket', 'es' => 'Billete', 'fr' => 'Billet', 'it' => 'Biglietto']],
        ['systemName' => 'camera.fill', 'emoji' => '📷', 'typeRaw' => 'activity', 'labels' => ['de' => 'Kamera', 'en' => 'Camera', 'es' => 'Cámara', 'fr' => 'Appareil photo', 'it' => 'Fotocamera']],
        ['systemName' => 'gift.fill', 'emoji' => '🎁', 'typeRaw' => 'activity', 'labels' => ['de' => 'Geschenk', 'en' => 'Gift', 'es' => 'Regalo', 'fr' => 'Cadeau', 'it' => 'Regalo']],
        ['systemName' => 'theatermasks.fill', 'emoji' => '🎭', 'typeRaw' => 'activity', 'labels' => ['de' => 'Theater', 'en' => 'Theater', 'es' => 'Teatro', 'fr' => 'Théâtre', 'it' => 'Teatro']],
        ['systemName' => 'music.note', 'emoji' => '🎵', 'typeRaw' => 'activity', 'labels' => ['de' => 'Musik', 'en' => 'Music', 'es' => 'Música', 'fr' => 'Musique', 'it' => 'Musica']],
        ['systemName' => 'film.fill', 'emoji' => '🎬', 'typeRaw' => 'activity', 'labels' => ['de' => 'Film', 'en' => 'Film', 'es' => 'Cine', 'fr' => 'Cinéma', 'it' => 'Film']],
        ['systemName' => 'party.popper.fill', 'emoji' => '🎉', 'typeRaw' => 'activity', 'labels' => ['de' => 'Feiern', 'en' => 'Party', 'es' => 'Fiesta', 'fr' => 'Fête', 'it' => 'Festa']],
        ['systemName' => 'sun.max.fill', 'emoji' => '☀️', 'typeRaw' => 'activity', 'labels' => ['de' => 'Sonne', 'en' => 'Sun', 'es' => 'Sol', 'fr' => 'Soleil', 'it' => 'Sole']],
        ['systemName' => 'moon.stars.fill', 'emoji' => '🌙', 'typeRaw' => 'activity', 'labels' => ['de' => 'Mond', 'en' => 'Moon', 'es' => 'Luna', 'fr' => 'Lune', 'it' => 'Luna']],
        ['systemName' => 'beach.umbrella.fill', 'emoji' => '🏖️', 'typeRaw' => 'activity', 'labels' => ['de' => 'Strand', 'en' => 'Beach', 'es' => 'Playa', 'fr' => 'Plage', 'it' => 'Spiaggia']],
        ['systemName' => 'tree.fill', 'emoji' => '🌳', 'typeRaw' => 'activity', 'labels' => ['de' => 'Natur', 'en' => 'Nature', 'es' => 'Naturaleza', 'fr' => 'Nature', 'it' => 'Natura']],
        ['systemName' => 'binoculars.fill', 'emoji' => '🔭', 'typeRaw' => 'activity', 'labels' => ['de' => 'Sightseeing', 'en' => 'Sightseeing', 'es' => 'Turismo', 'fr' => 'Tourisme', 'it' => 'Turismo']],
        ['systemName' => 'text.book.closed.fill', 'emoji' => '📚', 'typeRaw' => 'activity', 'labels' => ['de' => 'Bücher', 'en' => 'Books', 'es' => 'Libros', 'fr' => 'Livres', 'it' => 'Libri']],
        ['systemName' => 'star.fill', 'emoji' => '⭐', 'typeRaw' => 'activity', 'labels' => ['de' => 'Favorit', 'en' => 'Star', 'es' => 'Estrella', 'fr' => 'Étoile', 'it' => 'Stella']],
        ['systemName' => 'heart.fill', 'emoji' => '❤️', 'typeRaw' => 'activity', 'labels' => ['de' => 'Herz', 'en' => 'Heart', 'es' => 'Corazón', 'fr' => 'Cœur', 'it' => 'Cuore']],
        ['systemName' => 'sportscourt.fill', 'emoji' => '🏀', 'typeRaw' => 'activity', 'labels' => ['de' => 'Sport', 'en' => 'Sport', 'es' => 'Deporte', 'fr' => 'Sport', 'it' => 'Sport']],
        ['systemName' => 'trophy.fill', 'emoji' => '🏆', 'typeRaw' => 'activity', 'labels' => ['de' => 'Sieg', 'en' => 'Trophy', 'es' => 'Trofeo', 'fr' => 'Trophée', 'it' => 'Trofeo']],
    ]],
    'shopping' => ['label' => $l->t('Shopping & finance'), 'icons' => [
        ['systemName' => 'creditcard', 'emoji' => '💳', 'typeRaw' => 'activity', 'labels' => ['de' => 'Kreditkarte', 'en' => 'Card', 'es' => 'Tarjeta', 'fr' => 'Carte', 'it' => 'Carta']],
        ['systemName' => 'banknote', 'emoji' => '💵', 'typeRaw' => 'activity', 'labels' => ['de' => 'Bargeld', 'en' => 'Cash', 'es' => 'Efectivo', 'fr' => 'Espèces', 'it' => 'Contanti']],
        ['systemName' => 'building.columns.fill', 'emoji' => '🏦', 'typeRaw' => 'activity', 'labels' => ['de' => 'Bank', 'en' => 'Bank', 'es' => 'Banco', 'fr' => 'Banque', 'it' => 'Banca']],
        ['systemName' => 'cart.fill', 'emoji' => '🛒', 'typeRaw' => 'activity', 'labels' => ['de' => 'Einkauf', 'en' => 'Shopping', 'es' => 'Compras', 'fr' => 'Courses', 'it' => 'Spesa']],
        ['systemName' => 'wallet.pass.fill', 'emoji' => '👛', 'typeRaw' => 'activity', 'labels' => ['de' => 'Geldbörse', 'en' => 'Wallet', 'es' => 'Cartera', 'fr' => 'Portefeuille', 'it' => 'Portafoglio']],
        ['systemName' => 'bag.fill', 'emoji' => '👜', 'typeRaw' => 'activity', 'labels' => ['de' => 'Tasche', 'en' => 'Bag', 'es' => 'Bolsa', 'fr' => 'Sac', 'it' => 'Borsa']],
        ['systemName' => 'shippingbox.fill', 'emoji' => '📦', 'typeRaw' => 'activity', 'labels' => ['de' => 'Paket', 'en' => 'Package', 'es' => 'Paquete', 'fr' => 'Colis', 'it' => 'Pacco']],
        ['systemName' => 'tag', 'emoji' => '🏷️', 'typeRaw' => 'activity', 'labels' => ['de' => 'Etikett', 'en' => 'Tag', 'es' => 'Etiqueta', 'fr' => 'Étiquette', 'it' => 'Etichetta']],
    ]],
    'travel' => ['label' => $l->t('Travel & general'), 'icons' => [
        ['systemName' => 'backpack.fill', 'emoji' => '🎒', 'typeRaw' => 'activity', 'labels' => ['de' => 'Rucksack', 'en' => 'Backpack', 'es' => 'Mochila', 'fr' => 'Sac à dos', 'it' => 'Zaino']],
        ['systemName' => 'suitcase.rolling.fill', 'emoji' => '🧳', 'typeRaw' => 'activity', 'labels' => ['de' => 'Gepäck', 'en' => 'Luggage', 'es' => 'Equipaje', 'fr' => 'Bagages', 'it' => 'Bagaglio']],
        ['systemName' => 'map.fill', 'emoji' => '🗺️', 'typeRaw' => 'route', 'labels' => ['de' => 'Karte', 'en' => 'Map', 'es' => 'Mapa', 'fr' => 'Carte', 'it' => 'Mappa']],
        ['systemName' => 'mappin.and.ellipse', 'emoji' => '📍', 'typeRaw' => 'route', 'labels' => ['de' => 'Ort', 'en' => 'Place', 'es' => 'Lugar', 'fr' => 'Lieu', 'it' => 'Luogo']],
        ['systemName' => 'globe', 'emoji' => '🌍', 'typeRaw' => 'route', 'labels' => ['de' => 'Welt', 'en' => 'World', 'es' => 'Mundo', 'fr' => 'Monde', 'it' => 'Mondo']],
        ['systemName' => 'photo.fill', 'emoji' => '🖼️', 'typeRaw' => 'activity', 'labels' => ['de' => 'Foto', 'en' => 'Photo', 'es' => 'Foto', 'fr' => 'Photo', 'it' => 'Foto']],
        ['systemName' => 'phone.fill', 'emoji' => '📞', 'typeRaw' => 'activity', 'labels' => ['de' => 'Telefon', 'en' => 'Phone', 'es' => 'Teléfono', 'fr' => 'Téléphone', 'it' => 'Telefono']],
        ['systemName' => 'envelope.fill', 'emoji' => '✉️', 'typeRaw' => 'activity', 'labels' => ['de' => 'E-Mail', 'en' => 'Email', 'es' => 'Correo', 'fr' => 'E-mail', 'it' => 'Email']],
        ['systemName' => 'calendar', 'emoji' => '📅', 'typeRaw' => 'activity', 'labels' => ['de' => 'Termin', 'en' => 'Calendar', 'es' => 'Calendario', 'fr' => 'Calendrier', 'it' => 'Calendario']],
        ['systemName' => 'clock.fill', 'emoji' => '🕐', 'typeRaw' => 'activity', 'labels' => ['de' => 'Uhrzeit', 'en' => 'Clock', 'es' => 'Hora', 'fr' => 'Heure', 'it' => 'Ora']],
        ['systemName' => 'alarm.fill', 'emoji' => '⏰', 'typeRaw' => 'activity', 'labels' => ['de' => 'Wecker', 'en' => 'Alarm', 'es' => 'Alarma', 'fr' => 'Alarme', 'it' => 'Sveglia']],
        ['systemName' => 'clipboard.fill', 'emoji' => '📋', 'typeRaw' => 'activity', 'labels' => ['de' => 'Notizen', 'en' => 'Notes', 'es' => 'Notas', 'fr' => 'Notes', 'it' => 'Note']],
        ['systemName' => 'bookmark.fill', 'emoji' => '🔖', 'typeRaw' => 'activity', 'labels' => ['de' => 'Lesezeichen', 'en' => 'Bookmark', 'es' => 'Marcador', 'fr' => 'Signet', 'it' => 'Segnalibro']],
        ['systemName' => 'bubble.left.and.bubble.right.fill', 'emoji' => '💬', 'typeRaw' => 'activity', 'labels' => ['de' => 'Chat', 'en' => 'Chat', 'es' => 'Chat', 'fr' => 'Discussion', 'it' => 'Chat']],
        ['systemName' => 'questionmark.circle', 'emoji' => '❓', 'typeRaw' => 'activity', 'labels' => ['de' => 'Frage', 'en' => 'Question', 'es' => 'Pregunta', 'fr' => 'Question', 'it' => 'Domanda']],
        ['systemName' => 'info.circle', 'emoji' => 'ℹ️', 'typeRaw' => 'activity', 'labels' => ['de' => 'Info', 'en' => 'Info', 'es' => 'Info', 'fr' => 'Info', 'it' => 'Info']],
        ['systemName' => 'exclamationmark.triangle.fill', 'emoji' => '⚠️', 'typeRaw' => 'activity', 'labels' => ['de' => 'Warnung', 'en' => 'Warning', 'es' => 'Aviso', 'fr' => 'Avertissement', 'it' => 'Avviso']],
        ['systemName' => 'flag.fill', 'emoji' => '🚩', 'typeRaw' => 'activity', 'labels' => ['de' => 'Flagge', 'en' => 'Flag', 'es' => 'Bandera', 'fr' => 'Drapeau', 'it' => 'Bandiera']],
        ['systemName' => 'ellipsis.circle', 'emoji' => '⚪', 'typeRaw' => 'activity', 'labels' => ['de' => 'Sonstiges', 'en' => 'Other', 'es' => 'Otro', 'fr' => 'Autre', 'it' => 'Altro']],
        ['systemName' => 'checkmark.circle.fill', 'emoji' => '✅', 'typeRaw' => 'activity', 'labels' => ['de' => 'Erledigt', 'en' => 'Done', 'es' => 'Hecho', 'fr' => 'Terminé', 'it' => 'Fatto']],
        ['systemName' => 'iphone', 'emoji' => '📱', 'typeRaw' => 'activity', 'labels' => ['de' => 'Handy', 'en' => 'Mobile', 'es' => 'Móvil', 'fr' => 'Mobile', 'it' => 'Cellulare']],
        ['systemName' => 'paintpalette.fill', 'emoji' => '🎨', 'typeRaw' => 'activity', 'labels' => ['de' => 'Kunst', 'en' => 'Art', 'es' => 'Arte', 'fr' => 'Art', 'it' => 'Arte']],
        ['systemName' => 'wrench.and.screwdriver.fill', 'emoji' => '🔧', 'typeRaw' => 'activity', 'labels' => ['de' => 'Werkzeug', 'en' => 'Tools', 'es' => 'Herramientas', 'fr' => 'Outils', 'it' => 'Attrezzi']],
        ['systemName' => 'drop.fill', 'emoji' => '💧', 'typeRaw' => 'activity', 'labels' => ['de' => 'Wasser', 'en' => 'Water', 'es' => 'Agua', 'fr' => 'Eau', 'it' => 'Acqua']],
    ]],
];
$iconLangCode = strtolower((string)$l->getLanguageCode());
$iconLang = in_array(substr($iconLangCode, 0, 2), ['de', 'en', 'es', 'fr', 'it'], true) ? substr($iconLangCode, 0, 2) : 'en';
/* Locale-aware amounts: decimal and thousands separators follow the
 * installation language (de/es/it: 1.234,56; fr: 1 234,56; en: 1,234.56).
 * The budget input fields stay machine-formatted because the browser
 * renders type="number" inputs according to the user locale anyway. */
$formatAmount = static function ($value) use ($iconLang): string {
    if ($iconLang === 'en') {
        return number_format((float)$value, 2, '.', ',');
    }
    if ($iconLang === 'fr') {
        return number_format((float)$value, 2, ',', "\u{00A0}");
    }
    return number_format((float)$value, 2, ',', '.');
};
/* Conversion rates: locale decimal separator, up to 10 fraction digits,
 * no grouping separator and no trailing zeros (0.92 renders as 0,92 in
 * German), matching the iOS rate formatting of the currency manager. */
$formatRate = static function ($value) use ($iconLang): string {
    if (!is_numeric($value)) {
        return '';
    }
    $text = number_format(round((float)$value, 10), 10, '.', '');
    $text = rtrim(rtrim($text, '0'), '.');
    if ($text === '') {
        $text = '0';
    }
    return $iconLang === 'en' ? $text : str_replace('.', ',', $text);
};
/* Conversion factor of a currency into the main currency: 1 for the main
 * currency itself and for items without a currency, null when no valid
 * rate is configured. Items without a rate contribute their raw amount to
 * the main-currency totals and are flagged for the incomplete-data hint,
 * mirroring the iOS costInMainCurrency behavior. */
$rateForCurrency = static function (string $currency) use ($currencyRates, $primaryCurrency): ?float {
    if ($currency === '' || $currency === $primaryCurrency) {
        return 1.0;
    }
    return $currencyRates[$currency] ?? null;
};
foreach ($iconCatalogTabs as $iconCatalogTab) {
    foreach ($iconCatalogTab['icons'] as $iconCatalogEntry) {
        $symbolEmoji[$iconCatalogEntry['systemName']] = $iconCatalogEntry['emoji'];
    }
}
/* Renders the inside of an icon menu: search field, tab row and the icon
 * grid. Mode "systemName" stores the symbol name (edit forms, payment modes);
 * mode "type" stores the category type the icon stands for (add form). */
$renderIconMenu = static function (string $symbolMode, $selected) use ($l, $iconCatalogTabs, $iconLang, $categoryTypeDefaults): void {
    ?>
    <input type="search" data-teamtrip-icon-search autocomplete="off" placeholder="<?php p($l->t('Search')); ?>" aria-label="<?php p($l->t('Search')); ?>">
    <div class="teamtrip-icon-tabs" data-teamtrip-icon-tabs>
        <?php $iconFirstTab = true; ?>
        <?php foreach ($iconCatalogTabs as $iconTabId => $iconTab): ?>
            <button type="button" class="teamtrip-icon-tab<?php if ($iconFirstTab): ?> is-active<?php endif; ?>" data-teamtrip-icon-tab="<?php p($iconTabId); ?>"><?php p($iconTab['label']); ?></button>
            <?php $iconFirstTab = false; ?>
        <?php endforeach; ?>
    </div>
    <div class="teamtrip-icon-grid">
        <?php foreach ($iconCatalogTabs as $iconTabId => $iconTab): ?>
            <?php foreach ($iconTab['icons'] as $iconEntry): ?>
                <?php
                $iconSymbol = $symbolMode === 'type' ? $iconEntry['typeRaw'] : $iconEntry['systemName'];
                $iconLabel = $iconEntry['labels'][$iconLang] ?? $iconEntry['labels']['en'];
                $iconSelected = false;
                if ($symbolMode === 'type') {
                    $iconSelected = ($categoryTypeDefaults[$iconEntry['typeRaw']]['iconSystemName'] ?? '') === $iconEntry['systemName'];
                } elseif (is_string($selected) && $selected !== '') {
                    $iconSelected = strtolower($selected) === strtolower($iconEntry['systemName']);
                }
                ?>
                <button type="button" class="teamtrip-symbol-option<?php if ($iconSelected): ?> is-selected<?php endif; ?>" data-teamtrip-symbol="<?php p($iconSymbol); ?>" data-teamtrip-tab="<?php p($iconTabId); ?>" data-search="<?php p($iconLabel . ' ' . $iconEntry['systemName'] . ' ' . $iconEntry['typeRaw']); ?>" title="<?php p($iconLabel); ?>" aria-label="<?php p($iconLabel); ?>" aria-pressed="<?php if ($iconSelected): ?>true<?php else: ?>false<?php endif; ?>"><span aria-hidden="true"><?php p($iconEntry['emoji']); ?></span></button>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </div>
    <?php
};
$resolveEntityIcon = static function ($entry, string $name, string $kind) use ($entryIcon, $symbolEmoji): string {
    if (is_array($entry)) {
        $systemName = is_scalar($entry['iconSystemName'] ?? null) ? trim((string)$entry['iconSystemName']) : '';
        if ($systemName !== '' && isset($symbolEmoji[$systemName])) {
            return $symbolEmoji[$systemName];
        }
    }
    $stored = $entryIcon($entry, '');
    if ($stored !== '' && preg_match('/[^\x00-\x7F]/u', $stored) === 1) {
        return $stored;
    }

    $haystack = mb_strtolower($name . ' ' . $stored, 'UTF-8');
    $maps = $kind === 'payment'
        ? [
            ['card', 'karte', 'credit', 'debit', '💳'],
            ['cash', 'bar', 'bargeld', '💵'],
            ['bank', 'transfer', 'überweisung', 'ueberweisung', '🏦'],
            ['paypal', 'wallet', 'apple pay', '📱'],
        ]
        : [
            ['hotel', 'unterkunft', 'accommodation', 'bed', '🛏️'],
            ['restaurant', 'essen', 'food', 'meal', 'fork', '🍽️'],
            ['frühstück', 'breakfast', 'coffee', '☕'],
            ['flug', 'flight', 'plane', 'airplane', '✈️'],
            ['zug', 'train', 'tram', '🚆'],
            ['bus', 'public transport', 'öffis', '🚌'],
            ['auto', 'car', 'taxi', '🚗'],
            ['fähre', 'ferry', 'ship', '⛴️'],
            ['aktivität', 'activity', 'event', 'ticket', '🎟️'],
            ['kultur', 'culture', 'museum', '🏛️'],
            ['einkauf', 'shopping', 'shop', '🛍️'],
            ['gebühr', 'fee', 'money', '💶'],
        ];
    foreach ($maps as $mapping) {
        $icon = array_pop($mapping);
        foreach ($mapping as $needle) {
            if (str_contains($haystack, $needle)) {
                return $icon;
            }
        }
    }
    return $kind === 'payment' ? '💳' : '✦';
};
$categoryLookup = [];
foreach ($categories as $index => $category) {
    $name = $entryName($category, ['name', 'title', 'label'], $l->t('Unnamed category'));
    $entity = [
        'key' => 'category-' . $index,
        'name' => $name,
        'icon' => $resolveEntityIcon($category, $name, 'category'),
    ];
    foreach (array_merge($entryIdentifiers($category), [mb_strtolower($name, 'UTF-8')]) as $alias) {
        $categoryLookup[$alias] = $entity;
    }
}
$travelerLookup = [];
foreach ($travelers as $index => $traveler) {
    $name = $entryName($traveler, ['name', 'title', 'label'], $l->t('Unnamed traveler'));
    $entity = ['key' => 'traveler-' . $index, 'name' => $name];
    foreach (array_merge($entryIdentifiers($traveler), [mb_strtolower($name, 'UTF-8')]) as $alias) {
        $travelerLookup[$alias] = $entity;
    }
}

$costTotals = [];
$totalInMainCurrency = 0.0;
$hasConvertedCosts = false;
$categoryCosts = [];
$travelerCosts = [];
$activityGroups = [];
$usedCategoryRefs = [];
$usedPaymentModeRefs = [];
$usedNameRefs = [];
$usedCurrencyRefs = [];
$dataWarnings = [
    'missingCategory' => 0,
    'unknownCategory' => 0,
    'unknownTraveler' => 0,
    'missingCurrency' => 0,
    'missingCurrencyRate' => 0,
];
$categoryReferenceKeys = ['categoryId', 'categoryUUID', 'categoryUuid', 'category', 'categoryName', 'typeRaw', 'type'];
$travelerReferenceKeys = ['travelerId', 'travelerUUID', 'travelerUuid', 'memberId', 'memberUUID', 'paidById', 'payerId', 'payerUUID', 'traveler'];
foreach ($_['items'] as $item) {
    $start = $parseLocalDateTime($item['fromAt'] ?? null, $item['fromTimeZoneId'] ?? null);
    $endValue = $item['toAt'] ?? ($item['endAt'] ?? ($item['untilAt'] ?? null));
    $endTimeZone = $item['toTimeZoneId'] ?? ($item['endTimeZoneId'] ?? ($item['fromTimeZoneId'] ?? null));
    $end = $parseLocalDateTime($endValue, $endTimeZone);
    $groupKey = $start?->format('Y-m-d') ?? 'undated';
    if (!isset($activityGroups[$groupKey])) {
        $activityGroups[$groupKey] = [
            'label' => $start !== null ? $formatDay($start) : $l->t('Without date'),
            'items' => [],
        ];
    }
    $activityGroups[$groupKey]['items'][] = [
        'item' => $item,
        'start' => $start,
        'end' => $end,
        'duration' => $formatDuration($start, $end, $item['durationMinutes'] ?? ($item['duration'] ?? null)),
    ];

    $usedCategoryRef = $scalarText($item['categoryId'] ?? '');
    if ($usedCategoryRef !== '') {
        $usedCategoryRefs[mb_strtolower($usedCategoryRef, 'UTF-8')] = true;
    }
    $usedCategoryNameRef = $itemReference($item, ['category', 'categoryName']);
    if ($usedCategoryNameRef !== '') {
        $usedCategoryRefs[$usedCategoryNameRef] = true;
    }
    $usedPaymentModeRef = $scalarText($item['paymentModeId'] ?? '');
    if ($usedPaymentModeRef !== '') {
        $usedPaymentModeRefs[mb_strtolower($usedPaymentModeRef, 'UTF-8')] = true;
    }
    $usedNameRef = $scalarText($item['paidBy'] ?? '');
    if ($usedNameRef !== '') {
        $usedNameRefs[mb_strtolower($usedNameRef, 'UTF-8')] = true;
    }
    $usedPaidFor = is_array($item['paidFor'] ?? null) ? $item['paidFor'] : [];
    foreach ($usedPaidFor as $usedPaidForName) {
        $usedPaidForName = $scalarText($usedPaidForName);
        if ($usedPaidForName !== '') {
            $usedNameRefs[mb_strtolower($usedPaidForName, 'UTF-8')] = true;
        }
    }

    $amount = is_numeric($item['cost'] ?? null) ? (float)$item['cost'] : 0.0;
    $currency = $extractCurrencyCode($item['currencyCode'] ?? '');
    if ($currency === '') {
        $currency = $extractCurrencyCode($item['currency'] ?? $primaryCurrency);
    }
    if ($currency === '' && $amount != 0.0) {
        ++$dataWarnings['missingCurrency'];
    }
    $addCurrency($currency);
    $costTotals[$currency] = ($costTotals[$currency] ?? 0.0) + $amount;
    $itemRate = $rateForCurrency($currency);
    if ($amount == 0.0) {
        continue;
    }
    if ($currency !== '' && $itemRate === null) {
        ++$dataWarnings['missingCurrencyRate'];
    }
    if ($currency !== '' && $currency !== $primaryCurrency) {
        $usedCurrencyRefs[$currency] = true;
        $hasConvertedCosts = true;
    } elseif ($currency !== '') {
        $usedCurrencyRefs[$currency] = true;
    }
    $totalInMainCurrency += $amount * ($itemRate ?? 1.0);

    $categoryReference = $itemReference($item, $categoryReferenceKeys);
    if ($categoryReference === '') {
        ++$dataWarnings['missingCategory'];
        $categoryEntity = ['key' => 'unassigned', 'name' => $l->t('Unassigned'), 'icon' => '○'];
    } elseif (isset($categoryLookup[$categoryReference])) {
        $categoryEntity = $categoryLookup[$categoryReference];
    } else {
        ++$dataWarnings['unknownCategory'];
        $categoryEntity = ['key' => 'unknown', 'name' => $l->t('Unknown category'), 'icon' => '?'];
    }
    $categoryKey = $categoryEntity['key'];
    $categoryCosts[$categoryKey] ??= ['name' => $categoryEntity['name'], 'icon' => $categoryEntity['icon'], 'totals' => [], 'main' => 0.0];
    $categoryCosts[$categoryKey]['totals'][$currency] = ($categoryCosts[$categoryKey]['totals'][$currency] ?? 0.0) + $amount;
    $categoryCosts[$categoryKey]['main'] += $amount * ($itemRate ?? 1.0);

    $travelerReference = $itemReference($item, $travelerReferenceKeys);
    if ($travelerReference !== '') {
        if (isset($travelerLookup[$travelerReference])) {
            $travelerEntity = $travelerLookup[$travelerReference];
            $travelerKey = $travelerEntity['key'];
            $travelerCosts[$travelerKey] ??= ['name' => $travelerEntity['name'], 'totals' => [], 'main' => 0.0];
            $travelerCosts[$travelerKey]['totals'][$currency] = ($travelerCosts[$travelerKey]['totals'][$currency] ?? 0.0) + $amount;
            $travelerCosts[$travelerKey]['main'] += $amount * ($itemRate ?? 1.0);
        } else {
            ++$dataWarnings['unknownTraveler'];
        }
    }
}
if (isset($activityGroups['undated'])) {
    $undated = $activityGroups['undated'];
    unset($activityGroups['undated']);
    $activityGroups['undated'] = $undated;
}
/* Mirrors the iOS summary flag: true when at least one cost was recorded in
 * an additional currency and was therefore converted for the totals. */
$usesAdditionalCurrencies = $hasConvertedCosts;
$dataWarningCount = array_sum($dataWarnings);
$budgetTotals = [];
$addBudget = static function ($amount, string $currency = '') use (&$budgetTotals, $primaryCurrency): void {
    if (!is_numeric($amount) || (float)$amount <= 0) {
        return;
    }
    $code = $currency !== '' ? $currency : $primaryCurrency;
    $budgetTotals[$code] = ($budgetTotals[$code] ?? 0.0) + (float)$amount;
};
if (is_numeric($budgetSource)) {
    $addBudget($budgetSource);
} elseif (is_array($budgetSource)) {
    foreach ($budgetSource as $key => $budget) {
        $keyCurrency = $extractCurrencyCode($key);
        if (is_numeric($budget)) {
            $addBudget($budget, $keyCurrency);
            continue;
        }
        if (!is_array($budget)) {
            continue;
        }
        $amount = $budget['amount'] ?? ($budget['budget'] ?? ($budget['limit'] ?? ($budget['value'] ?? null)));
        $currency = $extractCurrencyCode($budget) ?: $keyCurrency;
        $addBudget($amount, $currency);
        $addCurrency($currency);
    }
}
$currencies = array_keys($currencyCodes);
$departure = $parseLocalDateTime($trip['departureAt'] ?? null, $trip['departureTimeZoneId'] ?? null);
$arrival = $parseLocalDateTime($trip['arriveHomeAt'] ?? null, $trip['arriveHomeTimeZoneId'] ?? null);
$now = new \DateTimeImmutable('now');
$tripStatus = ['label' => $l->t('Date not specified'), 'detail' => ''];
if ($departure !== null && $now < $departure) {
    $days = max(0, (int)ceil(($departure->getTimestamp() - $now->getTimestamp()) / 86400));
    $tripStatus = [
        'label' => $l->t('Upcoming'),
        'detail' => $days === 0 ? $l->t('Starts today') : $l->t('Starts in %s days', [(string)$days]),
    ];
} elseif ($departure !== null && ($arrival === null || $now <= $arrival)) {
    $tripStatus = ['label' => $l->t('In progress'), 'detail' => $l->t('The trip is currently underway.')];
} elseif ($arrival !== null && $now > $arrival) {
    $tripStatus = ['label' => $l->t('Past'), 'detail' => $l->t('The trip has ended.')];
}
$shareNotices = [
    'saved' => ['success', $l->t('The share was saved.')],
    'removed' => ['success', $l->t('The share was removed.')],
    'invalid-user' => ['error', $l->t('Select a valid Nextcloud user.')],
    'invalid-role' => ['error', $l->t('Select a valid permission.')],
];
$canManage = (bool)($_['canManage'] ?? false);
$isOwner = (bool)($_['isOwner'] ?? false);
$budgetAmounts = [];
if (is_array($budgetSource)) {
    foreach ($budgetSource as $budget) {
        if (!is_array($budget) || !isset($budget['categoryId'])) {
            continue;
        }
        $budgetCategoryId = strtolower($scalarText($budget['categoryId']));
        $budgetAmount = is_numeric($budget['amount'] ?? null) ? (float)$budget['amount'] : 0.0;
        if ($budgetCategoryId !== '') {
            $budgetAmounts[$budgetCategoryId] = $budgetAmount;
        }
    }
}
$manageCurrencyOptions = [
    'AED', 'ARS', 'AUD', 'BDT', 'BGN', 'BHD', 'BRL', 'CAD', 'CHF', 'CLP',
    'COP', 'CZK', 'DKK', 'DZD', 'EGP', 'EUR', 'GBP', 'HKD', 'HRK', 'HUF',
    'IDR', 'ILS', 'INR', 'ISK', 'JOD', 'JPY', 'KES', 'KRW', 'KWD', 'MAD',
    'MDL', 'MXN', 'MYR', 'NGN', 'NOK', 'NZD', 'OMR', 'PEN', 'PHP', 'PKR',
    'PLN', 'QAR', 'RON', 'RSD', 'RUB', 'SAR', 'SEK', 'SGD', 'THB', 'TND',
    'TRY', 'TWD', 'UAH', 'USD', 'VND', 'ZAR',
];
if ($primaryCurrency !== '' && !in_array($primaryCurrency, $manageCurrencyOptions, true)) {
    array_unshift($manageCurrencyOptions, $primaryCurrency);
}
$entityError = $l->t('The change could not be saved. Please try again.');
$blockedError = $l->t('This entry is used by activities and cannot be removed.');
$inUseHint = $l->t('In use');
$currencyInUseHint = $l->t('In use by activities.');
$invalidRateError = $l->t('The rate must be a positive number.');
$manageConfig = [
    'snapshot' => (string)($_['snapshotJson'] ?? ''),
    'revision' => (int)$_['revision'],
    'putApiUrl' => (string)($_['putApiUrl'] ?? ''),
    'deleteApiUrl' => (string)($_['deleteApiUrl'] ?? ''),
    'backUrl' => (string)$_['backUrl'],
    'categoryTypeDefaults' => $categoryTypeDefaults,
    'savedMessage' => $l->t('Changes saved.'),
    'invalidRateMessage' => $invalidRateError,
];
