# muahib-skills

Agent skills for [Claude Code](https://claude.com/claude-code) — the working toolkit behind Muahib Solutions' web, WordPress and video-ad production.

These are real production skills, not demos. Each one encodes a pipeline that has shipped client work: cloning a live site so it renders fully offline, matching a design image to within a few pixels, building a client-editable WordPress page builder, cutting raw footage into finished social ads, or running a fleet of agents over a codebase until it is genuinely shippable.

---

## The skills

| Skill | What it does |
|---|---|
| **[overseer](skills/overseer)** | Act as technical lead over a fleet of Claude Code agents to take a codebase from *mostly built* to *actually shippable*. Reconstructs the PRD, runs a read-only audit wave across every user journey, briefs builder agents with disjoint file ownership, then loops: browser-test as each real user, keep the build green, route defects back to the responsible agent, and hand over. Encodes the money/PII/authorization review, expand→migrate→contract migration safety, and 14 traps that each cost real hours. |
| **[website-cloner](skills/website-cloner)** | Clone or mirror any live site so it renders fully offline — static, SPA (React/Vue/Angular), Framer, and multi-page WordPress (Elementor/Pagelayer/Divi). Downloads HTML + every CSS/JS/image/font, localises Google Fonts, rewrites paths to be offline-safe, serves it, then verifies every page renders with zero missing assets. Also ships a client intake brief, a Naira pricing model, a client-facing quote and a handover doc. |
| **[design-to-pixel](skills/design-to-pixel)** | Rebuild a site from a reference image so it matches *measurably*. Measures the reference into a numeric spec (viewport, container width, section heights, type sizes, colours, radii, gaps), builds section by section, then measures the built DOM and diffs it against the reference until every delta is within a few pixels. |
| **[wp-admin-panel-builder](skills/wp-admin-panel-builder)** | Build a standalone Elementor-like page builder with its own `/admin` editor, shipped as one self-contained WordPress plugin. 15+ blocks, tap/drag editing, per-block spacing/animation/typography, undo/redo, saved-section library, autosave recovery, global brand theme, page manager and version history. No wp-admin needed. |
| **[modern-css](skills/modern-css)** | Modern CSS technique — Masonry, View Transitions, Container Queries, scroll-driven animations — for new stylesheets or refactoring legacy ones. |
| **[ui-ux-pro-max](skills/ui-ux-pro-max)** † | Searchable local design database: 84 styles, 192 colour palettes, 74 font pairings, 192 product types, 98 UX guidelines, 16 GSAP motion presets and 25 chart types across 22 stacks. Query it for a full design system before building. |
| **[motion-ad-studio](skills/motion-ad-studio)** | Agentic orchestrator that produces a motion-graphics ad end to end — concept, per-scene builders, keyer/compositor, parallel frame-audit QC, critical-creative review, verifier — and loops fixes until the render is clean. |
| **[kinetic-motion-ad](skills/kinetic-motion-ad)** | The build layer under the studio: premium white-background, single-green-accent kinetic-typography ads (9:16) that composite real footage behind animated HTML/SVG type. |
| **[video-ad-concept-editor](skills/video-ad-concept-editor)** | ffmpeg editing for raw clips (Veo/Gemini output, phone/WhatsApp footage) — clean the audio, cut dead air, strip AI watermarks, add captions, and re-cut one set of footage into several distinct concept versions. |
| **[gemini-webapi](skills/gemini-webapi)** | Drive Google Gemini for ad scripts, voiceover copy, documents, AI images for storyboards, short video clips and audio beds. |

† `ui-ux-pro-max` is a third-party skill, included here so the design pipeline is reproducible. It is not original work of this repo — credit belongs to its original author.

---

## Install

### Option A — as a plugin marketplace (recommended)

From any Claude Code session:

```bash
/plugin marketplace add abdul977/muahib-skills
```

Then install the pack and restart the session. Every skill above becomes available.

### Option B — copy into your skills directory

```bash
git clone https://github.com/abdul977/muahib-skills.git && cp -r muahib-skills/skills/* ~/.claude/skills/
```

On Windows PowerShell:

```powershell
git clone https://github.com/abdul977/muahib-skills.git; Copy-Item -Recurse muahib-skills\skills\* $env:USERPROFILE\.claude\skills\
```

### Option C — one skill only

Copy the single folder you want out of `skills/` into `~/.claude/skills/`. Every skill is self-contained; the only cross-dependency is that `motion-ad-studio` calls `kinetic-motion-ad`.

---

## Requirements

Most skills are pure Markdown and need nothing. The ones with scripts expect:

- **overseer** — Claude Code CLI with background agents (`claude --bg`, `claude agents`); a browser tool for verification; the project's own typechecker and test runner
- **website-cloner** — Python 3, `curl`, `wget`; Node for chunk extraction
- **design-to-pixel** — Python 3 (Pillow) for reference measurement, Node/Playwright for DOM measurement
- **video-ad-concept-editor**, **kinetic-motion-ad**, **motion-ad-studio** — `ffmpeg` on PATH
- **ui-ux-pro-max** — Python 3
- **gemini-webapi** — a Google AI Studio API key in `GEMINI_API_KEY`

## Notes

- No credentials, keys or tokens are committed. Skills that need an API key read it from an environment variable or a git-ignored file.
- `wp-admin-panel-builder`'s PHP template carries the seed footer contact details from the client build it was extracted from — replace them when you reuse it.
- Skills are instructions for an agent, not libraries. Read the `SKILL.md` before running anything that deploys or overwrites.

## Licence

MIT — see [LICENSE](LICENSE). Excludes `skills/ui-ux-pro-max`, which is third-party and carries its original author's terms.
