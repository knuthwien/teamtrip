<!-- teamtrip web build: 2026-12-15-0400-r3 -->
<?php require __DIR__ . '/trip-prepare.php'; ?>
<div id="teamtrip-app" class="teamtrip-wrap teamtrip-detail">
    <a class="teamtrip-back" href="<?php p($_['backUrl']); ?>">← <?php p($l->t('All trips')); ?></a>
    <header class="teamtrip-header teamtrip-detail-header">
        <div>
            <p class="teamtrip-eyebrow"><?php p($l->t('Trip details')); ?></p>
            <h1><?php p($_['title'] !== '' ? $_['title'] : $l->t('Untitled trip')); ?></h1>
            <p><?php p($formatDateTime($trip['departureAt'] ?? null)); ?> → <?php p($formatDateTime($trip['arriveHomeAt'] ?? null)); ?></p>
        </div>
        <span class="teamtrip-badge"><?php p($roleLabels[$_['role']] ?? $_['role']); ?></span>
    </header>

    <nav class="teamtrip-detail-nav" aria-label="<?php p($l->t('Trip sections')); ?>">
        <a href="#overview"><?php p($l->t('Overview')); ?></a>
        <a href="#activities"><?php p($l->t('Activities')); ?></a>
        <a href="#costs"><?php p($l->t('Costs')); ?></a>
        <a class="teamtrip-nav-settings" href="<?php p($_['settingsUrl']); ?>"><span aria-hidden="true">⚙️</span><?php p($l->t('Settings')); ?></a>
    </nav>
    <section id="overview" class="teamtrip-panel teamtrip-overview-panel">
        <div>
            <h2><?php p($l->t('Overview')); ?></h2>
            <dl class="teamtrip-detail-list">
                <div><dt><?php p($l->t('Period')); ?></dt><dd><?php p($formatDateTime($trip['departureAt'] ?? null)); ?> → <?php p($formatDateTime($trip['arriveHomeAt'] ?? null)); ?></dd></div>
                <div><dt><?php p($l->t('Owner')); ?></dt><dd><?php p($_['owner']); ?></dd></div>
                <div><dt><?php p($l->t('Access')); ?></dt><dd><?php p($roleLabels[$_['role']] ?? $_['role']); ?></dd></div>
                <div><dt><?php p($l->t('Trip status')); ?></dt><dd><strong><?php p($tripStatus['label']); ?></strong><?php if ($tripStatus['detail'] !== ''): ?><small><?php p($tripStatus['detail']); ?></small><?php endif; ?></dd></div>
            </dl>
        </div>
        <div class="teamtrip-cost-summary">
            <span><?php p($l->t('Total cost')); ?></span>
            <?php if ($costTotals === []): ?>
                <strong>0.00<?php if ($primaryCurrency !== ''): ?> <?php p($primaryCurrency); ?><?php endif; ?></strong>
            <?php else: ?>
                <?php foreach ($costTotals as $currency => $amount): ?>
                    <strong><?php p($formatAmount($amount)); ?><?php if ($currency !== ''): ?> <?php p($currency); ?><?php endif; ?></strong>
                <?php endforeach; ?>
                <?php if ($usesAdditionalCurrencies && $primaryCurrency !== ''): ?>
                    <span class="teamtrip-total-main"><?php p($l->t('Total in main currency')); ?> <strong><?php p($formatAmount($totalInMainCurrency)); ?> <?php p($primaryCurrency); ?></strong></span>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>

    <section class="teamtrip-stats" aria-label="<?php p($l->t('Trip summary')); ?>">
        <div><strong><?php p((string)count($_['items'])); ?></strong><span><?php p($l->t('Activities')); ?></span></div>
        <div><strong><?php p((string)count($travelers)); ?></strong><span><?php p($l->t('Travelers')); ?></span></div>
        <div><strong><?php p((string)count($categories)); ?></strong><span><?php p($l->t('Categories')); ?></span></div>
        <div><strong><?php p((string)$_['revision']); ?></strong><span><?php p($l->t('Revision')); ?></span></div>
    </section>

    <section id="activities" class="teamtrip-panel teamtrip-anchor-section">
        <h2><?php p($l->t('Activities')); ?></h2>
        <?php if (empty($_['items'])): ?>
            <p class="teamtrip-muted"><?php p($l->t('No activities stored.')); ?></p>
        <?php else: ?>
            <div class="teamtrip-activity-days">
                <?php foreach ($activityGroups as $activityGroup): ?>
                    <section class="teamtrip-activity-day">
                        <h3><span aria-hidden="true">▣</span><?php p($activityGroup['label']); ?></h3>
                        <div class="teamtrip-table-wrap"><table class="teamtrip-table">
                            <thead><tr><th><?php p($l->t('Time')); ?></th><th><?php p($l->t('Activity')); ?></th><th><?php p($l->t('Location')); ?></th><th><?php p($l->t('Cost')); ?></th></tr></thead>
                            <tbody>
                            <?php foreach ($activityGroup['items'] as $activity): ?>
                                <?php
                                $item = $activity['item'];
                                $type = $formatActivityType($item['typeRaw'] ?? '');
                                $activityTitle = $scalarText($item['title'] ?? '');
                                $activityNote = $scalarText($item['notes'] ?? ($item['note'] ?? ($item['details'] ?? '')));
                                $location = $scalarText($item['location'] ?? '');
                                $address = $scalarText($item['locationAddress'] ?? '');
                                $itemCurrency = $extractCurrencyCode($item['currencyCode'] ?? '');
                                if ($itemCurrency === '') {
                                    $itemCurrency = $extractCurrencyCode($item['currency'] ?? $primaryCurrency);
                                }
                                ?>
                                <tr>
                                    <td class="teamtrip-table-start">
                                        <span class="teamtrip-table-primary teamtrip-time-range"><?php p($formatTime($activity['start'])); ?><?php if ($activity['end'] !== null): ?>–<?php p($formatTime($activity['end'])); ?><?php endif; ?></span>
                                        <?php if (!empty($item['fromTimeZoneId'])): ?><div class="teamtrip-table-secondary"><?php p((string)$item['fromTimeZoneId']); ?></div><?php endif; ?>
                                        <?php if ($activity['duration'] !== ''): ?><div class="teamtrip-table-secondary"><?php p($l->t('Duration')); ?> · <?php p($activity['duration']); ?></div><?php endif; ?>
                                    </td>
                                    <td class="teamtrip-table-activity">
                                        <strong class="teamtrip-activity-title"><?php p($activityTitle !== '' ? $activityTitle : $type['label']); ?></strong>
                                        <div class="teamtrip-activity-type"><span aria-hidden="true"><?php p($type['icon']); ?></span><?php p($type['label']); ?></div>
                                        <?php if ($activityNote !== ''): ?><div class="teamtrip-table-secondary teamtrip-activity-note"><?php p($activityNote); ?></div><?php endif; ?>
                                    </td>
                                    <td class="teamtrip-table-location">
                                        <?php if ($location !== ''): ?><strong class="teamtrip-table-primary teamtrip-location-name"><?php p($location); ?></strong><?php endif; ?>
                                        <?php if ($address !== ''): ?><div class="teamtrip-table-secondary"><?php p($address); ?></div><?php endif; ?>
                                        <?php if ($location === '' && $address === ''): ?>—<?php endif; ?>
                                    </td>
                                    <td class="teamtrip-table-cost"><?php p($formatAmount($item['cost'] ?? 0)); ?><?php if ($itemCurrency !== ''): ?> <small><?php p($itemCurrency); ?></small><?php endif; ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table></div>
                    </section>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section id="costs" class="teamtrip-panel teamtrip-anchor-section">
        <div class="teamtrip-section-title-row">
            <div>
                <h2><?php p($l->t('Cost summary')); ?></h2>
                <?php if ($usesAdditionalCurrencies && $primaryCurrency !== ''): ?>
                    <p class="teamtrip-muted"><?php p($l->t('Amounts are converted to %s.', [$primaryCurrency])); ?></p>
                <?php endif; ?>
            </div>
            <span class="teamtrip-status-pill"><strong><?php p($tripStatus['label']); ?></strong><?php if ($tripStatus['detail'] !== ''): ?><small><?php p($tripStatus['detail']); ?></small><?php endif; ?></span>
        </div>
        <div class="teamtrip-cost-breakdown-grid">
            <article>
                <h3><?php p($l->t('By category')); ?></h3>
                <?php if ($categoryCosts === []): ?>
                    <p class="teamtrip-muted"><?php p($l->t('No category costs available.')); ?></p>
                <?php else: ?>
                    <ul class="teamtrip-breakdown-list">
                        <?php foreach ($categoryCosts as $categoryCost): ?>
                            <li><span class="teamtrip-entity-icon" aria-hidden="true"><?php p($categoryCost['icon']); ?></span><strong><?php p($categoryCost['name']); ?></strong><span><b><?php p($formatAmount($categoryCost['main'])); ?><?php if ($primaryCurrency !== ''): ?> <?php p($primaryCurrency); ?><?php endif; ?></b></span></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </article>
            <article>
                <h3><?php p($l->t('By traveler')); ?></h3>
                <?php if ($travelerCosts === []): ?>
                    <p class="teamtrip-muted"><?php p($l->t('No costs are directly assigned to travelers.')); ?></p>
                <?php else: ?>
                    <ul class="teamtrip-breakdown-list">
                        <?php foreach ($travelerCosts as $travelerCost): ?>
                            <li><span class="teamtrip-entity-icon" aria-hidden="true">👤</span><strong><?php p($travelerCost['name']); ?></strong><span><b><?php p($formatAmount($travelerCost['main'])); ?><?php if ($primaryCurrency !== ''): ?> <?php p($primaryCurrency); ?><?php endif; ?></b></span></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </article>
        </div>
        <?php if ($dataWarningCount > 0): ?>
            <aside class="teamtrip-data-notice">
                <strong><?php p($l->t('Check incomplete cost data')); ?></strong>
                <ul>
                    <?php if ($dataWarnings['missingCategory'] > 0): ?><li><?php p($l->t('%s activities with costs have no category.', [(string)$dataWarnings['missingCategory']])); ?></li><?php endif; ?>
                    <?php if ($dataWarnings['unknownCategory'] > 0): ?><li><?php p($l->t('%s category references could not be matched.', [(string)$dataWarnings['unknownCategory']])); ?></li><?php endif; ?>
                    <?php if ($dataWarnings['unknownTraveler'] > 0): ?><li><?php p($l->t('%s traveler references could not be matched.', [(string)$dataWarnings['unknownTraveler']])); ?></li><?php endif; ?>
                    <?php if ($dataWarnings['missingCurrency'] > 0): ?><li><?php p($l->t('%s activities with costs have no currency.', [(string)$dataWarnings['missingCurrency']])); ?></li><?php endif; ?>
                    <?php if ($dataWarnings['missingCurrencyRate'] > 0): ?><li><?php p($l->t('%s costs have no conversion rate.', [(string)$dataWarnings['missingCurrencyRate']])); ?></li><?php endif; ?>
                </ul>
            </aside>
        <?php endif; ?>
    </section>

    <?php if ($isOwner): ?>
        <section id="delete" class="teamtrip-panel teamtrip-danger-panel teamtrip-anchor-section">
            <h2><?php p($l->t('Delete trip')); ?></h2>
            <p class="teamtrip-muted"><?php p($l->t('Deleting a trip removes it for all users on this server. The TeamTrip iOS app handles deleted trips with its recovery flow.')); ?></p>
            <form class="teamtrip-manage-form" data-teamtrip-delete data-teamtrip-confirm="<?php p($l->t('Delete trip on the server? This cannot be undone.')); ?>" data-teamtrip-error="<?php p($entityError); ?>">
                <button type="submit" class="teamtrip-danger-button"><?php p($l->t('Delete trip')); ?></button>
            </form>
        </section>
    <?php endif; ?>

    <details class="teamtrip-panel teamtrip-tech">
        <summary><?php p($l->t('Technical server information')); ?></summary>
        <dl>
            <div><dt><?php p($l->t('Trip UUID')); ?></dt><dd><code><?php p($_['uuid']); ?></code></dd></div>
            <div><dt><?php p($l->t('Revision')); ?></dt><dd><?php p((string)$_['revision']); ?></dd></div>
            <div><dt><?php p($l->t('Schema')); ?></dt><dd><?php p((string)($trip['schemaVersion'] ?? 'snapshot v1')); ?></dd></div>
            <div><dt><?php p($l->t('Last server update')); ?></dt><dd><?php p(date('c', $_['updatedAt'])); ?></dd></div>
        </dl>
    </details>

    <?php if ($canManage): ?>
        <p class="teamtrip-form-notice" data-teamtrip-manage-notice hidden></p>
        <script id="teamtrip-0300-config" type="application/json"><?php
            print_unescaped(json_encode($manageConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT));
        ?></script>
    <?php endif; ?>
</div>
