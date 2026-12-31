# Authentication and authorization

The sign-in screen selects fictional accounts on localhost. Never expose these shared demo passwords on a public host. Sanctum verifies the bearer token issued after password verification. Sessions expire in four hours and logout revokes the current token. Guest holds use separate, random reservation capabilities stored per property and receipt in the current tab. Only the digest is persisted.

## From request to model policy

1. `/api/admin/properties/{property:slug}` binds a Property. Sanctum authenticates, then `can:view,property` runs PropertyPolicy. A manager needs both reservations.view and a membership.
2. A Form Request checks the actual resource through Laravel Gate. For a room, `$user->can('update', $room)` dispatches [RoomTypePolicy](../backend/app/Policies/RoomTypePolicy.php) by convention. The policy requires rates.manage through Spatie's native Gate callback and membership of the property owning the room's pool.
3. [PropertyRequest](../backend/app/Http/Requests/PropertyRequest.php) also matches the owner to the URL and checks submitted references, including copied listings, plans, pools and nested pricing policy choices. Known foreign records return 403. The application queries use atProperty scopes. Public queries require published listings and match guest tokens to the property's pools.
4. Controllers pass validated data to application services. Pool locks, contract snapshots, availability, expiry and pricing checks remain in force for every identity. Resources expose API data and ApiExceptions maps failures to ErrorResource.

[AuthorizationServiceProvider](../backend/app/Providers/AuthorizationServiceProvider.php) returns true from Gate::before for the exact super-admin role and null otherwise. Ordinary requests fall through to Spatie and Laravel model policies. Morgan Reed has no explicit permission grants. [StaffAccess](../backend/app/Authorization/StaffAccess.php) evaluates each configured capability and each property through Gate. The login and me responses include properties, permissions and manage_master. Property navigation reloads the staff page so selections and records cannot carry across hotels.

The original manager, receptionist and administrator belong to Alder & Tide. Rowan Vale has the same manager role and only Juniper House membership. Global overrides do not imply a membership row. Staff listings show explicit members of the selected hotel. Administrators cannot edit their own role, grant or revoke master, or edit accounts shared with another property. A master can grant and revoke super-admin on another member. Role assignments remain global per account.

## Permission matrix

| Capability | Administrator | Manager | Receptionist |
| --- | --- | --- | --- |
| `configuration.manage` — view staff and change assigned roles | Yes | No | No |
| `inventory.manage` — maintain shared pools and closures | Yes | Yes | No |
| `rates.manage` — listing setup/publication, price rules, rate plans and staff pricing preview | Yes | Yes | No |
| `policies.manage` — create, revise and simulate cancellation policies | Yes | Yes | No |
| `reservations.view` — overview, reservation details and calendar | Yes | Yes | Yes |
| `reservations.cancel` — cancel reservations | Yes | Yes | Yes |

All three staff roles can read the overview. Deliberately, the local demonstration shows commercial configuration to receptionists read-only because the overview combines the catalogue, pools, pricing, policies and booking data; it does **not** give receptionists permission to change those records. If a production receptionist must not even read rate/policy configuration, separate those API projections and add dedicated view permissions. The administrator endpoint rejects attempts to change the current user's own role.


## Review limits

The account picker is a demo convenience. Replacing it with production identity management, MFA, access reviews, audit logs and narrower reception projections is outside this local exercise. The Next.js demo-session route accepts only the five fictional identities and supplies a locally generated password to Laravel on the server.
