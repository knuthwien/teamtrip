<!-- teamtrip web build: 2026-12-15-0400-r3 -->
<?php require __DIR__ . '/trip-prepare.php'; ?>
<div id="teamtrip-app" class="teamtrip-wrap teamtrip-detail teamtrip-settings">
    <a class="teamtrip-back" href="<?php p($_['tripUrl']); ?>">← <?php p($l->t('Trip details')); ?></a>
    <header class="teamtrip-header teamtrip-detail-header">
        <div>
            <p class="teamtrip-eyebrow"><?php p($l->t('Settings')); ?></p>
            <h1><?php p($_['title'] !== '' ? $_['title'] : $l->t('Untitled trip')); ?></h1>
            <p><?php p($l->t('Manage categories, payment modes, currencies, budgets and travelers.')); ?></p>
        </div>
        <span class="teamtrip-badge"><?php p($roleLabels[$_['role']] ?? $_['role']); ?></span>
    </header>

    <nav class="teamtrip-detail-nav" aria-label="<?php p($l->t('Trip sections')); ?>">
        <a href="#categories"><?php p($l->t('Categories')); ?></a>
        <a href="#payment-modes"><?php p($l->t('Payment modes')); ?></a>
        <a href="#currencies"><?php p($l->t('Currencies & budgets')); ?></a>
        <a href="#shares"><?php p($l->t('Travelers')); ?></a>
    </nav>

    <section id="categories" class="teamtrip-panel teamtrip-anchor-section teamtrip-categories-panel">
            <h2><?php p($l->t('Categories')); ?></h2>
            <?php if ($categories === []): ?>
                <p class="teamtrip-muted"><?php p($l->t('No categories stored.')); ?></p>
            <?php else: ?>
                <?php if ($canManage): ?>
                    <ul class="teamtrip-tile-list teamtrip-manage-tile-list">
                <?php else: ?>
                    <ul class="teamtrip-tile-list teamtrip-category-list">
                <?php endif; ?>
                    <?php foreach ($categories as $category): ?>
                        <?php
                        $categoryName = $entryName($category, ['name', 'title', 'label'], $l->t('Unnamed category'));
                        $categoryIcon = $resolveEntityIcon($category, $categoryName, 'category');
                        $color = $entryColor($category);
                        $categoryUuid = is_array($category) ? $scalarText($category['uuid'] ?? '') : '';
                        $categorySystemName = is_array($category) ? $scalarText($category['iconSystemName'] ?? '') : '';
                        $categoryInUse = false;
                        if ($categoryUuid !== '' && isset($usedCategoryRefs[mb_strtolower($categoryUuid, 'UTF-8')])) {
                            $categoryInUse = true;
                        }
                        if (!$categoryInUse && $categoryName !== '' && isset($usedCategoryRefs[mb_strtolower($categoryName, 'UTF-8')])) {
                            $categoryInUse = true;
                        }
                        ?>
                        <?php if ($canManage && $categoryUuid !== ''): ?>
                        <li>
                            <form class="teamtrip-manage-form" data-teamtrip-manage="category" data-entity-uuid="<?php p($categoryUuid); ?>" data-teamtrip-error="<?php p($entityError); ?>">
                                <div class="teamtrip-manage-row">
                                        <div class="teamtrip-symbol-picker" data-teamtrip-icon-picker>
                                            <input type="hidden" name="iconSystemName" value="<?php p($categorySystemName); ?>">
                                            <button type="button" class="teamtrip-icon-current" data-teamtrip-icon-current aria-haspopup="true" aria-expanded="false" title="<?php p($l->t('Change symbol')); ?>" aria-label="<?php p($l->t('Change symbol')); ?>"><span aria-hidden="true" data-teamtrip-icon-emoji><?php p($symbolEmoji[$categorySystemName] ?? $categoryIcon); ?></span></button>
                                            <div class="teamtrip-icon-menu" data-teamtrip-icon-menu hidden>
                                                <?php $renderIconMenu('systemName', $categorySystemName); ?>
                                            </div>
                                        </div>
                                        <label class="teamtrip-visually-hidden" for="teamtrip-manage-category-<?php p(md5($categoryUuid)); ?>"><?php p($l->t('Category name')); ?></label>
                                        <input id="teamtrip-manage-category-<?php p(md5($categoryUuid)); ?>" name="name" type="text" value="<?php p($categoryName); ?>" maxlength="100" required autocomplete="off">
                                    </div>
                                    <div class="teamtrip-manage-actions">
                                        <button type="submit" class="teamtrip-small-button"><?php p($l->t('Save')); ?></button>
                                        <?php if ($categoryInUse): ?>
                                            <button type="button" class="teamtrip-small-button teamtrip-in-use-button" disabled title="<?php p($blockedError); ?>"><?php p($inUseHint); ?></button>
                                        <?php else: ?>
                                            <button type="button" class="teamtrip-small-button teamtrip-danger-button" data-teamtrip-remove="category" data-entity-uuid="<?php p($categoryUuid); ?>" data-teamtrip-confirm="<?php p($l->t('Remove category %s? Its budget entry will be removed as well.', [$categoryName])); ?>" data-teamtrip-blocked="<?php p($blockedError); ?>" data-teamtrip-error="<?php p($entityError); ?>"><?php p($l->t('Remove')); ?></button>
                                        <?php endif; ?>
                                    </div>
                                </form>
                        </li>
                        <?php else: ?>
                            <li><span class="teamtrip-entity-icon"<?php if ($color !== null): ?> style="--teamtrip-entity-color: <?php p($color); ?>"<?php endif; ?> aria-hidden="true"><?php p($categoryIcon); ?></span><div class="teamtrip-person-main"><strong><?php p($categoryName); ?></strong></div></li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <?php if ($canManage): ?>
                <form class="teamtrip-manage-form teamtrip-manage-add" data-teamtrip-add="category" data-teamtrip-error="<?php p($entityError); ?>">
                    <div class="teamtrip-manage-row">
                        <div class="teamtrip-symbol-picker" data-teamtrip-icon-picker>
                            <input type="hidden" name="categoryType" value="activity">
                            <button type="button" class="teamtrip-icon-current" data-teamtrip-icon-current aria-haspopup="true" aria-expanded="false" title="<?php p($l->t('Change symbol')); ?>" aria-label="<?php p($l->t('Change symbol')); ?>"><span aria-hidden="true" data-teamtrip-icon-emoji><?php p($categorySymbolEmoji['activity']); ?></span></button>
                            <div class="teamtrip-icon-menu" data-teamtrip-icon-menu hidden>
                                <?php $renderIconMenu('type', null); ?>
                            </div>
                        </div>
                        <label class="teamtrip-visually-hidden" for="teamtrip-add-category-name"><?php p($l->t('Category name')); ?></label>
                        <input id="teamtrip-add-category-name" name="name" type="text" maxlength="100" required autocomplete="off" placeholder="<?php p($l->t('Category name')); ?>">
                        <button type="submit" class="teamtrip-small-button"><?php p($l->t('Add category')); ?></button>
                    </div>
                </form>
            <?php endif; ?>
        </section>

        <section id="payment-modes" class="teamtrip-panel teamtrip-anchor-section">
            <h2><?php p($l->t('Payment modes')); ?></h2>
            <?php if ($paymentModes === []): ?>
                <p class="teamtrip-muted"><?php p($l->t('No payment modes stored.')); ?></p>
            <?php else: ?>
                <?php if ($canManage): ?>
                    <ul class="teamtrip-tile-list teamtrip-manage-tile-list">
                <?php else: ?>
                    <ul class="teamtrip-tile-list teamtrip-payment-list">
                <?php endif; ?>
                    <?php foreach ($paymentModes as $paymentMode): ?>
                        <?php
                        $modeName = $entryName($paymentMode, ['name', 'title', 'label'], $l->t('Unnamed payment mode'));
                        $modeIcon = $resolveEntityIcon($paymentMode, $modeName, 'payment');
                        $color = $entryColor($paymentMode);
                        $modeUuid = is_array($paymentMode) ? $scalarText($paymentMode['uuid'] ?? '') : '';
                        $modeSystemName = is_array($paymentMode) ? $scalarText($paymentMode['iconSystemName'] ?? '') : '';
                        $modeInUse = $modeUuid !== '' && isset($usedPaymentModeRefs[mb_strtolower($modeUuid, 'UTF-8')]);
                        ?>
                        <?php if ($canManage && $modeUuid !== ''): ?>
                        <li>
                            <form class="teamtrip-manage-form" data-teamtrip-manage="paymentMode" data-entity-uuid="<?php p($modeUuid); ?>" data-teamtrip-error="<?php p($entityError); ?>">
                                <div class="teamtrip-manage-row">
                                        <div class="teamtrip-symbol-picker" data-teamtrip-icon-picker>
                                            <input type="hidden" name="iconSystemName" value="<?php p($modeSystemName); ?>">
                                            <button type="button" class="teamtrip-icon-current" data-teamtrip-icon-current aria-haspopup="true" aria-expanded="false" title="<?php p($l->t('Change symbol')); ?>" aria-label="<?php p($l->t('Change symbol')); ?>"><span aria-hidden="true" data-teamtrip-icon-emoji><?php p($symbolEmoji[$modeSystemName] ?? $modeIcon); ?></span></button>
                                            <div class="teamtrip-icon-menu" data-teamtrip-icon-menu hidden>
                                                <?php $renderIconMenu('systemName', $modeSystemName); ?>
                                            </div>
                                        </div>
                                        <label class="teamtrip-visually-hidden" for="teamtrip-manage-mode-<?php p(md5($modeUuid)); ?>"><?php p($l->t('Payment mode name')); ?></label>
                                        <input id="teamtrip-manage-mode-<?php p(md5($modeUuid)); ?>" name="name" type="text" value="<?php p($modeName); ?>" maxlength="100" required autocomplete="off">
                                    </div>
                                    <div class="teamtrip-manage-actions">
                                        <button type="submit" class="teamtrip-small-button"><?php p($l->t('Save')); ?></button>
                                        <?php if ($modeInUse): ?>
                                            <button type="button" class="teamtrip-small-button teamtrip-in-use-button" disabled title="<?php p($blockedError); ?>"><?php p($inUseHint); ?></button>
                                        <?php else: ?>
                                            <button type="button" class="teamtrip-small-button teamtrip-danger-button" data-teamtrip-remove="paymentMode" data-entity-uuid="<?php p($modeUuid); ?>" data-teamtrip-confirm="<?php p($l->t('Remove payment mode %s?', [$modeName])); ?>" data-teamtrip-blocked="<?php p($blockedError); ?>" data-teamtrip-error="<?php p($entityError); ?>"><?php p($l->t('Remove')); ?></button>
                                        <?php endif; ?>
                                    </div>
                                </form>
                        </li>
                        <?php else: ?>
                            <li><span class="teamtrip-entity-icon"<?php if ($color !== null): ?> style="--teamtrip-entity-color: <?php p($color); ?>"<?php endif; ?> aria-hidden="true"><?php p($modeIcon); ?></span><div class="teamtrip-person-main"><strong><?php p($modeName); ?></strong></div></li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <?php if ($canManage): ?>
                <form class="teamtrip-manage-form teamtrip-manage-add" data-teamtrip-add="paymentMode" data-teamtrip-error="<?php p($entityError); ?>">
                    <div class="teamtrip-manage-row">
                        <div class="teamtrip-symbol-picker" data-teamtrip-icon-picker>
                            <input type="hidden" name="iconSystemName" value="creditcard">
                            <button type="button" class="teamtrip-icon-current" data-teamtrip-icon-current aria-haspopup="true" aria-expanded="false" title="<?php p($l->t('Change symbol')); ?>" aria-label="<?php p($l->t('Change symbol')); ?>"><span aria-hidden="true" data-teamtrip-icon-emoji><?php p($symbolEmoji['creditcard']); ?></span></button>
                            <div class="teamtrip-icon-menu" data-teamtrip-icon-menu hidden>
                                <?php $renderIconMenu('systemName', 'creditcard'); ?>
                            </div>
                        </div>
                        <label class="teamtrip-visually-hidden" for="teamtrip-add-mode-name"><?php p($l->t('Payment mode name')); ?></label>
                        <input id="teamtrip-add-mode-name" name="name" type="text" maxlength="100" required autocomplete="off" placeholder="<?php p($l->t('Payment mode name')); ?>">
                        <button type="submit" class="teamtrip-small-button"><?php p($l->t('Add payment mode')); ?></button>
                    </div>
                </form>
            <?php endif; ?>
        </section>

    <section id="currencies" class="teamtrip-panel teamtrip-anchor-section teamtrip-currency-panel">
        <h2><?php p($l->t('Currencies & budgets')); ?></h2>
        <?php if ($canManage): ?>
            <form class="teamtrip-manage-form teamtrip-main-currency-form" data-teamtrip-manage="mainCurrency" data-teamtrip-error="<?php p($entityError); ?>">
                <div class="teamtrip-main-currency-row">
                    <span class="teamtrip-entity-icon teamtrip-currency-symbol" aria-hidden="true"><?php p($currencySymbol($primaryCurrency)); ?></span>
                    <div class="teamtrip-person-main">
                        <label class="teamtrip-main-currency-label" for="teamtrip-trip-currency"><?php p($l->t('Main currency')); ?></label>
                        <select id="teamtrip-trip-currency" name="currencyCode">
                            <?php foreach ($manageCurrencyOptions as $currencyCode): ?>
                                <option value="<?php p($currencyCode); ?>"<?php if ($currencyCode === $primaryCurrency): ?> selected<?php endif; ?>><?php p($currencyCode); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($primaryCurrency !== ''): ?><small class="teamtrip-currency-help"><?php p($l->t('All costs and totals of the trip are shown and stored in the main currency.')); ?></small><?php endif; ?>
                    </div>
                    <?php if ($primaryCurrency !== '' && isset($budgetTotals[$primaryCurrency])): ?>
                        <small class="teamtrip-main-currency-budget"><?php p($l->t('Budget')); ?> · <?php p($formatAmount($budgetTotals[$primaryCurrency])); ?> <?php p($primaryCurrency); ?></small>
                    <?php endif; ?>
                    <button type="submit" class="teamtrip-small-button"><?php p($l->t('Save')); ?></button>
                </div>
            </form>
        <?php elseif ($primaryCurrency !== '' || $additionalCurrencies !== [] || $budgetTotals !== []): ?>
            <div class="teamtrip-main-currency-row">
                <span class="teamtrip-entity-icon teamtrip-currency-symbol" aria-hidden="true"><?php p($currencySymbol($primaryCurrency)); ?></span>
                <div class="teamtrip-person-main">
                    <strong><?php p($primaryCurrency !== '' ? $primaryCurrency : $l->t('Not specified')); ?></strong>
                    <small><?php p($l->t('Main currency')); ?></small>
                    <?php if ($primaryCurrency !== ''): ?><small class="teamtrip-currency-help"><?php p($l->t('All costs and totals of the trip are shown and stored in the main currency.')); ?></small><?php endif; ?>
                </div>
                <?php if ($primaryCurrency !== '' && isset($budgetTotals[$primaryCurrency])): ?>
                    <small class="teamtrip-main-currency-budget"><?php p($l->t('Budget')); ?> · <?php p($formatAmount($budgetTotals[$primaryCurrency])); ?> <?php p($primaryCurrency); ?></small>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <p class="teamtrip-muted"><?php p($l->t('No currencies or budgets stored.')); ?></p>
        <?php endif; ?>

        <div class="teamtrip-section-title-row"><div><h3><?php p($l->t('Additional currencies')); ?></h3><p class="teamtrip-muted"><?php p($l->t('Value of one unit of the currency, expressed in the main currency (for example 1 USD = 0.92 EUR).')); ?></p></div></div>
        <?php $availableCurrencyCodes = []; foreach ($manageCurrencyOptions as $currencyCode): ?>
            <?php if ($currencyCode !== $primaryCurrency && !in_array($currencyCode, array_column($additionalCurrencies, 'code'), true)) { $availableCurrencyCodes[] = $currencyCode; } ?>
        <?php endforeach; ?>
        <?php if ($additionalCurrencies === []): ?>
            <p class="teamtrip-muted"><?php p($l->t('No additional currencies')); ?></p>
        <?php else: ?>
            <?php if ($canManage): ?>
                <ul class="teamtrip-tile-list teamtrip-manage-tile-list">
            <?php else: ?>
                <ul class="teamtrip-tile-list teamtrip-currency-list">
            <?php endif; ?>
                <?php foreach ($additionalCurrencies as $additionalCurrency): ?>
                    <?php
                    $currencyCode = $additionalCurrency['code'];
                    $currencyRate = $additionalCurrency['rate'];
                    $currencyRateText = $formatRate($currencyRate);
                    $currencyRateValue = '';
                    if (is_float($currencyRate)) {
                        $currencyRateValue = rtrim(rtrim(number_format($currencyRate, 10, '.', ''), '0'), '.');
                        if ($currencyRateValue === '') {
                            $currencyRateValue = '0';
                        }
                    }
                    $currencyFormula = $primaryCurrency !== ''
                        ? '1 ' . $currencyCode . ' = ' . ($currencyRateText !== '' ? $currencyRateText : '?') . ' ' . $primaryCurrency
                        : $currencyCode;
                    $currencyInUse = isset($usedCurrencyRefs[$currencyCode]);
                    if ($currencyRate === null) {
                        $currencyFormula = $currencyCode . ' · ' . $l->t('No rate set.');
                    }
                    ?>
                    <?php if ($canManage): ?>
                        <li>
                            <form class="teamtrip-manage-form" data-teamtrip-manage="currency" data-entity-code="<?php p($currencyCode); ?>" data-teamtrip-error="<?php p($entityError); ?>">
                                <div class="teamtrip-manage-row">
                                    <?php if ($currencyInUse): ?>
                                        <input type="hidden" name="code" value="<?php p($currencyCode); ?>">
                                        <span class="teamtrip-currency-code-label"><?php p($currencySymbol($currencyCode)); ?> <?php p($currencyCode); ?></span>
                                    <?php else: ?>
                                        <label class="teamtrip-visually-hidden" for="teamtrip-manage-currency-<?php p(md5($currencyCode)); ?>"><?php p($l->t('Currency')); ?></label>
                                        <select id="teamtrip-manage-currency-<?php p(md5($currencyCode)); ?>" name="code">
                                            <option value="<?php p($currencyCode); ?>"><?php p($currencyCode); ?></option>
                                            <?php foreach ($availableCurrencyCodes as $currencyOption): ?>
                                                <option value="<?php p($currencyOption); ?>"><?php p($currencyOption); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php endif; ?>
                                    <label class="teamtrip-visually-hidden" for="teamtrip-manage-rate-<?php p(md5($currencyCode)); ?>"><?php p($l->t('Rate')); ?></label>
                                    <input id="teamtrip-manage-rate-<?php p(md5($currencyCode)); ?>" name="rate" type="number" step="any" min="0" inputmode="decimal" value="<?php p($currencyRateValue); ?>" placeholder="<?php p($l->t('Rate')); ?>">
                                </div>
                                <div class="teamtrip-manage-hint"><?php p($currencyFormula); ?><?php if ($currencyInUse): ?> · <?php p($currencyInUseHint); ?><?php endif; ?></div>
                                <div class="teamtrip-manage-actions">
                                    <button type="submit" class="teamtrip-small-button"><?php p($l->t('Save')); ?></button>
                                    <?php if ($currencyInUse): ?>
                                        <button type="button" class="teamtrip-small-button teamtrip-in-use-button" disabled title="<?php p($blockedError); ?>"><?php p($inUseHint); ?></button>
                                    <?php else: ?>
                                        <button type="button" class="teamtrip-small-button teamtrip-danger-button" data-teamtrip-remove="currency" data-entity-code="<?php p($currencyCode); ?>" data-teamtrip-confirm="<?php p($l->t('Remove %s? Costs recorded in this currency stay in place but are no longer converted.', [$currencyCode])); ?>" data-teamtrip-blocked="<?php p($blockedError); ?>" data-teamtrip-error="<?php p($entityError); ?>"><?php p($l->t('Remove')); ?></button>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </li>
                    <?php else: ?>
                        <li><span class="teamtrip-entity-icon teamtrip-currency-symbol" aria-hidden="true"><?php p($currencySymbol($currencyCode)); ?></span><div class="teamtrip-person-main"><strong><?php p($currencyCode); ?></strong><small><?php p($currencyFormula); ?><?php if ($currencyInUse): ?> · <?php p($currencyInUseHint); ?><?php endif; ?></small></div></li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <?php if (isset($budgetTotals['']) && !in_array('', array_column($additionalCurrencies, 'code'), true) && $primaryCurrency !== ''): ?>
            <ul class="teamtrip-tile-list teamtrip-currency-list">
                <li><span class="teamtrip-entity-icon teamtrip-currency-symbol" aria-hidden="true">💱</span><div class="teamtrip-person-main"><strong><?php p($l->t('Not specified')); ?></strong><small><?php p($l->t('Budget')); ?> · <?php p($formatAmount($budgetTotals[''])); ?></small></div></li>
            </ul>
        <?php endif; ?>
        <?php if (!$canManage): ?>
            <p class="teamtrip-muted"><?php p($l->t('Changing currencies requires permission to manage this trip.')); ?></p>
        <?php elseif ($availableCurrencyCodes !== []): ?>
            <form class="teamtrip-manage-form teamtrip-manage-add" data-teamtrip-add="currency" data-teamtrip-error="<?php p($entityError); ?>">
                <div class="teamtrip-manage-row">
                    <label class="teamtrip-visually-hidden" for="teamtrip-add-currency-code"><?php p($l->t('Currency')); ?></label>
                    <select id="teamtrip-add-currency-code" name="code">
                        <?php foreach ($availableCurrencyCodes as $currencyOption): ?>
                            <option value="<?php p($currencyOption); ?>"><?php p($currencyOption); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label class="teamtrip-visually-hidden" for="teamtrip-add-currency-rate"><?php p($l->t('Rate')); ?></label>
                    <input id="teamtrip-add-currency-rate" name="rate" type="number" step="any" min="0" inputmode="decimal" required placeholder="<?php p($l->t('Rate')); ?>">
                    <button type="submit" class="teamtrip-small-button"><?php p($l->t('Add currency')); ?></button>
                </div>
            </form>
        <?php endif; ?>
        <?php if ($canManage && $categories !== []): ?>
            <form class="teamtrip-budget-form" data-teamtrip-manage="budgets" data-teamtrip-error="<?php p($entityError); ?>">
                <?php foreach ($categories as $category): ?>
                    <?php $categoryUuid = is_array($category) ? $scalarText($category['uuid'] ?? '') : ''; if ($categoryUuid === '') { continue; } ?>
                    <?php $categoryName = $entryName($category, ['name', 'title', 'label'], $l->t('Unnamed category')); $budgetAmount = $budgetAmounts[strtolower($categoryUuid)] ?? 0.0; ?>
                    <div class="teamtrip-budget-row">
                        <label for="teamtrip-budget-<?php p(md5($categoryUuid)); ?>"><?php p($categoryName); ?></label>
                        <input id="teamtrip-budget-<?php p(md5($categoryUuid)); ?>" type="number" step="0.01" min="0" inputmode="decimal" data-teamtrip-budget-category="<?php p($categoryUuid); ?>" value="<?php p(number_format($budgetAmount, 2, '.', '')); ?>">
                    </div>
                <?php endforeach; ?>
                <div class="teamtrip-manage-actions">
                    <button type="submit" class="teamtrip-small-button"><?php p($l->t('Save budgets')); ?></button>
                </div>
            </form>
        <?php endif; ?>
    </section>

    <section id="shares" class="teamtrip-panel teamtrip-anchor-section">
        <div class="teamtrip-section-title-row"><div><h2><?php p($l->t('Travelers')); ?></h2><?php if ($_['role'] === 'owner'): ?><p class="teamtrip-muted"><?php p($l->t('Add Nextcloud users as travelers or change their permission without modifying the trip data.')); ?></p><?php endif; ?></div></div>
        <?php if ($_['shareStatus'] !== '' && isset($shareNotices[$_['shareStatus']])): ?>
            <p class="teamtrip-form-notice is-<?php p($shareNotices[$_['shareStatus']][0]); ?>" role="status"><?php p($shareNotices[$_['shareStatus']][1]); ?></p>
        <?php endif; ?>
        <div class="teamtrip-owner-row">
            <div class="teamtrip-share-identity">
                <span class="teamtrip-person-avatar teamtrip-share-avatar">
                    <span aria-hidden="true">👤</span>
                    <span class="teamtrip-linked-badge" title="<?php p($l->t('Linked Nextcloud user')); ?>" aria-label="<?php p($l->t('Linked Nextcloud user')); ?>">✓</span>
                </span>
                <div><strong><?php p($_['ownerDisplayName']); ?></strong><?php if ($_['ownerDisplayName'] !== $_['owner']): ?><small>@<?php p($_['owner']); ?></small><?php endif; ?></div>
            </div>
            <span class="teamtrip-badge"><?php p($roleLabels['owner']); ?></span>
        </div>
        <?php if ($_['shares'] === []): ?>
            <p class="teamtrip-muted teamtrip-share-empty"><?php p($l->t('This trip is not shared.')); ?></p>
        <?php else: ?>
            <ul class="teamtrip-entity-list teamtrip-share-list">
                <?php foreach ($_['shares'] as $share): ?>
                    <li>
                        <div class="teamtrip-share-identity">
                            <span class="teamtrip-person-avatar teamtrip-share-avatar">
                                <span aria-hidden="true">👤</span>
                                <span class="teamtrip-linked-badge" title="<?php p($l->t('Linked Nextcloud user')); ?>" aria-label="<?php p($l->t('Linked Nextcloud user')); ?>">✓</span>
                            </span>
                            <div><strong><?php p($share['displayName']); ?></strong><?php if ($share['displayName'] !== $share['userId']): ?><small>@<?php p($share['userId']); ?></small><?php endif; ?></div>
                        </div>
                        <?php if ($_['role'] === 'owner'): ?>
                            <div class="teamtrip-share-actions">
                                <form class="teamtrip-share-role-form" action="<?php p($_['shareApiUrl']); ?>" method="post" data-teamtrip-share-request="save" data-teamtrip-success-url="<?php p($_['shareSavedUrl']); ?>" data-teamtrip-error-message="<?php p($l->t('The share could not be updated. Please try again.')); ?>">
                                    <input type="hidden" name="shareUserId" value="<?php p($share['userId']); ?>">
                                    <label class="teamtrip-visually-hidden" for="share-role-<?php p(md5($share['userId'])); ?>"><?php p($l->t('Permission for %s', [$share['userId']])); ?></label>
                                    <select id="share-role-<?php p(md5($share['userId'])); ?>" name="shareRole">
                                        <option value="read"<?php if ($share['role'] === 'read'): ?> selected<?php endif; ?>><?php p($roleLabels['read']); ?></option>
                                        <option value="edit"<?php if ($share['role'] === 'edit'): ?> selected<?php endif; ?>><?php p($roleLabels['edit']); ?></option>
                                    </select>
                                    <button type="submit" class="teamtrip-small-button"><?php p($l->t('Save')); ?></button>
                                </form>
                                <form action="<?php p($share['removeUrl']); ?>" method="post" data-teamtrip-share-request="remove" data-teamtrip-success-url="<?php p($_['shareRemovedUrl']); ?>" data-teamtrip-confirm-remove="<?php p($l->t('Remove share for %s?', [$share['userId']])); ?>" data-teamtrip-error-message="<?php p($l->t('The share could not be updated. Please try again.')); ?>">
                                    <button type="submit" class="teamtrip-small-button teamtrip-danger-button"><?php p($l->t('Remove')); ?></button>
                                </form>
                            </div>
                        <?php else: ?>
                            <span class="teamtrip-badge"><?php p($roleLabels[$share['role']] ?? $share['role']); ?></span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <?php if ($_['role'] === 'owner'): ?>
            <form class="teamtrip-add-share-form" action="<?php p($_['shareApiUrl']); ?>" method="post" data-teamtrip-share-request="save" data-teamtrip-success-url="<?php p($_['shareSavedUrl']); ?>" data-teamtrip-error-message="<?php p($l->t('The share could not be updated. Please try again.')); ?>">
                <div>
                    <label for="teamtrip-share-user"><?php p($l->t('Nextcloud user')); ?></label>
                    <input id="teamtrip-share-user" name="shareUserId" type="text" list="teamtrip-share-users" required autocomplete="off" placeholder="<?php p($l->t('User ID')); ?>">
                    <datalist id="teamtrip-share-users">
                        <?php foreach ($_['shareUsers'] as $shareUser): ?><option value="<?php p($shareUser['userId']); ?>"><?php p($shareUser['displayName']); ?></option><?php endforeach; ?>
                    </datalist>
                </div>
                <div>
                    <label for="teamtrip-share-role"><?php p($l->t('Permission')); ?></label>
                    <select id="teamtrip-share-role" name="shareRole"><option value="read"><?php p($roleLabels['read']); ?></option><option value="edit"><?php p($roleLabels['edit']); ?></option></select>
                </div>
                <button type="submit"><?php p($l->t('Add user')); ?></button>
            </form>
        <?php endif; ?>
    </section>

    <?php if ($canManage): ?>
        <p class="teamtrip-form-notice" data-teamtrip-manage-notice hidden></p>
        <div class="teamtrip-dialog-backdrop" data-teamtrip-conflict-dialog hidden role="dialog" aria-modal="true" aria-labelledby="teamtrip-conflict-title" data-teamtrip-error="<?php p($entityError); ?>">
            <div class="teamtrip-dialog">
                <h2 id="teamtrip-conflict-title"><?php p($l->t('Conflict')); ?></h2>
                <p><?php p($l->t('The trip was changed on the server in the meantime. Your change was not saved.')); ?></p>
                <div class="teamtrip-dialog-actions">
                    <button type="button" class="teamtrip-small-button" data-teamtrip-conflict-reload><?php p($l->t('Load server version')); ?></button>
                    <button type="button" class="teamtrip-small-button teamtrip-danger-button" data-teamtrip-conflict-force><?php p($l->t('Overwrite server version')); ?></button>
                    <button type="button" class="teamtrip-small-button" data-teamtrip-conflict-cancel><?php p($l->t('Cancel')); ?></button>
                </div>
            </div>
        </div>

        <script id="teamtrip-0300-config" type="application/json"><?php
            print_unescaped(json_encode($manageConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT));
        ?></script>
    <?php endif; ?>
</div>
