# Short Stays architecture

```mermaid
flowchart LR
  Browser[Guest or staff] --> Next[Next.js / React UI]
  Next --> API[Laravel JSON API]
  API --> Auth[Sanctum + Gate + model policies]
  API --> Quote[Booking domain]
  API --> Policies[Cancellation evaluator]
  Quote --> Maria[(MariaDB/InnoDB)]
  Policies --> Maria
```

The UI and API are separate runnable applications. Next proxies same-origin /api requests to Laravel; the browser never connects to the database. Prices and cancellation estimates presented by the UI are advisory until the API validates the quote revision and total, then acquires the pool row lock and creates a hold.

## Data model
```mermaid
erDiagram
 PROPERTIES ||--o{ RESOURCE_POOLS : owns
 PROPERTIES ||--o{ CANCELLATION_POLICIES : owns
 USERS }o--o{ PROPERTIES : membership
 RESOURCE_POOLS ||--o{ ROOM_TYPES : underlies
 RESOURCE_POOLS ||--o{ RESERVATIONS : capacity
 RESOURCE_POOLS ||--o{ MAINTENANCE_BLOCKS : unavailable
 ROOM_TYPES ||--o{ DAILY_RATES : materializes
 ROOM_TYPES ||--o{ RATE_PLANS : markets
 CANCELLATION_POLICIES ||--o{ POLICY_REVISIONS : versions
 CANCELLATION_POLICIES ||--o{ ROOM_TYPES : default
 CANCELLATION_POLICIES ||--o{ DAILY_RATES : check_in_assignment
 CANCELLATION_POLICIES ||--o{ RATE_PLANS : optional_override
 ROOM_TYPES ||--o{ RESERVATIONS : sells
 RATE_PLANS ||--o{ RESERVATIONS : priced_by
 POLICY_REVISIONS ||--o{ RESERVATIONS : fixed_terms
```

Reservations bind to one physical pool, sellable listing, offer and cancellation revision. They retain a quotation snapshot and contract rule snapshot. The guest capability is a randomly generated opaque value; only a SHA-256 digest is stored. Quoted values are not trusted from the client.

## Lifecycle

```mermaid
stateDiagram-v2
 [*] --> Held: quote and pool lock
 Held --> Expired: server now >= expires_at
 Held --> Confirmed: simulated payment before expiry
 Held --> Cancelled: release
 Confirmed --> Cancelled: policy-derived hypothetical refund
```

Expiry is derived from the immutable deadline. It does not require a scheduler to restore availability. Expired holds are never converted. Active held rows and confirmed reservations consume capacity each night; cancelled and expired records do not. Concurrent mutation ordering is pool lock then reservation lock. Commercial edit transactions also acquire pool locks before changing quote-affecting data. Money is integer cents; discounts/refunds are rounded half up once in minor units. The proof uses an independent test schema and two distinct PHP processes, not isolated parallel-runner databases.

## Cancellation resolution

A room's base policy provides the fallback; the materialised check-in night can override it; a rate plan can explicitly override both. Only the check-in night determines the policy, even if the stay spans later season boundaries. Quote resolves the active revision. Hold pins the name, rule snapshot, revision ID, price and property time-zone/check-in assumptions. New policy edits append a revision and move the active pointer without modifying old contracts. A no-op rule edit does not create an identical revision.

At a given instant the evaluator selects the earliest not-yet-reached cutoff, comparing in UTC. At the exact boundary the next tier applies. If the date was sufficiently far away at confirmation, a booking-mistake grace period can make the actual refund 100%, provided the cancellation is within the grace period and before check-in. The display-advance rule may indicate the next tier when a full-refund window is nearly finished; it never lowers the mathematical refund. The staff preview allows explicitly entered proposed booking and evaluation instants.

The fictional policy and refund simulation are illustrative, not legal terms or actual settlement. This demo uses one named property zone; multi-property timezone configuration is a future extension.

## Guest range calendar

The React calendar requests an inclusive, bounded date-window projection from `GET /api/properties/{slug}/calendar`. It shows materialised per-night prices, remaining sellable units and availability from the same pool query used by the quote engine. A pair of local-date selections determines the half-open occupancy range. The component supports tap-tap, mouse drag with live preview, repeating/new arrival selection, month navigation, and clear. The selected arrival's minimum and maximum LOS determines allowable departure dates; the API independently enforces identical rules when quoting or holding. A blocked night cannot be occupied, but may be used as the departure boundary of an otherwise available stay. Invalid ranges report a blocked night or rule; completing a valid range automatically requests a fresh quote. Refresh and focus re-read availability; separation of quote, hold and transaction remains authoritative even when another browser changes inventory.

## Merchant pricing and checkout

A listing has editable, validated commercial configuration and a draft/published state. A dedicated or shared physical pool is assigned at creation. The pricing materializer applies the highest ordered matching season (inclusive date range and weekday filter), then the first matching weekday adjustment. Both nightly and extra-guest streams are rounded half-up to whole currency units; a manual price override survives rebuilding. Rate rebuilds are serialized with reservation mutations by the pool lock and never update confirmed or held reservations. The nightly calendar and quote resolve the same materialised price, min/max arrival restrictions and policy ID; a date not yet materialised uses the same computation.

Per-room quotes include an extra-guest stream only for guests beyond the included occupancy; per-guest quotes multiply the nightly rate by occupation instead. The backend rejects finite guest limit violations and unknown add-ons. Fee calculations support per stay, night, person, person-night and percentage; required add-ons are always included. Checkout due now excludes pay-at-property amounts, adds the refundable charge-and-refund liability, and omits offline damage deposits; total stay excludes refundable liability. Quotes and holds freeze totals, fee breakdown and applicable cancellation revision. The cancellation refund uses the paid non-deposit amount and releases the simulated deposit separately.

The guest Book now button creates a short hold and navigates to /properties/{slug}/checkout; the explicit Edit your booking action releases it. Confirmation reveals the fictional street address. Public listing/calendar endpoints exclude drafts, while role-gated staff calendars can preview them. All address modes and imagery are fictional and the map is schematic.

## UI component system and cancellation presentation (29 December)

All application interfaces are React/TypeScript and Next.js. Generated shadcn/ui new-york registry components backed by Radix are used for form controls, select, checkbox, radio group, dialog, alert dialog, tables, tabs, badges, labels, cards and buttons. Theme tokens preserve the fictional hotel's original visual identity. The calendar is a domain-specific custom React component because it combines drag range selection, prices, occupancy and arrival/departure business rules. The number stepper composes shadcn Input and Button; all increments/decrements are one whole displayed unit, regardless of currency or percentage storage precision.

The current default policy revisions are Standard Flexible (30 days full, 14 days half, from the exact 14-day cutoff no refund) and Strict Non-Refundable (no refundable ladder). Both have a separate 24-hour risk-free booking exception for bookings at least 72 hours ahead of check-in. The last zero-day rule is a computational sentinel: the displayed final interval begins at the previous tier's cutoff, never “near check-in.” Existing booked snapshots retain the old policy name, rules and property-local time. Unmodified original seed policies were advanced by migration to new revisions; merchant-customised rules are preserved.

API presentation fields expose property-local check-in, deadline, tone, past/current/future status, grace visibility and live deadline seconds; shared React summary and dialog are used in the guest page, confirmed reservation and staff simulator. Green signifies full refund, amber partial, red non-refundable; missed rows are grey and struck through, future rows neutral. Labels and icons reinforce colour. The booking grace note is separate and green; it is hidden when ineligible, or when a full-refund window already extends beyond it. Confirmed bookings display their exact grace deadline if applicable, capped at check-in. Live presentation refreshes the quote at real rule boundaries; mathematical refund uses the frozen revision independently of display advancement. No artificial urgency is manufactured.

## Product maintenance and rolling calendars

The catalogue and four-stage creation wizard use one transactional endpoint. All commercial changes and closures serialize against the affected pool; copy starts a fresh offering and copies only rule/plan definitions. An effective-rate staircase is stored inside the validated listing aggregate, with unique dates and no overlapping regimes. Its nightly projection persists the included-guest count and CTA/CTD flags. Legacy continuous base rates remain compatible; the editor converts them to an explicit schedule. The computed rate is unavailable prior to the earliest effective date unless a manual override explicitly supplies one. Quotes compute extra guests per night, not merely per stay.

The selection window is inclusive of the last bookable night, the earlier of the rolling limit and optional fixed date. The next morning is a valid checkout; CTA and CTD independently govern the respective endpoints. The bounded materialisation extends 30 days beyond the selectable window; the local scheduler extends only the missing computed tail, with manually authored overrides retained on shortened horizons. The explicit daily scheduler and manual command supplement immediate rule-driven rebuilds. No scheduler is required to release expired holds.

Listing details, roster of beds and amenities, address/privacy, check-in/out times, pool capacity, closure maintenance and draft publication are all authorable; the public API returns only redacted presentation and published listings. Staff reservation schedule queries a bounded range of actual active obligations using stable room IDs, not just the last 100 history rows. Every reservation's historical display name, address, fees and policy terms remain immutable in its snapshot.

## Guest navigation and receipt session

The three Next.js routes (product, checkout, order-confirmation) are intentionally separate. The guest capability is stored only in the browser session; the receipt reference in the URL selects a locally stored capability and never authenticates a request on its own. Successful confirmation moves the capability to a per-reference receipt key, clears just the matching active hold key and replaces checkout history. The receipt loads via read-only server GET (not a payment retry). Book again or Return to product returns to the selected listing and starts an empty calendar; confirmed bookings retain capacity and the latest receipt stays available. A new active hold can be released without touching prior orders. Reference, confirmed status, totals and cancellation terms remain authoritative API state.

## Inventory calendar projection

The staff inventory schedule is a read-only projection, not a second stock ledger. A pool of two tokens has two rows for a one-token offering and one row for a two-token offering; all three refer to the same supply. For each day, direct reservations occupy offering-specific slots first (one lane for the stay). Remaining sellable slots equal floor(available pool tokens / required tokens). Other rows receive shared-pool restriction or maintenance status, never a phantom reservation reference. Pool-level numbers expose the common capacity; checkout is half-open and expired holds excluded. The API uses a database snapshot and the authoritative Booking::capacity function. It can expose historical lanes created by previous higher capacities rather than hide historical direct bookings. No permanent physical room assignment or new inventory ledger is inferred.

## Admin chrome and theme

The route layout owns the admin-only metadata and light/dark context. A persisted browser preference applies a root theme marker while the admin route is mounted, so Radix portal content shares the same color tokens. Leaving admin removes the marker. Initials come from fictional account names and stay consistent when roles change. Menu items representing out-of-scope settings are disabled; sign out uses the existing staff token revocation. Refresh data queries the overview API without a browser reload.

## Property scope and migration

A property slug resolves a UUID. Room types, reservations and closures inherit ownership through the resource pool. Plans and nightly rates inherit it through the room, and revisions belong to stable property policies. Eloquent scopes constrain staff projections and model policies use actual ownership. Two properties share the demo clock and USD. Browser entry points are /properties/{slug} and /admin/properties/{slug}. Legacy guest pages redirect to Alder, retaining receipt references and its original storage keys.

The forward-only MariaDB migration uses CREATE TABLE LIKE, maps ascending integer IDs to UUIDv7, rewrites relational references, user morphs, role pivots and nested pricing policy references, and restores foreign keys before a single RENAME TABLE swap. Existing reservation UUIDs and immutable snapshot JSON are retained. Sanctum's internal token counter, framework session keys and infrastructure tables retain their native identifiers. Guest references remain separate from keys.

Stop writers and the scheduler before upgrading a previous installation. Take a private dump, validate a restore in stays_test and check the migration proof before applying the forward migration and seeder. DDL is not transactional. A pre-swap interruption may leave next_ tables and a post-swap interruption may leave legacy_ tables. Check schema and migration history before retrying. Recovery requires a verified backup. The copy is sized for a local demo and loads one table at a time in memory.

The Quotation service calculates eligible offers, while Booking serializes inventory changes and rechecks the quote under lock. PricingRules validates commercial configuration separately from nightly materialization. The frontend keeps a single draft for interdependent commercial fields. Staff editors and cancellation terms live in separate components shared by the relevant screens.
