# Phase 2b — The builder wave

Now you assign the work. Builders write code; you never let two of them touch
the same file.

---

## File ownership is the whole trick

Parallel agents in one repo collide, and a collision is worse than a delay
because the loser's work vanishes silently. So:

**Every builder gets an explicit, disjoint list of files it may touch.** In the
brief, not implied.

**You reserve the shared files centrally.** Nobody but you edits:

- the schema (`prisma/schema.prisma` or equivalent)
- the framework config (`next.config.js`, `vite.config.ts`, …)
- navigation / routing tables
- global styles
- `package.json`
- any file that two features both need

If a builder believes it must change a reserved file, the brief tells it: **do
not — write the request at the end of your report instead.** In the real run
this worked exactly as intended: an agent needing two new database models
documented them precisely and asked, rather than editing the schema and hoping.

### The cost of this rule, and how to pay it

File ownership has one consistent side effect: **because agents cannot touch
navigation, features ship complete and unreachable.** This happened three
separate times in one run — earnings, disputes and notification settings each
had no way in until the overseer added the entry.

So make an **orphan-route sweep** part of every cycle from the first cycle, not
after the third occurrence:

```bash
# every page route
find src/app -name 'page.tsx' | sed 's|src/app||;s|/page.tsx||' | sort > /tmp/routes
# every route referenced from navigation
grep -o 'href: "[^"]*"' src/lib/role-navigation.tsx | cut -d'"' -f2 | sort > /tmp/linked
comm -23 /tmp/routes /tmp/linked   # pages nothing links to
```

---

## The brief

```
CONTEXT: read .claude/agents/<project>-qa.md FIRST — platform rules,
invariants, and traps that have already cost hours. Then read
audit/findings/00-overseer.md for why your task exists.

PRODUCT: <five lines, same as the audit brief>

NON-NEGOTIABLE RULES
 1. NEVER commit or push. Local work only.
 2. NEVER run the seed — it RESETS the database.
 3. NEVER run the linter across the repo. Lint ONLY files you touched.
 4. Money is integer minor units. Never floats in new code.
 5. No password hash, national ID, or unpaid-for contact detail may EVER reach
    a client payload. Select fields explicitly; never `include: { user: true }`
    on anything client-bound.
 6. A disabled button is NOT access control. Every server action must re-check
    the caller's role — a server action is a public HTTP endpoint.
 7. Audit anything sensitive or money-moving.
 8. Follow the existing architecture: repository -> service -> action -> page.
    Match the surrounding code's style and comment density.

FILE OWNERSHIP — other agents are working in this repo AT THE SAME TIME.
Touch ONLY the files listed as yours. If you believe you must change a shared
file, DO NOT — write the request at the end of your report.
SHARED / FORBIDDEN to all builders: <list them>

DONE MEANS
 - typecheck passes with 0 errors
 - the unit suite passes
 - integration tests pass if you added any
 - lint is clean on YOUR files
 - you wrote tests for the logic you added, and they FAIL if the logic is
   removed

VERIFYING IN THE BROWSER IS NOT YOUR JOB — the overseer drives the browser. But
if you cannot compile or a test fails, fix it before reporting done.

TRAP: <the project's top trap. e.g. "a stale build in the browser is the
service worker, not your code. Do not chase it.">

YOUR NAME: builder-<area>
YOUR TASK: <one gap, stated with WHY it matters>
YOUR FILES (create/edit only these): <explicit list, tests included>
READ FIRST: <2-4 files that establish the pattern to copy>

When finished, write a short report to audit/reports/builder-<area>.md: what
you built, what you deliberately did NOT build, and anything you need from the
overseer.
```

---

## Writing the task

State the **why**, not just the what. The gap between a mediocre and an
excellent agent result is almost entirely whether it understood the point.

Weak:
> Build the identity verification UI.

Strong:
> Build the IDENTITY VERIFICATION UI. This is the most important gap in the
> platform.
>
> WHY: `identity-service.ts` already implements submit, status, reveal and
> manual resolution — with AES-256-GCM encryption of the national ID at rest.
> NOTHING in the app references any of it. So a provider cannot submit their
> ID, a Curator cannot approve it, and `isVerified` can only be set by raw SQL.
> Meanwhile the customer-facing browse page filters on `isVerified` and promises
> "Every provider is identity-checked before they appear." The promise the whole
> brand rests on has no operator path.
>
> BUILD: 1) provider side … 2) Curator side … 3) wire approval so it actually
> sets the flag (check what the service already does — do not duplicate it).

The second version produced a working, well-reasoned feature. The first would
have produced a form.

---

## Ordering the waves

Do not spawn ten builders at once on day one. Ship in waves of three to four,
because:

- concurrency is capped anyway (typically ~10 agents, fewer useful)
- machine load makes tests flaky and you will misdiagnose it as code
- you want the first wave's reports to inform the second wave's briefs

Order by risk, not by size. Money and PII first; polish last.

---

## Keep a roster

`audit/roster.md`:

```markdown
| agent | session id | owns | status |
|---|---|---|---|
| builder-identity | 824bec2e | src/actions/identity-actions.ts, src/app/(worker)/worker/verify/**, src/components/identity/** | done |
| builder-disputes | 4c5caedf | src/services/dispute-service.ts, src/app/(admin)/admin/disputes/** | done |
```

You need the session id to send defect reports back. Without a roster you
cannot route a finding to the agent that caused it, and you end up fixing
everything yourself — which defeats the fleet.

---

## Reading a builder's report

Check three things:

1. **Did it do what was asked, or what was easy?** Compare against the task.
2. **What did it say it deliberately did not build?** This is the most useful
   line in any report. An agent that names its own gaps is trustworthy; one
   that reports unqualified success usually has not looked.
3. **What does it need from you?** Schema, navigation, config. Do those
   promptly — a blocked feature is invisible to the user regardless of how
   finished the code is.

Then verify in the browser yourself. Always. See `05-browser-verification.md`.
