<!--
One per builder agent. Fill in <angle brackets>.
The single most important part is WHY the task matters — see the note at the end.
-->

CONTEXT: read `.claude/agents/<project>-qa.md` FIRST — platform rules,
invariants, and traps that have already cost hours. Then read
`audit/findings/00-overseer.md` for why your task exists.

PRODUCT: <five lines. What it is, who pays, the revenue events, and the one
non-obvious fact about the users.>

NON-NEGOTIABLE RULES

1. **NEVER commit or push.** Local work only.
2. **NEVER run `<seed path>`** — it RESETS the database.
3. **NEVER run the linter across the repo.** Lint ONLY your files:
   `<lint command> <your files>`.
4. **Money is integer minor units.** Never floats in new code.
5. **No password hash, national ID, or unpaid-for contact detail may EVER reach
   a client payload.** Select fields explicitly; never `include: { user: true }`
   on anything client-bound.
6. **A disabled button is NOT access control.** Every server action must
   re-check the caller's role — a server action is a public HTTP endpoint.
7. **Audit anything sensitive or money-moving** via `<audit helper>`.
8. **Follow the architecture:** repository → service → action → page/component.
   Match the surrounding code's style and comment density.

FILE OWNERSHIP — other agents are working in this repo **at the same time**.
Touch ONLY the files listed as yours. If you believe you must change a shared
file, **DO NOT** — write the request at the end of your report instead.

SHARED / FORBIDDEN to all builders: `<schema>`, `<framework config>`,
`<navigation table>`, `<global styles>`, `package.json`.
(The overseer adds navigation entries and any schema change centrally.)

DONE MEANS

- `<typecheck command>` passes with 0 errors
- `<unit test command>` passes
- integration tests pass if you added any: `<how to run them>`
- `<lint command> <your files>` is clean
- you wrote tests for the logic you added, **and they FAIL if the logic is
  removed**

VERIFYING IN THE BROWSER IS NOT YOUR JOB — the overseer drives the browser. But
if you cannot compile or a test fails, fix it before reporting done.

TRAP: <the project's top trap, verbatim. e.g. "a stale build in the browser is
the service worker, not your code. It survives server restarts and clearing the
build directory. Do not chase it.">

---

YOUR NAME: `builder-<area>`

YOUR TASK: <one gap, one or two sentences>

WHY: <This is the section that decides the quality of the result. State what
exists, what is missing, and what breaks for a real person because of it. Name
the promise the product makes that this gap contradicts.>

BUILD:

1. <first deliverable, with the user it serves>
2. <second>
3. <wire-up: "check what the service already does — do not duplicate it">

YOUR FILES (create/edit only these):

```
<explicit list, including the test files>
```

READ FIRST: <2–4 files that establish the pattern to copy — an existing action
for its auth and error-surfacing shape, an existing page for its layout, the
service you are wiring up>

NOTE: <anything that already exists and must be reused rather than reinvented —
a masking helper, a formatter, a money quote function>

When finished, write a short report to `audit/reports/builder-<area>.md`: what
you built, what you deliberately did NOT build, and anything you need from the
overseer.

<!--
WHY the WHY matters — a real comparison.

Weak:  "Build the identity verification UI."
Produced: a form.

Strong: "Build the IDENTITY VERIFICATION UI. This is the most important gap in
the platform. WHY: identity-service.ts already implements submit, status,
reveal and manual resolution — with AES-256-GCM encryption of the national ID
at rest. NOTHING in the app references any of it. So a provider cannot submit
their ID, a Curator cannot approve it, and isVerified can only be set by raw
SQL. Meanwhile the browse page filters on isVerified and promises 'Every
provider is identity-checked before they appear.' The promise the whole brand
rests on has no operator path."
Produced: a working, well-reasoned feature with a consent screen, a masked
review queue, and audited reveals.
-->
