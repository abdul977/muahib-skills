<!--
Copy to audit/HANDOVER.md and send it to the user directly. A file they have to
go looking for has not been delivered.
This is NOT the cycle log — that stays as audit/findings/00-overseer.md.
-->

# <Project> — handover

Written by the overseer at the end of an unattended build session. The running
log is `audit/findings/00-overseer.md`; this is the summary you need first.

Nothing has been committed. Everything below is in the working tree.

---

## Where the build stands

| | Start of session | Now |
|---|---|---|
| Unit tests | <N> | **<M>** |
| Integration tests | <N> | **<M>** |
| Typecheck | <state> | **<state>** |
| Page routes | — | <N> |

<N> schema migrations, <N> agent work-streams, <N> oversight cycles.

---

## The decision blocking the largest defect

**<The question, in one line, in business terms.>**

<The mechanism: what the code does today and what breaks because of it. Be
concrete about the consequence — "a provider becomes unbookable after about
seven jobs, and this gets worse the better the platform performs.">

<Why it is the user's call and not yours. Give the two or three readings a
reasonable person could have. Then say what you will do once they answer, and
why doing it now is cheaper than later.>

---

## Waiting on production time or a launch call

**<Item>.** <Where you stopped and the ordering you are not shortcutting.>

1. <step>
2. <step — and what it protects against>
3. <step>

---

## What was built

<Say what the state was before, because that is what makes it meaningful.>

- **<Feature>** — <what it does>. <If verified end to end, say what you saw.>
- **<Feature>** — <the defect it fixed, in user terms>.

---

## Security work worth knowing about

**<Finding>.** <Mechanism, then the business consequence. Include the detail
that teaches — a future maintainer must not re-introduce it.>

---

## Before launch, by hand

1. **<Item>.** <Why it needs a human specifically.>
2. **<Config item>.** <What it defaults to, and whether that fails open or closed.>
3. **<Asset item>.** <What renders today, described honestly.>

---

## How the work was organised

<The method, and its cost. Include what went wrong with your own process — this
is the section that makes the document trustworthy.>

<!--
Tone rules:
- Never let "tests pass" stand in for "I watched it work."
- Name your own defects. A handover recording only other people's mistakes is
  not credible.
- Numbers, not adjectives.
- State what you deliberately did NOT do, and why.
-->
