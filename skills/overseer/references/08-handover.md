# Phase 4 — Handover

When the actionable backlog has been empty for two or three cycles, stop.
Inventing work at that point produces churn the user has to review, which is
worse than stopping.

Write the handover. It is the deliverable that makes the whole run legible.

---

## Where it goes

`audit/HANDOVER.md` in the repo, alongside the running log. Then send it to the
user directly — a file they have to go looking for has not been delivered.

The running log (`audit/findings/00-overseer.md`) is a chronological record of
~30 cycles. The handover is the thing someone reads first. They are different
documents; do not merge them.

---

## Structure

### Where the build stands

A small table of before/after. Concrete numbers, no adjectives.

```markdown
| | Start | Now |
|---|---|---|
| Unit tests | 203 | **958** |
| Integration tests | 64 | **152** |
| Typecheck | clean | **clean** |
| Page routes | — | 69 |
```

### The decision(s) blocking the largest defect

Lead with what needs the user, not with what you did. Each one gets:

- the question, in one line, in business terms
- the consequence of the current state, with the mechanism
- why it is their call and not yours
- what you will do once they answer, and why it is cheaper now

Worked example:

> **Are bookings one-off dates, recurring weekly slots, or both?**
>
> `bookingDay` is a weekday name with no date. So nobody can say *which*
> Wednesday a job is for, and the conflict check matches on weekday with no
> date bound — a completed job blocks its weekday forever, and a provider
> becomes unbookable after about seven jobs. This gets worse the better the
> platform performs.
>
> I have deliberately not changed this: a cleaner sits every Tuesday, an
> electrician comes once. If it is both, the model must carry both. Tell me
> which and I will migrate centrally — cheapest now, while the data is small.

### Items waiting on production time or a launch call

Things that are correct to stop on, with the ordering you are not shortcutting:

> **Dropping the legacy float money columns (CONTRACT).** Done to the point
> where it is safe to stop.
> 1. run the backfill in production — until then the fallbacks are load-bearing
> 2. let one reconciliation cycle pass green — that is the window in which a
>    write path nobody thought of announces itself
> 3. only then make the new columns required and drop the old

### What was built

One line each, grouped. Say what the state was before, because that is what
makes it meaningful:

> Each of these existed as service code with no way to reach it, or did not
> exist at all.
>
> - **Identity verification** — submission, masked display, staff review queue.
> - **Disputes** — raise, thread, assign, resolve, refund. Verified end to end:
>   dispute → payout `ON_HOLD` → approval refused → resolve with partial refund
>   → payout released → wallet credited → `balance == sum(ledger)`.
> - **Provider earnings** — a provider who had been paid was being told they had
>   earned zero.

### Security work worth knowing about

The findings a future maintainer must not re-introduce. Include the mechanism,
because that is what teaches.

> **An unauthenticated endpoint was serving password hashes.** … The phone is
> exactly what the unlock fee sells, so it gave away the product as well as the
> credentials.
>
> **The guard meant to catch that was scanning zero files.** Right assertion,
> non-recursive file walk. It passed while six files leaked.

### Before launch, by hand

The list only a human can do. Be specific about *why* each needs a person:

1. **Liveness capture on a real phone.** The only flow never exercised — the
   in-app browser has no camera. Everything around it is tested; the capture
   itself is not.
2. **Set `IDENTITY_PROVIDER`.** Defaults to `mock`, which auto-approves any
   well-formed number. Production refuses to boot with mock, so it fails closed
   — but it must be configured or nobody gets verified.
3. **Real logo files.** What renders now is honest placeholder typography, not
   an identity.
4. **Change the payment-provider display name** — customers see it at checkout.

### How the work was organised — including what it cost

Be honest about the method's downsides. This is the section that makes the
document trustworthy.

> Ten agents, each owning a disjoint set of files, with the schema, config and
> navigation reserved centrally so parallel agents could not collide.
>
> That rule had one consistent cost: because agents cannot touch navigation,
> **three separate features shipped complete and unreachable** — earnings,
> disputes and notification settings each had no way in until I added the entry.
> If this pattern is reused, make an orphan-route sweep part of every cycle from
> the start rather than discovering it three times.
>
> The reverse also happened, and is the better argument for the approach: one
> agent wrote an entire push system that degrades gracefully with no database
> tables, documented the models it needed, and asked — rather than editing the
> schema and hoping.

---

## Tone rules

**Never let "tests pass" stand in for "I watched it work."** Separate them
explicitly. If a flow is covered by tests but was never exercised by hand, say
so in that sentence.

**Name your own defects.** If you shipped it, the handover says you shipped it.
A handover that only records other people's mistakes is not credible.

**No adjectives where a number will do.** "Significantly improved" tells the
reader nothing; "203 → 958" tells them everything.

**State what you deliberately did not do, and why.** Scope you declined is
information. Scope you silently dropped is a defect.

---

## Publishing

Send the file to the user. If they would benefit from a shareable version — a
report for a team, something they will hand to a client or an investor —
consider publishing it as an artifact and giving them the link, rather than
leaving it as a path in a repo.

Keep the repo copy as the source of truth either way, so the next run of this
skill can read it.
