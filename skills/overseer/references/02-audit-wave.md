# Phase 2a — The audit wave

Spawn read-only agents to find what is wrong. They do not fix anything. This
separation matters: an agent told to "find and fix" fixes what is cheap to
find, and you never learn what it skipped.

---

## How many, and how to divide them

Divide by **user journey**, not by folder. Defects live in the seams between
layers, and a folder-shaped agent never crosses a seam.

For a typical two-sided product, five agents:

1. **The customer journey** — registration, browse, book, pay, view, dispute
2. **The provider journey** — apply, verify, get listed, work, get paid
3. **The staff/admin journey** — every queue, every approval, every money move
4. **Cross-cutting integrity** — auth, money units, PII in payloads, empty and
   error states everywhere, offline/PWA behaviour
5. **The promise audit** — take each customer-facing claim from your PRD and
   trace whether code enforces it

Five is usually right. Below four you get shallow coverage; above six you spend
more time triaging than they spend finding.

---

## The brief

Every audit brief has the same skeleton. Fill in only YOUR AREA per agent.

```
CONTEXT — read .claude/agents/<project>-qa.md FIRST for platform rules and
traps that have already cost hours. Then read <the PRD>.

PRODUCT: <five lines. What it is, who pays, what the revenue events are, and
the one non-obvious fact about the users — e.g. "many customers are DIASPORA,
booking from abroad for family; do not assume the customer is at the job site".>

YOUR JOB: an enterprise-readiness audit. You are looking for
  (a) MISSING UI — something the system can do but no screen exposes, or
      something a user needs and cannot do;
  (b) WEAK OR MISSING LOGIC — branches unhandled, states unreachable, rules
      enforced only in the UI, silent failures, states a user can get stuck in.

For EVERY page and EVERY action in your area, ask:
  - What are ALL the branches? Which are unhandled?
  - What is the empty state? The error state? The loading state? The
    "you have no permission" state?
  - Can a user get STUCK — a state with no way forward or back?
  - Is the rule enforced on the SERVER, or only by a disabled button?
    (a disabled button is not access control)
  - Is money integer minor units everywhere? Are there floats?
  - Is any PII (password hash, national ID, unpaid-for contact detail)
    reachable in a page payload?
  - Would a real operator be able to run this, or is there a step only a
    developer can do?

RULES
  - READ ONLY. Do NOT edit, create or delete any source file.
  - Do NOT run the seed. Do NOT commit.
  - You MAY read code, run the typechecker, and run tests.
  - Be concrete: cite file:line. No vague "could be improved".
  - RANK: CRITICAL (money/PII/data loss/stuck user) > HIGH (feature unusable or
    operator blocked) > MEDIUM (a gap a real deployment would hit) > LOW (polish)
  - Say plainly when something is already GOOD. Do not invent problems to fill
    a report.

YOUR AREA: <the journey, named screens and services, and 4-6 hard questions
specific to it>

Write your findings to audit/findings/<NN>-<area>.md
```

---

## Writing the hard questions

The generic checklist finds generic problems. The per-agent questions are where
you aim them, and they should come from your PRD's promises and trust model.

Real examples that each surfaced a CRITICAL:

- *"The customer is the authority on where the job is. Can she SEE the site she
  gave, after booking? Can she correct it? If she could not pin it, what is her
  recourse?"*
- *"Which staff capabilities exist in SERVICES but have NO UI at all? Grep the
  service layer for exported functions and check each has a screen."*
- *"`staffRole` exists with three tiers. Is it enforced anywhere, or is every
  admin omnipotent?"*
- *"Does a wallet balance always equal the sum of its ledger entries? Is there
  anything that can write one without the other?"*
- *"Check `pii-safety.test.ts` coverage is real, not vacuous."*

That last one found a guard test whose file walk was not recursive — it was
passing while six files leaked. **Always ask whether a guard actually guards.**

---

## Triage: your job, not theirs

When the reports land, you read all of them and produce one ranked list. Do
not hand raw agent output to builders.

1. **Deduplicate.** Three agents will find the same missing empty state.
2. **Re-rank.** Agents over-rank their own area. A MEDIUM in the money path
   outranks a HIGH in a settings page.
3. **Verify the CRITICALs yourself before acting.** Agents are confidently
   wrong often enough that acting on an unverified CRITICAL wastes a build
   cycle. Open the file. Run the query. Look at the screen.
4. **Separate "no UI exists" from "the logic is wrong."** They go to different
   builders and have very different risk.
5. **Pull out anything that is a product decision** and put it on a list for
   the user. Do not assign it.

Record the triaged list in `audit/findings/00-overseer.md` with your ranking
and why. This becomes the backlog you draw from for the rest of the run.

---

## A finding worth acting on looks like this

> **CRITICAL — `GET /api/providers` returns password hashes unauthenticated.**
> `src/app/(main)/api/providers/route.ts:64` uses
> `workerProfile: { include: { user: true } }`, and the route is listed in
> `PUBLIC_API_ROUTES` in `src/proxy.ts:23`. Anyone on the internet can read
> every provider's bcrypt hash, email, phone and national ID field. The phone
> is exactly what the unlock fee sells, so it gives away the product as well as
> the credentials.

Concrete, located, and it names the consequence in business terms. A finding
without a consequence is an opinion.
