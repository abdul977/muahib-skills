<!--
Copy to audit/findings/00-overseer.md. Append one section per cycle.
This is the spine of the run: it survives context loss and is how the user
reconstructs what happened.
-->

# Overseer log — <project>

## Setup

- **Stack:** <framework + version, ORM + version, database, test runner, linter, package manager>
- **Run it:** `<command>` on `<port>`
- **Tests:** `<unit>` / `<integration, with env>`
- **Standing rules from the user:** <e.g. never commit; never run the seed; local only>

### Personas

| account | role | notes |
|---|---|---|
| <email> | CUSTOMER | <what makes them interesting> |
| <email> | WORKER | verified, has completed jobs |
| <email> | WORKER | **awaiting verification** — the half-finished one |
| <email> | ADMIN | staffRole=MANAGER |

Password: `<shared seed constant>`

### Promise vs reality

| the product promises | enforced where | actually true? |
|---|---|---|
| <verbatim customer-facing claim> | <file:line> | <yes / **no — why**> |

### Invariants to check each cycle

- `wallet.balance == sum(ledger)`
- `payout.gross == fee + tax + insurance + net`
- <derived-field rule>

---

## Cycle N — <short title: what this cycle was about>

<One paragraph: agent status, what landed, what you decided to spend the cycle
on and why. If nothing landed, say so plainly rather than narrating activity.>

### 1. <Finding> (NEW | REGRESSION | MINE — fixed | RECORDED)

<What it was. Where — file:line. Why it mattered to a real person, in business
terms. How you verified the fix, in the browser, with what you saw.>

<If tests could not have caught it, say why. That sentence is the argument for
the whole method.>

### 2. <Finding needing the user> (RECORDED — needs a decision)

<What is wrong, what you did NOT change and why it is theirs to decide, and what
you will do once they answer.>

### 3. Everything else held

- <what you checked and found good — name it, so nobody re-checks it>

### Totals

<N> unit (was <M>), <N> integration, typecheck clean. Nothing committed.

---

<!--
Rules for this log:

- Record the QUIET cycles too. "Steady state — agents idle, nothing changed in
  twenty minutes, typecheck clean. Backlog empty for three cycles." Three quiet
  cycles is the signal to move to handover.
- Record what was GOOD, not just defects. It stops you and the user
  re-litigating settled ground.
- Name your OWN defects under their own heading, marked MINE, with what you
  changed so it cannot recur. You are the least supervised participant in the
  run.
- Never write "tests pass" where you mean "I watched it work". Separate them.
- Numbers, not adjectives.
-->
