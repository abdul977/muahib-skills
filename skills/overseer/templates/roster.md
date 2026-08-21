<!--
Copy to audit/roster.md. Without this you cannot route a defect back to the
agent that caused it, and you end up fixing everything yourself — which defeats
the fleet.
-->

# Agent roster — <project>

Send a message to a live agent:

```bash
claude -p --resume <session-id> --dangerously-skip-permissions "<message>"
```

## Audit wave (read-only)

| agent | session id | area | report | state |
|---|---|---|---|---|
| audit-customer | <id> | customer journey | `audit/findings/01-customer.md` | done |
| audit-provider | <id> | provider journey | `audit/findings/02-provider.md` | done |
| audit-admin | <id> | staff / admin journey | `audit/findings/03-admin.md` | done |
| audit-integrity | <id> | auth, money, PII, states | `audit/findings/04-integrity.md` | done |
| audit-promises | <id> | claims vs enforcement | `audit/findings/05-promises.md` | done |

## Builder wave

| agent | session id | owns | report | state |
|---|---|---|---|---|
| builder-<area> | <id> | `<explicit file list>` | `audit/reports/builder-<area>.md` | running |

## Reserved to the overseer — no builder may touch these

- `<schema>`
- `<framework config>`
- `<navigation / routing table>`
- `<global styles>`
- `package.json`

## Requests from agents, awaiting the overseer

| from | needs | status |
|---|---|---|
| builder-<area> | two new models: `<X>`, `<Y>` — fields listed in its report | done — migration `<name>` |
| builder-<area> | navigation entry for `/<route>` | done |
| builder-<area> | rate limiting on `<route>` — a launch decision | **open — user** |

<!--
Watch for the orphan-route problem: because builders cannot touch navigation,
features ship complete and UNREACHABLE. Run this every cycle:

  find src/app -name 'page.tsx' | sed 's|src/app||;s|/page.tsx||' | sort > /tmp/routes
  grep -o 'href: "[^"]*"' <navigation file> | cut -d'"' -f2 | sort > /tmp/linked
  comm -23 /tmp/routes /tmp/linked
-->
