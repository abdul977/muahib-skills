# Pricing model (Nigeria / Naira) — internal reference

This is the pricing logic for cloning/rebuilding sites. It is **anchored to the provider's own baseline** so the numbers are defensible, not arbitrary. Adjust the baseline at the top and every tier scales with it.

> Give the client `templates/pricing-quote.md` (the polished version). This file is the reasoning behind it.

## Baseline rate card (edit these to reprice everything)
Derived from the provider's standard job: **3-page website + simple admin dashboard = ₦120,000.**

| Unit | Rate (₦) | Notes |
|------|---------:|-------|
| Per page (design + build) | 30,000 – 35,000 | marketing/content page |
| Simple admin dashboard | 20,000 – 30,000 | CRUD on a few things |
| Real CMS / multi-model admin | 250,000 – 450,000 | courses, blog, events, users |
| Payment integration (Paystack/Flutterwave) | 150,000 – 250,000 | checkout + webhook + verify |
| User auth + accounts | 150,000 – 250,000 | signup/login/roles |
| Content migration (bulk assets/pages) | 100,000 – 200,000 | e.g. 500+ images |
| Responsive QA + deploy + handover | 100,000 – 150,000 | per project |
| Ongoing maintenance retainer | 50,000 – 150,000 / month | hosting, edits, support |

## How to size a job
1. Count the **real** template pages (landing-page variants that reuse a template count as ~0.3 each).
2. List the **functional** requirements (auth, payments, CMS, dashboards, integrations) — each is a line item above.
3. Add content migration if there's a lot of media/copy (the Utiva clone had 559 images → real work).
4. Add QA/deploy/handover once.
5. Apply a **complexity multiplier**: simple ×1.0, moderate ×1.3, complex/multi-user ×1.6.

## The three tiers (what clients choose between)

### Tier 1 — Static Clone / Look-alike
Site LOOKS like the reference, on the client's brand. Pages render; forms/login/payments are **not** wired to a backend. Fast, cheap, great as a landing/brochure site.
- ~10–15 template pages, responsive, deployed.
- **₦350,000 – ₦600,000**

### Tier 2 — Functional Rebuild + Admin
Looks like the reference AND works. One product/flow. Real CMS/admin, working forms, payments (Paystack), user auth.
- ~12–18 pages + admin + payments + auth + content migration.
- **₦1,500,000 – ₦3,000,000**

### Tier 3 — Full Platform
Multiple products, multi-role dashboards, LMS/hiring/payroll-type systems, integrations, scale. This is a software product, usually team + retainer.
- **₦8,000,000 – ₦25,000,000+** (plus monthly retainer)

> A "clone of Utiva" spans all three: Utiva itself is Tier 3 (89 routes, 3 products, payments, auth, dashboards). Most clients asking for "a site like Utiva" actually want **Tier 1 or Tier 2** — clarify before quoting.

## Phased / batch delivery (for clients who can't pay upfront)
Break any tier into deployable phases. Each phase ships something live and usable, so the client sees value before funding the next. Phasing **increases total slightly** (5–15%) because of re-deploys and re-context — reflect that or offer a discount for paying the full tier upfront.

**Standard 3-phase split of a Tier-2 job (~₦2,000,000 total):**

| Phase | Deliverable (deployable on its own) | Share | ₦ |
|------:|-------------------------------------|------:|--:|
| **Phase 1 — MVP** | Design + all core pages, responsive, live on their domain. Forms send to email. No payments/auth yet. | ~35% | 700,000 |
| **Phase 2 — Admin & Content** | CMS/admin so they edit content themselves; blog/courses/events manageable; content migrated. | ~35% | 700,000 |
| **Phase 3 — Commerce & Accounts** | Paystack payments, user signup/login, dashboards, integrations. | ~30% | 600,000 |

Rules for phasing:
- Every phase must **deploy and deliver standalone value** (Phase 1 alone is a real, live site).
- Take payment **per phase** (e.g. 60% upfront / 40% on delivery of that phase).
- Client can **stop after any phase** and still have a working product.
- Put "Phase N price valid for X weeks" so scope/prices don't drift.

## Payment terms (recommend)
- 50–70% deposit before starting a phase, balance on delivery of that phase.
- Hosting, domain, and third-party fees (Paystack, email service) billed to client or passed through.
- Maintenance retainer starts after final phase goes live.

## Discounts & add-ons
- Full-tier upfront (no phasing): offer 5–10% off.
- Rush/deadline: +20–40%.
- Extra languages, SEO package, analytics setup, copywriting, logo/brand design: separate line items.
