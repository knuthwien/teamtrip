# Changelog

## 0.4.0

- Accept snapshot schema version 2 alongside version 1: trip snapshots may now carry the additional trip currencies with their conversion rates (trip.currencies with code, rateToMain and order) and an optional cost currency per activity (item.currencyCode), as uploaded by TeamTrip iOS 1.3. Version 1 snapshots remain fully supported.
- Manage the additional currencies with their conversion rates in the trip settings screen: a dedicated main-currency block and a tile list of additional currencies with ISO code, rate field and the live formula "1 USD = 0.92 EUR"; an add row appends further currencies from the 56-entry ISO list; removal is blocked for currencies referenced by activities, which keep the grayed-out "In use" button instead.
- The main currency select sits at the top of the currencies & budgets section, inside the main-currency block where the read-only display stood, and saves through its own form; the budgets form below now only carries the budget amounts per category. Read-only participants keep the display-only block.
- Changing the main currency drops a colliding additional entry and resets activity cost currencies that already reference the new main currency, mirroring the iOS settings screen.
- Convert the cost summary to the main currency: category and traveler totals are cumulated in the main currency, the overview shows a "Total in main currency" line next to the per-currency totals, and the summary states that amounts are converted. The previous hint about costs remaining separated by currency is gone.
- Count cost amounts without a configured conversion rate in the "Check incomplete cost data" notice; such costs keep their raw amount in the main-currency totals, exactly like the iOS summary.
- Write snapshot schema version 2: every web write (trip management and trip creation) lifts version 1 snapshots to version 2. The rollout order in the sync contract (iOS 1.3 before server 0.4.0) must be observed.
- Fix mobile scrolling: the scroll container is measured against the dynamic viewport (dvh) instead of 100vh, so on iOS and Android the last form controls of a page (for example the add-traveler form of the settings screen) are no longer stuck behind the browser toolbars; older engines keep the vh-based fallback and the iPhone home indicator stays clear (safe-area inset).
- Localize all new interface strings in English, German, Spanish, French and Italian.

## 0.3.0

- Add trip creation on the server from the web overview; the TeamTrip iOS app picks up the new trip during synchronization.
- Offer the home time zone and the default activity time zone when creating a trip, matching the time zone settings of the iOS app.
- Add server-side trip deletion for trip owners, including a confirmation dialog that explains the effect for all shares.
- Add web management for categories, payment modes, budgets and the trip currency through a read-modify-write of the versioned snapshot.
- Refresh the affected sections in place after every save, add or removal instead of reloading the whole page, and confirm successful saves with a visible notice.
- Present categories and payment modes as compact tiles in a responsive grid, with the icon and name in the first row and the actions in the second row of each tile.
- Offer iOS-style emoji/symbol pickers for category and payment mode icons, both when adding entries and when editing existing ones.
- Expand the icon picker to a curated catalog of more than 70 iOS-compatible symbols, grouped into category tabs, with full-text search in the installation language spanning all tabs.
- Label the departure and arrival fields of the trip creation form visibly and place them directly next to the trip title field.
- Arrange the trip creation form in three dedicated rows: trip title with currency, both labeled date fields, both time zones with the create button; align the trip search button with the height of its text field.
- Make the trip title input fill its row up to the currency field instead of leaving a gap.
- Format displayed amounts according to the installation language (German, Spanish and Italian thousands and decimal separators, French narrow no-break space, English notation), keeping budget input fields machine-formatted.
- Move the management sections (categories, payment modes, currencies and budgets, travelers) from the trip detail screen to a dedicated per-trip settings screen, leaving the detail screen focused on the overview, the activities and the cost summary.
- Reach the settings screen through the proven trip route with a screen query parameter instead of a dedicated route, which the target server did not resolve and answered with 404.
- Pin the trip search field and the search button to the exact shared metrics of the uniform form controls and small buttons with !important guards, so the button can no longer render larger than every other button.
- Place the labeled departure and arrival date fields directly next to each other as one unit without a gap in between.
- Set the settings link apart from the section anchors: right-aligned at the end of the trip navigation, with a gear icon and the primary button colors.
- Unify every action button in the web app (trip search, create trip, save, add and dialog buttons) in one shared pinned design: exactly 40 px tall like the form controls, primary colors, and an explicit hover and focus state, while remove and delete buttons keep the red warning color.
- Make the trip title input and both date inputs fill their form units completely, so the departure and arrival pair builds one continuous, gapless row up to the currency and time zone fields.
- Give the departure and arrival date pair the same spacing as the other form fields instead of sitting flush against each other.
- Let both time zone fields of the create form grow dynamically, so the third row always fills the whole width and the create button sits flush right at its end.
- Replace the plain-text hint for entries that are still referenced by activities with a grayed-out, disabled button of the same shape as the remove button, labeled "In use", with an explanatory tooltip.
- Block removal of categories and payment modes that are still referenced by activities, matching the iOS deletion restrictions.
- Detect referenced categories and payment modes through the activity references (categoryId and paymentModeId), not through the category type or icon.
- Present the Nextcloud share management as the trip's travelers section, covering both the trip participants and their access permissions.
- Handle revision conflicts with an explicit dialog offering to load the current server version or to force-overwrite it.
- Localize all new interface strings in English, German, Spanish, French and Italian.
- Preserve the frozen TeamTrip iOS synchronization contract, OCS routes, snapshot schema and permission semantics.

## 0.2.2

- Extend the declared Nextcloud compatibility range to Nextcloud 34 and 35, keeping the minimum at Nextcloud 31.
- Confirm the code base against the Nextcloud 35 platform changes (PHP 8.3 baseline, removed front-end aliases, removed back-end APIs, database requirements); no functional changes.
- Preserve the existing TeamTrip iOS synchronization contract, OCS routes, snapshot format and permission semantics.

## 0.2.1

- Rebuild the mobile trip overview with consistently left-aligned labels, compact rows and predictable spacing independent of Nextcloud theme defaults.
- Keep long activity titles, notes, locations and addresses inside their responsive cards on narrow screens.
- Add a cache-safe responsive stylesheet without changing the iOS synchronization API or stored trip data.

## 0.2.0

- Document and freeze the TeamTrip 0.1.8 iOS synchronization contract for GUI-only development.
- Redesign the trip overview with upcoming and past trip sections.
- Add trip-title search and filters for all, owned and shared trips.
- Show activity and revision counts in responsive, accessible trip cards.
- Replace technical activity type names with localized labels and recognizable icons.
- Remove activity UUIDs from the main table and prevent long values from creating oversized rows.
- Present activities as compact cards on narrow screens instead of a horizontally scrolling table.
- Add a read-only, iOS-inspired trip detail view with section navigation and a cost overview.
- Surface travelers, categories, payment modes, currencies, budgets and shares without exposing technical identifiers.
- Compact travelers, categories and payment modes into icon chips, aggregate meaningful budgets by currency and strengthen page-heading and anchor navigation contrast.
- Bust stale Nextcloud stylesheet caches and refine the trip detail with linked-user avatar badges, compact category/payment tiles and stronger location hierarchy.
- Recognize the trip owner's localized “Me” traveler as a linked Nextcloud account and keep category labels on one line.
- Prevent awkward category-name breaks and render real currency symbols instead of the generic currency placeholder.
- Group activities by local travel day and show time ranges, durations, time zones, notes, locations and costs responsively.
- Add trip status, currency-safe totals, category and traveler cost breakdowns, plus notices for incomplete cost assignments.
- Let trip owners add, update and remove Nextcloud shares through CSRF-protected web forms without changing trip snapshots.
- Align verified Nextcloud identities and share actions in compact rows, widen user search and use the established OCS sharing routes to avoid stale web-route caches.
- Preserve all existing OCS routes, snapshot semantics, permissions and persistence behavior.

## 0.1.8

- Fix scrolling by using Nextcloud's outer content viewport as the scroll container.
- Stack technical metadata labels and values to prevent overlap at every width.
- Add extra bottom space so expanded server information remains fully reachable.

## 0.1.7

- Replaced the generic suitcase with a dedicated TeamTrip map-and-route navigation icon.
- Prevented metadata labels and values from overlapping on desktop and compact layouts.
- Made the app content vertically scrollable when technical server information is expanded.

## 0.1.6

- Ship a new cache-safe SVG navigation icon for the Nextcloud app menu.
- Prevent localized metadata labels from colliding with values in trip cards.
- Improve responsive activity tables and traveler/share rows.

## 0.1.5

- Deliver the navigation icon as a newly named RGBA PNG to avoid stale icon caches and SVG theming/rendering incompatibilities.
- Keep the compact, high-contrast web layout without the redundant username pill.

## 0.1.4

- Use a newly named, cache-busting navigation icon with explicit light and dark variants.
- Rebuild trip cards with collision-free metadata rows and a responsive full-width layout.
- Improve text contrast, date readability, UUID wrapping and scaling on narrow screens.
- Remove the redundant account-name pill from the trip overview.

## 0.1.3

- Correct the light and dark navigation icon variants so the icon remains visible in Nextcloud's overflow menu.
- Improve secondary-text contrast throughout the web interface.
- Add German, English, Spanish, French and Italian web-interface localization matching the iOS app.

## 0.1.2

- Allow the authenticated read-only web pages to load without an unavailable initial CSRF token.
- Use an explicit white navigation icon instead of `currentColor`, which is not inherited by an externally loaded SVG.
- Add a dark icon variant for light navigation contexts.

## 0.1.1

- Register TeamTrip in the Nextcloud app menu using the current `navigations` metadata schema.
- Declare the application icon and link navigation type explicitly.
- Use the SPDX identifier for the AGPL license required by current Nextcloud releases.

## 0.1.0

- Initial Nextcloud synchronization API and server-state web interface.
