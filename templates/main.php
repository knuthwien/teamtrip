<?php
/** @var array $_ */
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
$hasFilters = $_['scope'] !== 'all' || $_['query'] !== '';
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
$defaultCategoryNames = [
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
$defaultCategoryOrder = [
    'dinner' => 0, 'activity' => 1, 'car' => 2, 'bus' => 3, 'checkIn' => 4,
    'checkOut' => 5, 'flight' => 6, 'breakfast' => 7, 'hotel' => 8,
    'rentalCar' => 9, 'lunch' => 10, 'route' => 11, 'walk' => 12, 'train' => 13,
];
$defaultCategories = [];
foreach ($defaultCategoryOrder as $typeRaw => $order) {
    $defaultCategories[] = [
        'name' => $defaultCategoryNames[$typeRaw],
        'iconSystemName' => $categoryTypeDefaults[$typeRaw]['iconSystemName'],
        'hidesRoutePlanning' => $categoryTypeDefaults[$typeRaw]['hidesRoutePlanning'],
        'typeRaw' => $typeRaw,
        'order' => $order,
    ];
}
$defaultPaymentModes = [
    ['name' => $l->t('Cash'), 'iconSystemName' => 'banknote', 'order' => 0],
    ['name' => $l->t('Card'), 'iconSystemName' => 'creditcard', 'order' => 1],
];
$timezoneOptions = [
    'Europe/Vienna' => 'Europe/Vienna (CET)',
    'Europe/Berlin' => 'Europe/Berlin (CET)',
    'Europe/Zurich' => 'Europe/Zurich (CET)',
    'Europe/London' => 'Europe/London (GMT/BST)',
    'Europe/Dublin' => 'Europe/Dublin (GMT/IST)',
    'Europe/Lisbon' => 'Europe/Lisbon (WET)',
    'Europe/Madrid' => 'Europe/Madrid (CET)',
    'Europe/Paris' => 'Europe/Paris (CET)',
    'Europe/Brussels' => 'Europe/Brussels (CET)',
    'Europe/Amsterdam' => 'Europe/Amsterdam (CET)',
    'Europe/Rome' => 'Europe/Rome (CET)',
    'Europe/Stockholm' => 'Europe/Stockholm (CET)',
    'Europe/Oslo' => 'Europe/Oslo (CET)',
    'Europe/Copenhagen' => 'Europe/Copenhagen (CET)',
    'Europe/Helsinki' => 'Europe/Helsinki (EET)',
    'Europe/Warsaw' => 'Europe/Warsaw (CET)',
    'Europe/Prague' => 'Europe/Prague (CET)',
    'Europe/Budapest' => 'Europe/Budapest (CET)',
    'Europe/Bucharest' => 'Europe/Bucharest (EET)',
    'Europe/Athens' => 'Europe/Athens (EET)',
    'Europe/Istanbul' => 'Europe/Istanbul (TRT)',
    'America/New_York' => 'America/New_York (EST)',
    'America/Chicago' => 'America/Chicago (CST)',
    'America/Denver' => 'America/Denver (MST)',
    'America/Los_Angeles' => 'America/Los_Angeles (PST)',
    'America/Anchorage' => 'America/Anchorage (AKST)',
    'America/Toronto' => 'America/Toronto (EST)',
    'America/Vancouver' => 'America/Vancouver (PST)',
    'America/Mexico_City' => 'America/Mexico_City (CST)',
    'America/Sao_Paulo' => 'America/Sao_Paulo (BRT)',
    'America/Argentina/Buenos_Aires' => 'America/Argentina/Buenos_Aires (ART)',
    'Asia/Tokyo' => 'Asia/Tokyo (JST)',
    'Asia/Seoul' => 'Asia/Seoul (KST)',
    'Asia/Shanghai' => 'Asia/Shanghai (CST)',
    'Asia/Hong_Kong' => 'Asia/Hong_Kong (HKT)',
    'Asia/Singapore' => 'Asia/Singapore (SGT)',
    'Asia/Dubai' => 'Asia/Dubai (GST)',
    'Asia/Bangkok' => 'Asia/Bangkok (ICT)',
    'Australia/Sydney' => 'Australia/Sydney (AEST)',
    'Australia/Melbourne' => 'Australia/Melbourne (AEST)',
    'Pacific/Auckland' => 'Pacific/Auckland (NZST)',
    'Africa/Johannesburg' => 'Africa/Johannesburg (SAST)',
    'UTC' => 'UTC',
];
$currencyOptions = [
    'AED', 'ARS', 'AUD', 'BDT', 'BGN', 'BHD', 'BRL', 'CAD', 'CHF', 'CLP',
    'COP', 'CZK', 'DKK', 'DZD', 'EGP', 'EUR', 'GBP', 'HKD', 'HRK', 'HUF',
    'IDR', 'ILS', 'INR', 'ISK', 'JOD', 'JPY', 'KES', 'KRW', 'KWD', 'MAD',
    'MDL', 'MXN', 'MYR', 'NGN', 'NOK', 'NZD', 'OMR', 'PEN', 'PHP', 'PKR',
    'PLN', 'QAR', 'RON', 'RSD', 'RUB', 'SAR', 'SEK', 'SGD', 'THB', 'TND',
    'TRY', 'TWD', 'UAH', 'USD', 'VND', 'ZAR',
];
$createConfig = [
    'apiUrl' => $_['createApiUrlTemplate'],
    'redirectUrl' => $_['tripUrlTemplate'],
    'language' => $_['userLanguage'],
    'selfTravelerName' => $l->t('Me'),
    'defaultCategories' => $defaultCategories,
    'defaultPaymentModes' => $defaultPaymentModes,
];
?>
<div id="teamtrip-app" class="teamtrip-wrap teamtrip-overview">
    <header class="teamtrip-header teamtrip-overview-header">
        <div>
            <p class="teamtrip-eyebrow"><?php p($l->t('Trip overview')); ?></p>
            <h1>TeamTrip</h1>
            <p><?php p($l->t('Server status for synchronized and shared trips.')); ?></p>
        </div>
    </header>

    <section class="teamtrip-toolbar" aria-label="<?php p($l->t('Trip overview filters')); ?>">
        <form class="teamtrip-search" action="<?php p($_['indexUrl']); ?>" method="get" role="search">
            <?php if ($_['scope'] !== 'all'): ?>
                <input type="hidden" name="scope" value="<?php p($_['scope']); ?>">
            <?php endif; ?>
            <label class="teamtrip-visually-hidden" for="teamtrip-query"><?php p($l->t('Find a trip')); ?></label>
            <input id="teamtrip-query" name="q" type="search" value="<?php p($_['query']); ?>" placeholder="<?php p($l->t('Find a trip')); ?>" autocomplete="off">
            <button type="submit" class="teamtrip-small-button"><?php p($l->t('Search')); ?></button>
        </form>

        <nav class="teamtrip-scope" aria-label="<?php p($l->t('Trip overview filters')); ?>">
            <?php foreach (['all' => $l->t('All'), 'own' => $l->t('Own'), 'shared' => $l->t('Shared')] as $scope => $label): ?>
                <a href="<?php p($_['scopeUrls'][$scope]); ?>"
                   class="<?php p($_['scope'] === $scope ? 'is-active' : ''); ?>"
                   <?php if ($_['scope'] === $scope): ?>aria-current="page"<?php endif; ?>>
                    <span><?php p($label); ?></span>
                    <strong><?php p((string)$_['counts'][$scope]); ?></strong>
                </a>
            <?php endforeach; ?>
        </nav>
    </section>

    <section class="teamtrip-section teamtrip-panel teamtrip-create-panel" id="create" aria-labelledby="teamtrip-create-heading">
        <!-- teamtrip web build: 2026-12-15-0400-r3 -->
        <h2 id="teamtrip-create-heading"><?php p($l->t('New trip')); ?></h2>
        <div class="teamtrip-create-card">
            <form class="teamtrip-create-form" data-teamtrip-create data-teamtrip-error="<?php p($l->t('The change could not be saved. Please try again.')); ?>">
                <div class="teamtrip-create-row">
                    <div class="teamtrip-create-field teamtrip-create-field-title">
                        <label class="teamtrip-visually-hidden" for="teamtrip-create-title"><?php p($l->t('Trip title')); ?></label>
                        <input id="teamtrip-create-title" name="title" type="text" maxlength="255" required autocomplete="off" placeholder="<?php p($l->t('Trip title')); ?>">
                    </div>
                    <div class="teamtrip-create-field teamtrip-create-field-labeled">
                        <label for="teamtrip-create-currency"><?php p($l->t('Trip currency')); ?></label>
                        <select id="teamtrip-create-currency" name="currencyCode">
                            <?php foreach ($currencyOptions as $currencyCode): ?>
                                <option value="<?php p($currencyCode); ?>"<?php if ($currencyCode === 'EUR'): ?> selected<?php endif; ?>><?php p($currencyCode); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="teamtrip-create-row">
                    <div class="teamtrip-create-date-group">
                        <div class="teamtrip-create-field teamtrip-create-field-labeled teamtrip-create-field-date">
                            <label for="teamtrip-create-departure"><?php p($l->t('Departure from home')); ?></label>
                            <input id="teamtrip-create-departure" name="departureAt" type="datetime-local" title="<?php p($l->t('Departure from home')); ?>">
                        </div>
                        <div class="teamtrip-create-field teamtrip-create-field-labeled teamtrip-create-field-date">
                            <label for="teamtrip-create-arrival"><?php p($l->t('Arrival at home')); ?></label>
                            <input id="teamtrip-create-arrival" name="arriveHomeAt" type="datetime-local" title="<?php p($l->t('Arrival at home')); ?>">
                        </div>
                    </div>
                </div>
                <div class="teamtrip-create-row">
                    <div class="teamtrip-create-field teamtrip-create-field-labeled teamtrip-create-field-timezone">
                        <label for="teamtrip-create-timezone"><?php p($l->t('Home time zone')); ?></label>
                        <select id="teamtrip-create-timezone" name="homeTimeZoneId">
                            <?php foreach ($timezoneOptions as $tzValue => $tzLabel): ?>
                                <option value="<?php p($tzValue); ?>"<?php if ($tzValue === 'Europe/Vienna'): ?> selected<?php endif; ?>><?php p($tzLabel); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="teamtrip-create-field teamtrip-create-field-labeled teamtrip-create-field-timezone">
                        <label for="teamtrip-create-default-zone"><?php p($l->t('Default time zone')); ?></label>
                        <select id="teamtrip-create-default-zone" name="destinationTimeZoneId">
                            <option value=""><?php p($l->t('Same as home time zone')); ?></option>
                            <?php foreach ($timezoneOptions as $tzValue => $tzLabel): ?>
                                <option value="<?php p($tzValue); ?>"><?php p($tzLabel); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="teamtrip-small-button teamtrip-create-button"><?php p($l->t('Create trip')); ?></button>
                </div>
            </form>
            <p class="teamtrip-form-notice" data-teamtrip-manage-notice hidden></p>
        </div>
    </section>

    <?php if ($_['resultCount'] === 0): ?>
        <div class="teamtrip-empty">
            <h2><?php p($l->t($hasFilters ? 'No matching trips' : 'No synchronized trips yet')); ?></h2>
            <p><?php p($l->t($hasFilters ? 'Adjust your search or select another filter.' : 'Upload a trip from the TeamTrip iOS app. It will appear here immediately.')); ?></p>
            <?php if ($hasFilters): ?>
                <a class="teamtrip-secondary-action" href="<?php p($_['indexUrl']); ?>"><?php p($l->t('Clear filters')); ?></a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <?php foreach (['upcoming' => $l->t('Upcoming trips'), 'past' => $l->t('Past trips')] as $group => $heading): ?>
            <?php if (!empty($_['groups'][$group])): ?>
                <section class="teamtrip-section" aria-labelledby="teamtrip-<?php p($group); ?>">
                    <div class="teamtrip-section-heading">
                        <h2 id="teamtrip-<?php p($group); ?>"><?php p($heading); ?></h2>
                        <span><?php p((string)count($_['groups'][$group])); ?></span>
                    </div>
                    <div class="teamtrip-grid">
                        <?php foreach ($_['groups'][$group] as $trip): ?>
                            <a class="teamtrip-card" href="<?php p($trip['url']); ?>" aria-label="<?php p($l->t('Open trip %s', [$trip['title']])); ?>">
                                <div class="teamtrip-card-top">
                                    <div>
                                        <p class="teamtrip-card-kicker"><?php p($group === 'past' ? $l->t('Past') : $l->t('Upcoming')); ?></p>
                                        <h3><?php p($trip['title'] !== '' ? $trip['title'] : $l->t('Untitled trip')); ?></h3>
                                    </div>
                                    <span class="teamtrip-badge"><?php p($roleLabels[$trip['role']] ?? $trip['role']); ?></span>
                                </div>

                                <p class="teamtrip-card-period">
                                    <span><?php p($formatDateTime($trip['departureAt'] ?? null)); ?></span>
                                    <span aria-hidden="true">→</span>
                                    <span><?php p($formatDateTime($trip['arrivalAt'] ?? null)); ?></span>
                                </p>

                                <div class="teamtrip-card-facts">
                                    <div><strong><?php p((string)$trip['activityCount']); ?></strong><span><?php p($l->t('Activities')); ?></span></div>
                                    <div><strong><?php p((string)$trip['revision']); ?></strong><span><?php p($l->t('Revision')); ?></span></div>
                                </div>

                                <div class="teamtrip-card-footer">
                                    <span><strong><?php p($l->t('Owner')); ?>:</strong> <?php p($trip['owner']); ?></span>
                                    <span class="teamtrip-card-open" aria-hidden="true">›</span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>

    <script id="teamtrip-0300-config" type="application/json"><?php
        print_unescaped(json_encode($createConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT));
    ?></script>
</div>
