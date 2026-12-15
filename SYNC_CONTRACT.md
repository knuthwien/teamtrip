# TeamTrip iOS sync compatibility contract

TeamTrip for Nextcloud 0.2.0 is a web-interface release based on the signed 0.1.8 server implementation. The iOS app must continue to synchronize without an update.

## Frozen compatibility surface

Until a separately reviewed sync release is planned, web-interface work must not change:

- the OCS route paths, verbs or authentication requirements in `appinfo/routes.php`;
- the response keys, HTTP status codes or conflict behavior in `ApiController`;
- snapshot schema version 1 or the meaning of fields written by iOS;
- revision handling, including `baseRevision`, `force` and HTTP 409 conflicts;
- owner, edit and read permission semantics;
- soft deletion behavior;
- database tables, columns or migrations;
- `TripRepository` persistence behavior.

## Allowed 0.2.0 changes

- read-only parsing of existing snapshots for the Nextcloud web interface;
- web page controllers and GET query parameters that do not affect OCS routes;
- PHP templates, CSS, accessibility and responsive behavior;
- translations and documentation;
- later, separately reviewed web-only actions using the existing API contract.

The 0.2.0 web share forms reuse the unchanged OCS sharing routes and are limited
to the existing `read` and `edit` share records. They do not write to the trip
snapshot, increment its revision or change any OCS response.

## Regression checklist

Before packaging a release candidate, verify with the existing iOS app:

1. An owner can list, upload, update and delete a trip.
2. An edit share can list, download and update a trip.
3. A read share can list and download a trip but receives a forbidden response when writing.
4. A stale revision still returns HTTP 409 with the current snapshot and revision.
5. A removed share disappears from the affected iOS account after synchronization.
6. A server-deleted trip follows the established iOS recovery flow.
7. Existing 0.1.8 trips remain readable in the web interface and on iOS.

Any change outside this contract requires an explicit compatibility review and must not be bundled into a GUI-only iteration.

## Snapshot schema version 2 (0.4.0 sync release)

The compatibility review for schema version 2 is `Phase3_Sync_0_4_0/DESIGN_CURRENCIES.md` (currency logic with TeamBill parity). It was approved and is implemented by Nextcloud 0.4.0 together with TeamTrip iOS 1.3 (Build 1). Version 2 extends the snapshot as follows; everything else keeps the version 1 meaning.

- `schemaVersion` is `2`.
- `trip.currencies`: optional list of the trip's additional currencies. Each entry carries the ISO-4217 `code` (three letters, different from the main currency), the conversion rate `rateToMain` (decimal number, decimal point, value of one unit of the currency expressed in the main currency: 1 USD = 0.92 EUR, conversion by multiplication) and the integer display `order`. The main currency (`trip.currencyCode`) implies the rate 1 and never appears in the list.
- `item.currencyCode`: optional cost currency of an activity. A missing or empty value means the main currency, so version 1 snapshots and existing activities remain valid without migration.
- `budgets` remain defined in the main currency.

Frozen semantics of version 2:

- Clients with currency support (iOS 1.3, web 0.4.0) accept versions 1 and 2 when reading and write version 2.
- Clients without currency support accept only version 1. The rollout order is therefore binding: iOS 1.3 (TestFlight) must be delivered before the server is updated to 0.4.0, because a server that accepts and produces version 2 snapshots would otherwise block every current iOS device (the app rejects v2 downloads, and a v2 upload of an old build is rejected by the 0.4.0 guard as well).
- `ApiController` accepts `schemaVersion` 1 and 2 and stores snapshots verbatim; summary fields (title, departure, arrival) and all permission, revision and conflict behavior are unchanged.
- The web performs read-modify-write of the full snapshot, preserves unknown fields and lifts version 1 snapshots to version 2 on every write; new trips created on the server are written as version 2 with an empty currency list.
- Conversion: `amountInMain = amount * rateToMain`. Costs without a configured rate contribute their raw amount to the main-currency totals and are reported as incomplete data; they are never silently dropped.
- Currencies referenced by activities cannot be removed (the web blocks them like categories and payment modes, iOS blocks them in its currency manager).

Additional regression checks for the 0.4.0 release candidate, on top of the list above:

8. An iOS 1.3 device uploads a trip with additional currencies and per-activity cost currencies; the web displays codes, rates and the converted totals, and a subsequent web change (for example renaming a category) preserves `trip.currencies` and every `item.currencyCode`.
9. A version 1 snapshot uploaded by an older iOS build or created before the release remains readable and editable in the web; the first web write lifts it to version 2 and iOS 1.3 accepts the result.
10. A v2 upload to a 0.3.0 server still fails with HTTP 400 (the old build only accepts version 1), while a 0.4.0 server accepts both versions.
11. Costs recorded in a currency without a rate are listed in the incomplete-data notice and keep their raw amount in the main-currency total.
