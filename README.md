# Short Stays

**How do you sell two suites separately and as one wing without selling the same bed twice?** Short Stays is a working reservation system for two fictional hotels. It combines a guest checkout with a staff console for inventory, pricing, cancellation policies and access control.

Built with Laravel 13, PHP 8.4, MariaDB, Next.js 16, React 19 and TypeScript.

![Alder and Tide guest calendar showing a four-night selection and nightly prices](docs/screenshots/storefront.png)

*Guests see nightly prices, stay restrictions and remaining capacity before requesting a quote.*

![Manager's reservation calendar showing direct bookings and shared capacity](docs/screenshots/inventory.png)

*On 2–4 January one suite is booked and the whole wing becomes unavailable. On 7–9 January a wing booking uses both suites. Only green cells represent direct bookings here.*

![Super-admin viewing Juniper House with both hotel links visible](docs/screenshots/properties.png)

*The super-admin can switch hotels. Each manager has the same role and access to just one hotel.*

## Run locally

> **Local demonstration only.** Anyone who can reach the account picker can become a super-admin. Use fictional data. Payments and refunds are simulations. Keep the loopback bindings and never expose this stack through a public host, proxy, tunnel or port forward.

Use Git, a POSIX shell, OpenSSL and a running Docker installation with Compose v2 supporting `up --wait`. Allow internet access for the initial downloads and leave TCP ports 8887 and 8888 free. Run from a fresh directory with no Compose project overrides.

```sh
git clone https://github.com/bruceanwyl/short-stays-showcase.git
cd short-stays-showcase
./scripts/start.sh
```

The script generates local secrets, installs locked dependencies, starts MariaDB, migrates and seeds the showcase, builds the frontend and starts the API, scheduler and web server. Keep both generated environment files private. The first build may take several minutes.

1. Open [Alder & Tide](http://localhost:8888/properties/alder-and-tide) and choose available dates. Book a Garden Suite and confirm within the two-minute hold. Check the same nights for the Entire Garden Wing.
2. Open the [staff portal](http://localhost:8888/admin) in another tab. Sign in as the Alder & Tide manager and select **Reservations**. Compare the remaining pool capacity with the booked and shared cells.
3. Sign out and select the Juniper House manager. Look for Pine Loft in the catalogue. Sign in as Morgan Reed to switch between hotels. The second [guest storefront](http://localhost:8888/properties/juniper-house) has its own calendar.

The screenshots use two synthetic bookings made through the API. A fresh installation starts with an empty reservation calendar. Dates and rates vary with the local demo date.

### Check the build

```sh
./scripts/prove.sh
docker compose exec -T web npm run typecheck
docker compose exec -T web sh -c 'node --experimental-strip-types --test tests/*.mjs'
docker compose exec -T api composer audit --locked
docker compose exec -T web npm audit
```

The proof rebuilds only the disposable `stays_test` schema inside this Compose project. It covers the forward migration, competing requests for shared capacity, booking terms and property boundaries. Never point it at another database.

### Stop and restart

Run `docker compose down` to stop the services and retain bookings. Use `docker compose up -d` to restart an existing build. For a **destructive reset of this showcase only**, verify the project is `short-stays-showcase` with `docker compose ps`, then run `docker compose down --volumes` here and repeat `./scripts/start.sh`. This deletes the showcase database volume including all demo bookings.

## Engineering notes

- **Concurrency.** The API locks a physical inventory pool and checks every night up to the exclusive checkout date. A suite takes one of two capacity units and the wing takes both. Closures, confirmed reservations and unexpired holds consume capacity. Deadline checks release expired capacity even between scheduler runs.
- **Pricing and contracts.** The server checks the quoted total and revision when placing a hold. Money uses integer minor units. The rate plan can override the check-in night's policy, which can override the listing default. The hold freezes the price and terms. Later revisions leave earlier bookings intact. At an exact cancellation cutoff the next tier applies, subject to any qualifying grace period.
- **Authorization.** Sanctum authenticates staff. Laravel Gate combines Spatie permissions with property memberships through model policies. The global super-admin override falls through for ordinary accounts. Scoped queries and submitted references enforce ownership. The UI reads effective capabilities from the server.

Read the [architecture and lifecycle](docs/architecture.md), [permission matrix](docs/authorization.md) and [Laravel OpenAPI contract](docs/openapi.json). The API listens at http://localhost:8887/api. The frontend proxies API requests and provides a local `/api/demo-session` account picker.

## Scope and authorship

Bruce Anwyl directed the product design, architecture and review. AI assistance contributed to implementation, testing, documentation and the original illustrations. This portfolio snapshot demonstrates booking logic and local workflows. Production use would require real identity management, payment integration, deployment security, operational monitoring and independent review.

Application code and original artwork © Bruce Anwyl. All rights reserved. No open-source licence is granted for the application. See [third-party notices](THIRD_PARTY_NOTICES.md) for separately licensed material.

AI assistance · by-tigger
