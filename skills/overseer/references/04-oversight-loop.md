# Phase 3 — The oversight loop

This is the job. Everything else is setup.

Run a cycle roughly every ten to twenty minutes of work, or whenever an agent
lands something. Do not wait to be prompted — if the user asked you to run on a
loop, run.

---

## The cycle, in order

### 1. Agent status

```bash
claude agents --json
```

Compact it — the raw output includes each agent's full prompt and will flood
your context:

```bash
claude agents --json 2>/dev/null | node -e '
let s="";process.stdin.on("data",d=>s+=d).on("end",()=>{
  const a=JSON.parse(s).filter(x=>x.kind==="background");
  const by={}; for(const r of a) by[r.state]=(by[r.state]||0)+1;
  console.log("agents:",a.length,JSON.stringify(by));
  for(const r of a){
    const m=r.name.match(/YOUR NAME:\s*([a-z-]+)/i);
    console.log(" ",r.id,(m?m[1]:"(audit)").padEnd(24),r.state);
  }
});'
```

`blocked` usually means finished-and-waiting, not stuck. `done` means it
exited. Neither is producing work — so both are candidates for re-tasking.

### 2. What actually landed

```bash
find src prisma -type f \( -name '*.ts' -o -name '*.tsx' \) -newermt '-20 minutes' | grep -v generated
```

Distinguish *your* files from *theirs*. If everything recent is yours, no agent
produced anything and steps 5–7 have nothing to do — say so rather than
inventing activity.

### 3. Browser-test what changed — as the real user

The most important step, and the one it is most tempting to skip because the
tests are green. See `05-browser-verification.md` for method.

Non-negotiable: **log in as the persona whose screen it is.** Not as admin
because it is convenient.

### 4. Keep the build green

```bash
npx tsc --noEmit
npx vitest run --pool=threads
DATABASE_URL=… npx vitest run --config vitest.integration.config.ts
```

Run these in the background while you browser-test — they take minutes and the
two do not conflict.

**A test that broke because your change made a guard stronger is not a
regression.** Read the assertion. If it asserts an old spelling of a rule that
now has a better one, update the assertion and say why in the diff. If it
asserts behaviour you removed, that is a real regression — restore it.

### 5. Send defect reports to the responsible agent

```bash
claude -p --resume <session-id> --dangerously-skip-permissions "<findings>"
```

Make them actionable, the same standard you demanded of the audit agents:

> `src/components/worker/dashboard/UpcomingBookings.tsx:40` renders
> `booking.bookingDay.slice(0,3)` — a three-letter weekday. Since the date
> migration the view model carries `bookingDateShort`. As it stands a provider
> sees "Thu" with no way to know which Thursday. Two other files have the same
> shape. Typecheck cannot catch it because `bookingDay` is still a valid string.

If the responsible agent is gone, fix it yourself and record that you did.

### 6. Wire up new pages

Only you touch navigation. Run the orphan-route sweep from
`03-builder-wave.md`. A complete, tested, unreachable feature is worth nothing
to the user.

### 7. Re-task idle agents

Pull the next item off your triaged backlog and send it to an idle agent with a
full brief — not a one-liner. A re-tasked agent has lost its context; brief it
as if new.

If the backlog is genuinely empty, **do not invent work**. Say the backlog is
empty and spend the cycle on something only you can do: a deeper verification
pass, a security sweep, the handover.

### 8. Record the cycle

Append to `audit/findings/00-overseer.md`. Every cycle, even quiet ones.

```markdown
## Cycle 29 — regression sweep after the date change

No agents live; no new pages, so no navigation entries. Cycle 28 rewrote view
models across six repositories, so this cycle was a browser sweep of the flows
those feed. It found three things.

### 1. <finding> (NEW — fixed)
<what, why it mattered, how verified>

### 2. <finding> (REGRESSION — fixed)
Typecheck could not catch these: `bookingDay` is still a valid string field, so
every one compiled and every test passed. Only looking at the screen found them.

### 3. Everything else held
<what you checked and found good — name it, so nobody re-checks it>

### Totals
937 unit (was 931), 152 integration, typecheck clean. Nothing committed.
```

Recording what was **good** matters as much as the defects. It stops you and
the user re-litigating settled ground, and it is how the log stays honest
rather than becoming a list of complaints.

---

## Cadence and honesty

Some cycles find nothing. Say so plainly:

> Cycle 27. Steady state — both agents idle, nothing changed in twenty minutes,
> typecheck clean. The actionable backlog has now been empty for three cycles.

Three consecutive quiet cycles is the signal to move to handover, not to
manufacture tasks. Inventing work at that point produces churn the user has to
review, which is worse than stopping.

---

## When you find your own bug

You will. In the real run the overseer:

- shipped five view models still showing a bare weekday after its own migration
- added an alert pointing at a button that was disabled in exactly the case the
  alert existed for
- wrote a literal control character into a regex via a non-raw Python string,
  silently disabling a security guard
- contaminated a live provider's biometric record with a test fixture

Each one goes in the log under its own heading, named as yours, with what you
changed so it cannot recur. The pattern to look for: **you are the least
supervised participant in the run.** Nobody reviews your work but you, so
review it deliberately — especially the thing you built last cycle.

Concretely: **at the start of each cycle, verify the fix you made last cycle
still does what you claimed, end to end.** That single habit caught the dead
button.
