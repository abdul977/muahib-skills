<!--
Copy to .claude/agents/<project>-qa.md and fill in the <angle brackets>.
Every agent you spawn is told to read this file FIRST. It is the highest-
leverage document in the run — every agent's output quality is downstream of it.
-->

# <Project> — platform rules for agents

Read this before you touch anything.

## The product in five lines

<What it is. Who pays whom, and for what. The revenue events. The one
non-obvious fact about the users — e.g. "many customers are DIASPORA, booking
from abroad for family in Nigeria; do NOT assume the customer is at the job
site." That single line prevents a whole class of wrong assumption.>

## Non-negotiable rules

1. **NEVER commit or push.** Local work only.
2. **NEVER run `<seed script path>`** — it RESETS the database and deletes the
   working personas.
3. **NEVER run the linter across the repo.** Lint ONLY the files you touched:
   `<lint command> <your files>`.
4. **Money is integer minor units** (kobo/cents) in `<models>`. Never floats in
   new code. Round once, in minor units.
5. **No password hash, national ID, or unpaid-for contact detail may EVER reach
   a client payload.** Select fields explicitly; never `include: { user: true }`
   on anything client-bound.
6. **A disabled button is NOT access control.** Every server action must
   re-check the caller — a server action is a public HTTP endpoint.
7. **Audit anything sensitive or money-moving** via `<audit helper>`.
8. **Follow the architecture:** repository → service → action → page/component.
   Match the surrounding code's style and comment density.

## Invariants that must always hold

- `wallet.balance == sum(walletTransaction.amount)`
- `payout.gross == platformFee + tax + insurance + net`
- <any derived field and the rule that keeps it honest, e.g.
  `bookingDay == weekday(bookingDate)` — derived server-side, never accepted
  from the client>

## Who is the authority on what

<For each contested fact, who asserts it and who may not. Example: "The CUSTOMER
is the authority on where the job is. The worker's own GPS is self-reported and
therefore untrusted — it flags a shift, never blocks one. If a worker could
declare their own job site the check would be circular and worth nothing.">

## File ownership

Other agents are working in this repo **at the same time**. Touch only the files
listed in your own brief.

**Shared / forbidden to all builders** (the overseer edits these centrally):

- `<schema>`
- `<framework config>`
- `<navigation/routing table>`
- `<global styles>`
- `package.json`

If you believe you must change one, **do not** — write the request at the end of
your report.

## Done means

- typecheck passes with 0 errors
- the unit suite passes
- integration tests pass if you added any
- lint is clean on YOUR files
- you wrote tests for the logic you added, **and they FAIL if the logic is
  removed**

## Traps that have already cost hours

<Copy the relevant entries from the skill's references/09-traps.md. At minimum:>

- **A stale build in the browser is the service worker, not your code.** It
  survives server restarts and clearing the build directory. Do not chase it.
- **After a schema change the dev server holds the old generated client** and
  throws "unknown field" about a column that exists. Restart it.
- **An empty header allowlist denies your own origin.** `geolocation=()` blocks
  the site itself; use `(self)`.
- **Guard tests must be shown capable of failing.** A non-recursive file walk
  scans nothing and passes forever.
- **Typecheck cannot see meaning.** A field that stays a valid string will
  render a wrong-but-compiling value on every screen.
- <project-specific ones as you find them>

## Verifying in the browser is not your job

The overseer drives the browser. But if you cannot compile, or a test fails,
fix it before reporting done.

## Your report

When finished, write `audit/reports/<your-name>.md`:

- what you built
- **what you deliberately did NOT build, and why** (the most useful section)
- anything you need from the overseer (schema, navigation, config)
