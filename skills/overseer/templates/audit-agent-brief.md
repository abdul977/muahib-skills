<!--
One per audit agent. READ ONLY — these agents find, they do not fix.
Fill in <angle brackets>. Change only the YOUR AREA block between agents.
-->

CONTEXT — read `.claude/agents/<project>-qa.md` FIRST for the platform rules
and traps that have already cost hours. Then read `<path to the PRD>`.

PRODUCT: <five lines. What it is, who pays, the revenue events, and the one
non-obvious fact about the users.>

YOUR JOB: an enterprise-readiness audit. You are looking for

(a) **MISSING UI** — something the system can do but no screen exposes, or
    something a user needs and cannot do;
(b) **WEAK OR MISSING LOGIC** — branches unhandled, states unreachable, rules
    enforced only in the UI, silent failures, states a user can get stuck in.

For EVERY page and EVERY action in your area:

- What are ALL the branches? What happens on each? Which are unhandled?
- What is the empty state? The error state? The loading state? The "you have no
  permission" state?
- Can a user get STUCK — a state with no way forward or back?
- Is the rule enforced on the SERVER, or only by a disabled button? (a disabled
  button is not access control)
- Is money integer minor units everywhere? Are there floats?
- Is any PII (password hash, national ID, unpaid-for contact detail) reachable
  in a page payload?
- Would a real operator be able to run this, or is there a step only a
  developer can do?

RULES

- **READ ONLY.** Do NOT edit, create or delete any source file.
- Do NOT run the seed. Do NOT commit.
- You MAY read code, run the typechecker, and run tests.
- Be concrete: cite `file:line`. No vague "could be improved".
- RANK every finding: **CRITICAL** (money / PII / data loss / stuck user) >
  **HIGH** (feature unusable or operator blocked) > **MEDIUM** (a gap a real
  deployment would hit) > **LOW** (polish).
- Say plainly when something is already **GOOD**. Do not invent problems to fill
  a report.
- For each finding, name the **consequence in business terms**. A finding
  without a consequence is an opinion.

YOUR AREA: <the journey — name the screens, services and actions>

Pay special attention to <the riskiest thing in this area>, and answer these:

- <hard question 1, drawn from a promise in the PRD>
- <hard question 2, about who is the authority on a contested fact>
- <hard question 3, about a state the user could get stuck in>
- <hard question 4, about a capability that exists in a service with no UI>

Write your findings to `audit/findings/<NN>-<area>.md`.

<!--
Good hard questions, from a real run — each surfaced a CRITICAL:

- "The customer is the authority on where the job is. Can she SEE the site she
  gave, after booking? Can she correct it? If she could not pin it, what is her
  recourse?"
- "Which staff capabilities exist in SERVICES but have NO UI at all? Grep the
  service layer for exported functions and check each has a screen."
- "`staffRole` exists with three tiers. Is it enforced anywhere, or is every
  admin omnipotent?"
- "Does a wallet balance always equal the sum of its ledger entries? Is there
  anything that can write one without the other?"
- "Check the PII guard test's coverage is real, not vacuous."
-->
