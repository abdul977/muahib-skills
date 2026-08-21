# Traps

Read this early. Each entry cost real hours in a real run, and most of them
present as something other than what they are.

Copy the relevant ones into your project's `.claude/agents/<project>-qa.md` so
every agent inherits them.

---

## 1. "My change is not reaching the browser"

Ranked by likelihood, check in this order:

1. **A service worker is caching cache-first.** This is the answer far more
   often than anything else, and it survives server restarts and clearing the
   build directory — which is exactly why it gets misdiagnosed as a build
   problem. It was blamed on the CSS toolchain, then on the dev server, before
   anyone checked.
   **Fix properly:** register the service worker in production only, and in
   development actively unregister it and purge its caches.
2. **A stale generated ORM client.** After a migration, the running process
   holds the old client and throws "unknown field" about a column that exists.
   Restart the server.
3. **Framework config changed.** `next.config.js` and friends are read at boot.
   Restart.
4. **A corrupt build manifest** after the server was killed mid-compile. Tell:
   every route 404s while application code still burns 60–80 ms per request.
   Clear the build directory.

Only after all four should you suspect your code.

---

## 2. The seed resets the database

`prisma/seed.js` and its equivalents very often truncate everything first. One
run wiped the working personas and a payment-verified booking mid-session.

- Read any script before running it.
- Never wire a resetting seed into a migration lifecycle.
- Keep persona setup in a separate additive script.
- Make this rule explicit in every agent brief.

---

## 3. An empty allowlist denies your own origin

`Permissions-Policy: geolocation=()` does not mean "default". It denies every
origin including yours, so the API throws before the browser ever prompts.

Consequence in a real run: every worker clock-in recorded "no GPS position" and
the geofence could never be evaluated — in production, silently, for the entire
life of the feature. The attendance evidence the platform sold was absent.

Use `geolocation=(self)`, `camera=(self)`. And test that a permission-gated
feature actually gets its prompt.

---

## 4. Framework body-size caps kill uploads

Frameworks cap request bodies — commonly 1 MB. It is often documented as a
setting for one subsystem (server actions) but applied across the pipeline, so
it also rejects a multipart POST to a plain route handler **before your handler
runs**. Your error path never fires, so you get a bare 500 with no stack.

Fifteen seconds of phone video is several megabytes. In a real run this meant a
liveness-video check had **never once completed** — and "Try again" was advice
that could not work.

Two rules:

- Any upload flow needs the cap raised explicitly.
- **Set the framework cap above your application's own limit**, so your
  readable "larger than the 25 MB limit" fires instead of a framework 500 the
  user cannot act on.

Tell: the log shows a body-limit error with the framework's own status code,
and your handler's logging is absent.

---

## 5. A guard test that scans nothing

```ts
// Not recursive. Scanned zero files. Passed while six files leaked PII.
for (const f of readdirSync(dir)) { … }
```

Any guard test must be shown capable of failing. Introduce a violation, watch
it go red, remove it. Do this when you *write* it and when you *inherit* it.

Related: a guard whose regex pins the old spelling of a rule goes silent when
the code moves. One matched `prisma.customerRequest.create(` and stopped seeing
the write path the moment it moved inside a transaction as `tx.…`. Match any
receiver.

---

## 6. Typecheck cannot see meaning

`bookingDay` stays a valid `string`, so every screen that renders a bare
weekday compiles and every test passes. Five such screens shipped in one run,
including the one a staff member uses to approve money.

There is no automated defence. The defence is opening the screen.

---

## 7. Non-raw strings in patch scripts

Writing a fix with a script? In Python, `"\\b"` in a non-raw string is a
**literal backspace byte**, not a regex word boundary. One landed inside a
security guard's regex and silently disabled it; `cat -A` showed `^H`.

- Use raw strings for anything containing backslashes.
- After scripted edits, scan touched files for control characters:

```bash
python -c "import io,sys;s=io.open(sys.argv[1],encoding='utf-8').read();print(sum(1 for c in s if ord(c)<9 or 11<=ord(c)<=12 or 14<=ord(c)<32))" FILE
```

- And re-run the affected tests, not just the typechecker.

---

## 8. Repro scripts must not touch live data

A diagnostic that calls a service against a **real** record will mutate it. In
one run this wrote a 64 KB dummy file into a real provider's biometric record,
set a six-month retention, and left a staff reviewer looking at a fabricated
"recording" — while the provider could not re-record because the attempt
already had one.

Build your own fixture, delete it in a `finally`. If you do contaminate
something: revert the row, delete the file, remove the audit entries that now
assert something untrue, and say so plainly.

---

## 9. Flaky tests are usually machine load

With several agents running, timeouts fire on slow imports rather than real
hangs. Before assuming a race:

- check how many agents are running
- look at whether the failure moves between runs

Then fix it properly rather than raising the timeout: one suite went from 17.4 s
to 1.4 s by replacing 59 simulated keystrokes with a single change event. Raise
a timeout only with a reason recorded next to it.

---

## 10. A redirect throws

In frameworks where `redirect()` works by throwing, a test that expects a return
value will fail with a confusing internal error. Assert the throw, then read the
resulting state from the database.

---

## 11. The permissive default that becomes permanent

Nullable permission columns, feature flags defaulting to "allow", mock identity
providers that auto-approve. Each is reasonable during migration and dangerous
once forgotten.

Rules:

- write down **why** the default is permissive and **what closes it**
- make closure a one-line change (a single constant)
- surface the affected records in the operator UI so the gap is visible
- if a mock provider exists, make production refuse to boot with it

---

## 12. Documented controls that do not exist

The most dangerous class, because it makes people *more* confident:

- a schema comment describing three permission tiers, with staff labelled
  against them and **no code reading the column**
- UI copy saying "a provider needs both checks before they are listed" when
  approving one check lists them immediately
- a route-handler comment correctly explaining why a config change is needed —
  where the config change was never made

**A correct diagnosis in a comment is not a fix.** When you find a stated
control, verify it and then either implement it or make the copy honest. Never
leave the copy claiming a boundary the code does not hold.

---

## 13. An alert must lead to an action that works

An overseer added a banner naming providers stuck in a bad state, with "Approve
them below." The Approve button was disabled precisely when a record was in
that state — so the alert pointed at a dead control. Clicking did nothing,
silently.

When you add a call to action, **press it as the user** and confirm the
underlying state actually changes.

---

## 14. Interactive CLI and login expiry

- Agent sessions expire; a whole wave can fail silently with an auth error.
  Check status rather than assuming progress.
- Interactive flags (`-i`) and editor-opening commands do not work in this
  environment.
- Failed-login lockouts (e.g. 3 attempts = 15 minutes) present as "wrong
  password" and will burn your time during persona testing.
