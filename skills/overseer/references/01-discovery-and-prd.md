# Phase 1 — Understand the product, not just the code

You cannot audit against a spec you do not have. Most projects handed over in
this state have no current spec: there is a README from month one, a schema
that has drifted, and a founder who knows the answers but has not written them
down.

Reconstruct the spec first. It takes an hour and it is what makes every later
finding defensible instead of a matter of taste.

---

## 1. Get it running before you read it

Run the app. Log in. Click through as each kind of user. You are looking for
the shape of the thing, not defects yet.

If you cannot get it running, that is finding number one and it blocks
everything — a project only a developer can start is a project with no
operators.

Note the stack precisely: framework and major version, ORM and version,
database, test runner, linter, package manager. Version matters more than it
looks — framework defaults change between majors and silently break things
(see `09-traps.md`, the body-size limit).

## 2. Find the personas, and use their real accounts

Almost every such project has seeded personas. Find them and their password.
Look in seed scripts for a shared constant.

Write them down in your log with role and label:

```
amina@…      CUSTOMER   books for family abroad
isa@…        WORKER     verified, has completed jobs
bello@…      WORKER     awaiting verification  <- the interesting one
chidi@…      ADMIN      staffRole=MANAGER
grace@…      ADMIN      staffRole=SUPPORT
```

The half-finished persona — verified but not listed, submitted but not
approved — is where the real defects live. A fully-set-up account exercises
the happy path only.

## 3. Write down what the product PROMISES

This is the step people skip, and it is the one that turns vague code review
into findings that matter.

Go to the customer-facing surfaces and copy out every claim:

- "Every provider is identity-checked before they appear."
- "We hold your payment until the job is done."
- "You will see whether your provider actually arrived."

Each of those is a **testable assertion about the code**. Then check it:

| Promise | Where enforced | Actually true? |
|---|---|---|
| every provider identity-checked | browse filters `isVerified` | **No** — 5 of 8 listed had no identity record |
| both NIN and video required | nowhere | **No** — approving a NIN alone lists them |
| support agents see non-financial data only | nowhere | **No** — `staffRole` was never read |

A promise the code does not keep is a **CRITICAL** finding even when nothing
crashes, because the business is making a representation it cannot support.

## 4. Map the money

Before anything else technical, establish:

- What are the revenue events? (a commission, a per-unlock fee, a subscription)
- Where does money enter, sit, and leave?
- What unit is it stored in?

**Money must be integer minor units** (kobo, cents) everywhere. Floats in
money are a defect regardless of whether anyone has noticed yet. If you find
both a float column and a minor-unit column, the migration is half done — read
`07-migration-safety.md`.

Write the invariant down explicitly, because you will check it every cycle:

```
wallet.balance == sum(walletTransaction.amount)
payout.gross   == platformFee + tax + insurance + net
```

## 5. Map the trust model

For any marketplace, gig, or two-sided product, answer:

- Who is the authority on each fact? The customer says where the job is; the
  worker's own GPS is self-reported and therefore untrusted. Getting this
  backwards makes a check circular and worthless.
- What is verified vs self-asserted?
- What can a user do to their own record that would let them cheat?

## 6. Write the PRD

Produce a document that states, per user journey:

- who the user is and what they are trying to do
- the states their work can be in, and how each is left
- what the product promises them, verbatim
- what money moves, in what unit, and who may authorise it
- what data about them is sensitive, and how long it is kept

Keep it short — two to four pages. It is a working reference, not a deliverable
for its own sake. Save it in the repo so agents can read it.

## 7. Establish the platform rules file

Create `.claude/agents/<project>-qa.md`. Every agent you spawn reads it first.
It holds:

- the product in five lines (so agents stop guessing)
- the money rules (integer minor units; never floats in new code)
- the PII rules (no password hash, national ID, or unpaid-for contact detail
  in any client payload; explicit selects, never `include: { user: true }`)
- the authorization rule (a server action is a public HTTP endpoint; a disabled
  button is not access control)
- the architecture (repository -> service -> action -> page)
- the traps that have already cost hours (see `09-traps.md`)
- what "done" means: typecheck clean, tests pass, lint clean on touched files,
  and tests that FAIL if the logic is removed

This file is the highest-leverage thing you write. Every agent's quality is
downstream of it.

---

## Output of this phase

- The app running, and you able to log in as every persona
- A written PRD in the repo
- `.claude/agents/<project>-qa.md`
- `audit/findings/00-overseer.md` opened with the stack, personas, and the
  promise-vs-reality table
- The money and trust invariants written down
