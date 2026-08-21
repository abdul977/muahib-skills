# Security review

Run this as a dedicated sweep in an early cycle, then re-check the money and
PII items whenever a repository or view model changes.

Every item here corresponds to a real defect found in a real run.

---

## 1. PII in client-bound payloads

**The single highest-value check.** In one run, `GET /api/providers` was listed
as a public route and used `include: { user: true }` — serving every provider's
bcrypt password hash, email, phone and national ID field to anyone on the
internet. The phone was the thing the platform charged a fee to unlock, so it
gave away the product as well as the credentials.

```bash
grep -rn "include: *{ *user: *true" src --include=*.ts --include=*.tsx | grep -v generated
grep -rn "include: *{" -A6 src/app src/repositories --include=*.ts | grep -B3 "user:"
```

The rule: **explicit `select` on every query whose result reaches a browser.**
Never `include` a user relation. Never select `password`, a national ID, or a
contact detail the viewer has not paid for or does not own.

### Make the guard real

A guard test that scans nothing passes forever. A real one looked like this:

```ts
// WRONG — readdirSync is not recursive. This scanned zero files and passed
// while six files leaked.
for (const file of readdirSync(dir)) { … }
```

So when you find a PII guard, **prove it can fail**: add a violation
temporarily and confirm it goes red, or check its file walk recurses. Then
remove the violation.

Also check the regexes actually match today's code. One guard looked for
`prisma.customerRequest.create(` and went silent the moment the write moved
inside a transaction and became `tx.customerRequest.create(`. Broaden to any
receiver:

```ts
/\w+\.customerRequest\.(create|update|upsert|updateMany)\s*\(/g
```

A guard that goes quiet when code moves is worse than no guard, because its
silence reads as approval.

---

## 2. Money

- **Integer minor units everywhere.** Grep for `Float` in money columns and for
  `parseFloat`/`toFixed` in money paths.
- **One source for each rate.** A commission computed in four files will drift.
  Worse, if it is computed in the browser for display and on the server for
  billing, the two agreeing is a coincidence maintained by hand.
- **Round once, in integer minor units.** Computing a percentage in floating
  point then calling `.toFixed(2)` rounds a number that has already lost
  precision.
- **The ledger invariant.** Verify it directly against the database every few
  cycles:

```js
balance === sum(transactions)          // per wallet
gross   === platformFee + tax + insurance + net   // per payout
```

- **Nothing may write a balance without writing a ledger entry.** Grep for
  direct balance updates.
- **Separate authorising from moving.** "Approve payout" and "record the
  transfer left the bank" are different facts and should be different actions.
  Note that if one person can do both, the separation is cosmetic — flag it.

---

## 3. Authorization

**A server action is a public HTTP endpoint.** Anyone who can construct the
request can invoke it. Hiding the button changes nothing.

```bash
# every exported server action
grep -rn "^export async function" src/actions --include=*.ts | wc -l
# every one that checks the caller
grep -rn "requireCapability\|requireRole\|role !== " src/actions --include=*.ts | wc -l
```

Those two numbers should reconcile, and you should be able to explain any gap.

### Roles that exist but are never read

Check whether a role column is actually enforced:

```bash
grep -rn "staffRole" src --include=*.ts --include=*.tsx | grep -v generated
```

In a real run this returned **nothing**, while the schema defined three tiers
with their policy in the comments *and real staff were labelled against them*.
Every gate was a single `role !== "ADMIN"` binary. So an account labelled
"support agent — customer-facing, non-financial" could approve a payout, mark
it paid, decrypt a national ID and refund a dispute.

That failure mode is worse than having no roles, because **the labels create
confidence.** An operator reading "SUPPORT" assumes a boundary exists and stops
checking.

If you find this, build the matrix as a **pure, tested function** — not
scattered conditionals:

```ts
export function can(role, capability): boolean
export function refusalMessage(capability): string
```

Two details that matter:

- **Refusals must name the role that CAN.** "Forbidden" makes an operator ask a
  colleague to click it for them — precisely the workaround the separation
  exists to prevent.
- **Decide what an unlabelled account means, and write down why.** Fail-closed
  locks working operators out mid-shift; fail-open is a known hole. Either is
  defensible; an undocumented default is not. If you choose permissive, make it
  temporary, surface the unlabelled accounts in the UI, and leave one constant
  to flip.

And distinguish a permission refusal from a system error in the UI. "Could not
load payouts right now" for a permission problem sends the operator to retry,
then report a bug, then ask someone else to try — all wasted, and the third
defeats the control.

---

## 4. Sensitive data at rest and over time

- **National IDs / government numbers encrypted at rest** (AES-256-GCM or
  equivalent). **Never rename the encryption salt or key derivation constant** —
  it makes every stored value undecryptable. Leave a comment saying so.
- **Masked by default in every list.** Full values revealed one record at a
  time, with a stated reason, written to an audit log *before* decryption.
- **Biometric and location data: bounded retention.** Set a deletion deadline
  when the record is created, and have a purge path that actually runs.
- **Consent before biometric capture**, recorded with a timestamp. Required by
  Nigeria's NDPA 2023 and equivalents elsewhere.
- **No sensitive media under a public static directory.** Serve through an
  authorising route. Random UUID filenames, never user-supplied names.
- **Path traversal**: any function resolving a stored path must refuse anything
  outside the storage root.
- **`Cache-Control: private, no-store`** on sensitive media responses, or it
  sits in the browser's disk cache after sign-out.

---

## 5. Audit trail

Everything sensitive or money-moving is audited with: actor, action, entity,
before and after, and a sensitivity flag.

"It changed" is not auditable — you need the previous value. A site-location
correction that records only the new coordinates cannot answer "what was the
geofence when that shift was judged?"

Note: an audit writer that swallows its own errors (`try/catch` with a log)
cannot be the cause of a request failure — useful when tracing a 500.

---

## 6. Headers and framework defaults

Read the security headers and **test that each one does what you think**:

- `Permissions-Policy: geolocation=()` is an **empty allowlist**, which denies
  the site's own origin. In a real run this meant every clock-in recorded "no
  GPS position" and the geofence could never be evaluated — in production,
  silently. Use `geolocation=(self)`.
- Open `camera=(self)` only if a flow needs it, and keep `microphone=()` closed
  if the flow is visual. Collecting more than you need is how an incident
  starts.
- Body size limits: frameworks cap request bodies (commonly 1 MB). Any upload
  flow — video, images, documents — must have this raised, and **set it above
  your application's own limit** so your readable error fires first rather than
  a bare framework 500.

---

## 7. Rate limiting

Authenticated does not mean unlimited. Media reads, unlock/purchase endpoints,
OTP sends, and login all need caps. Note which have none.

---

## 8. Session and auth edges

- What happens when a token expires mid-action? Does the user lose typed work?
- Failed-login lockouts: know the threshold, because it presents as "wrong
  password" and will waste your own time during testing.
- Does a service worker cache authenticated pages or POSTs? Could one user see
  another's cached data?

---

## Reporting a security finding

Name the exposure and the business consequence, not just the code shape:

> `include: { user: true }` on a public route ships bcrypt hashes, email, phone
> and national ID to anonymous callers. The phone is what the ₦100 unlock fee
> sells, so this gives away the product as well as the credentials.

Then fix it, then **re-verify from the outside** — call the endpoint
unauthenticated and read the payload.
