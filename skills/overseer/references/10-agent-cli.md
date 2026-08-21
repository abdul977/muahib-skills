# Agent mechanics

How to actually spawn, watch and talk to the fleet. Verify the flags against
the installed version before relying on them — CLIs change.

---

## Spawning

Run background agents from the project directory. The brief is the argument, so
it is long — write it to a file first when convenient, or pass it inline.

```bash
claude --bg "<full brief>"
```

Practical notes:

- **Spawn in waves of three or four**, not ten. Concurrency is capped anyway
  and machine load makes tests flaky, which you will misdiagnose as code.
- **The brief is the product.** Everything about the result traces back to it.
  See `02-audit-wave.md` and `03-builder-wave.md`.
- **Give every agent a name** in the brief (`YOUR NAME: builder-identity`) —
  that is how you identify it in status output and route defects later.
- **If the CLI is not authenticated, the whole wave fails silently.** One run
  lost eight agents to an expired session with no visible error. Check status
  right after spawning rather than assuming progress.

---

## Watching

```bash
claude agents --json
```

The raw output embeds each agent's entire prompt and will flood your context.
Always compact:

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

Reading states:

| state | means | do |
|---|---|---|
| `running` | working | leave it |
| `blocked` | usually finished and idle | read its report, re-task |
| `done` | exited | read its report, re-task |
| gone | crashed or expired | check auth; re-spawn |

`blocked` is the confusing one — it typically means finished, not stuck.

---

## Talking to a live agent

```bash
claude -p --resume <session-id> --dangerously-skip-permissions "<message>"
```

Use it to send defect reports and re-tasks. Keep the roster in
`audit/roster.md` so you can map a finding to the agent responsible.

**A re-tasked agent has lost its context.** Brief it as if new: rules, file
ownership, the task and why. A one-line follow-up produces a one-line-quality
result.

---

## Ground truth is the filesystem, not the report

Agents report honestly and are still sometimes wrong about what landed. Check:

```bash
find src prisma -type f \( -name '*.ts' -o -name '*.tsx' \) -newermt '-20 minutes' | grep -v generated
```

Distinguish your own files from theirs. If everything recent is yours, no agent
produced anything — say that, rather than narrating activity that did not
happen.

---

## Context discipline

You will run out of context long before the work is done, and the log is what
survives.

- **Never dump raw agent status, full test output, or a whole file** when a
  grep will do. Pipe through `tail`, `grep -E`, or a compacting script.
- **Suppress noisy stack traces** from one-off database probes:
  `2>/dev/null | grep "^RESULT"` with your script printing `RESULT …` lines.
  ORM validation errors in particular can be tens of thousands of characters.
- **Write conclusions to `audit/findings/00-overseer.md` as you go.** Assume you
  will lose the conversation; the log is the deliverable that carries state.
- **Read reference files only when the phase needs them.**

---

## Working with the user mid-run

- **Mid-turn messages are normal.** The user may send something while you are
  working. Address it in the same turn rather than finishing a long queue first.
- **When they ask a question, answer it with evidence**, not a plan to look
  into it. `grep` first, then answer.
- **When they say "recommend and proceed"**, give the recommendation in one or
  two sentences with the reasoning, then do it. Do not re-ask.
- **When they report a bug from their own device, believe them and go find it.**
  They have hardware you do not — a camera, a phone, a real network. In one run
  the user found in five minutes a video-upload defect that had existed since
  the feature was written, because the in-app browser has no camera.
- **Tell them what you cannot test**, explicitly and repeatedly, rather than
  letting it read as covered.

---

## Cost awareness

A fleet is expensive. Keep it justified:

- do not leave agents idling when the backlog is empty — the loop is for
  oversight, not for keeping agents busy
- prefer one well-briefed agent over three vague ones
- when the actionable backlog has been empty for two or three cycles, move to
  handover and say so
