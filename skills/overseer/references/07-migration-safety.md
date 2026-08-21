# Migration safety

You reserve the schema centrally, so every schema and data change is yours.
This is how to make one without breaking a running system.

---

## Expand → Migrate → Contract

Never change a column in place. Three steps, and you may stop after any of
them:

**EXPAND** — add the new column as nullable, alongside the old. Nothing reads
it yet. Ship. Nothing can break: the old path is untouched.

**MIGRATE** — dual-write both columns from one computation, so they cannot
drift. Backfill the old rows. Switch reads to the new column, keeping a
fallback for rows not yet backfilled.

**CONTRACT** — make the new column required and drop the old one. **Only
after** the backfill has run in production and one reconciliation cycle has
passed green. That window is when a write path nobody thought of announces
itself.

Say plainly which step you have stopped at. In a real run a money migration
correctly stopped after MIGRATE and the handover said exactly why.

---

## Before touching the schema file

1. **`grep` the field everywhere first.** Count the blast radius: write paths,
   view models, display sites, seeds, test fixtures. A change with one write
   path and ten test fixtures is a different job from one with ten write paths.
2. **Validate before migrating.** Run the schema validator. A careless string
   replace once stranded a text-length annotation onto a date column; the
   validator caught it before the migration ran.
3. **Check whether the migrate command runs a seed.** Some tooling runs a seed
   as part of `migrate dev`. If a seed is wired into the lifecycle and that seed
   resets, migrating will wipe the database. Verify:
   - is there a `seed` entry in the ORM config or package manifest?
   - if yes, does that script truncate or reset?
4. **Count rows before and after** as proof nothing was lost, and put the
   counts in your log.
5. **Regenerate the client and restart the dev server.** The running process
   holds the old generated client and will throw "unknown field" errors about a
   column that exists on disk.

---

## Writing a backfill script

Never the seed. A separate, idempotent script with a dry run by default:

```
node prisma/backfill-<thing>.js          # report only, writes nothing
node prisma/backfill-<thing>.js --apply  # write
```

Requirements:

- **Idempotent.** Running twice changes nothing the second time. Re-runnable is
  what makes it trustworthy.
- **Report-only by default.** `--apply` is opt-in.
- **Separate what you KNOW from what you GUESSED**, and print both counts.
  A date derived from a real completion timestamp is known; a date inferred
  from a weekday name is a guess. Reporting them as one number is dishonest,
  and the guessed rows are exactly the ones a human should confirm.
- **Never invent a value for a row you cannot read.** Leave it, and list it.
- **Restore invariants, and print every correction.** If you now guarantee
  `weekday == weekday(date)`, bring old rows into line — an invariant with
  exceptions is not an invariant — but print the old and new values so the
  change is visible rather than silently erased.
- **Query in a way that works in both schema states.** Prisma rejects
  `where: { col: null }` once a column is required, so a script that ran
  between the two migrations then crashes instead of reporting "nothing to do".
  Use raw `IS NULL`. A migration tool that dies once its work is done is one
  nobody re-runs.

---

## Deriving instead of storing twice

If two fields must agree, **derive one and never accept it from the client.**

A booking that stores both a date and a weekday name should compute the weekday
from the date, server-side. Accepting both means they can disagree — and in the
real run they already had: two completed jobs were finished on a Thursday while
stored as Monday and Wednesday. Nothing noticed, because nothing compared them.

Derivation makes the disagreement impossible rather than unlikely.

---

## Date and time handling

- A calendar date with no time is a **date-only** column. Do not store a
  timestamp and hope.
- Date-only values round-trip as **UTC midnight**. Use UTC getters for every
  derivation. Local getters shift the day by one on any server west of
  Greenwich and silently move records.
- "What is today?" is the one question needing a real timezone — answer it in
  the zone where the *work* happens, not the server's and not the viewer's. A
  customer in London at 23:30 booking for Lagos is booking tomorrow, and Lagos
  has already started it.
- Put date formatting in one place so the confirmation email, the provider's
  list and the staff queue cannot spell the same day differently.

---

## After the migration: sweep the display layer

This is the step that gets missed, and typecheck cannot help you.

When a column's meaning changes, every place that *displays* the old field
still compiles. In one run, after adding a real date, five view models still
built their label by interpolating the bare weekday:

```ts
`${request.bookingDay} ${request.bookingStartTime}–${request.bookingEndTime}`
```

All five compiled. All tests passed. A staff member approving money saw
"Thursday" with no date. Only opening the screen found them.

So after any migration:

```bash
grep -rn 'oldField}' src --include=*.ts --include=*.tsx | grep -v test
grep -rn '\${[a-z]*\.oldField}' src --include=*.ts --include=*.tsx
```

…then browser-test every screen that shows the thing.

Also fix ordering: `orderBy: { weekdayName: "asc" }` sorts Friday before
Monday. That was meaningless before and is fixable now.

---

## Test fixtures are part of the migration

Making a column required breaks every fixture that does not set it. That is the
real cost of the change and it is better paid immediately than deferred.

Script it, and keep the fixtures internally consistent — if a fixture says
"Monday", give it a date that really is a Monday. A fixture that contradicts
itself teaches the next reader the wrong model.
