# Browser verification — what tests cannot tell you

A green suite means the code does what its author thought. It says nothing
about what a user sees. This file is the method for closing that gap.

---

## The rule

**Log in as the persona whose screen it is, and look at the screen.**

Not as admin. Not via a direct service call. Not by reading the component. The
user's session, the user's route, the rendered text.

---

## Things only the browser has caught

Every one of these passed typecheck and the full test suite:

| What the tests said | What the screen showed |
|---|---|
| all green | payout queue read **"Thursday"** — approving money for a job it could not identify |
| all green | provider told "contact support"; support's queue said "Nothing to review" |
| all green | an alert saying "Approve them below" above a **disabled** Approve button |
| all green | `Failed to load providers` — dev server holding a pre-migration ORM client |
| all green | "Could not load payouts right now" for a **permission** refusal — reads as an outage |
| all green | provider dashboard pill showing "Thu" with no date |

The pattern: **the type system cannot see meaning.** `bookingDay` is a valid
string; `"Thursday"` is a valid value; the test asserted a string was rendered.
Only a human reading the sentence notices it does not identify a day.

---

## Method

### Get a session as each persona

Sign-in is often a server action, not an API route, so scripted `fetch` to
`/api/auth/login` will 404. Drive the form:

```js
(() => {
  const set = (el, v) => {
    Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value').set.call(el, v);
    el.dispatchEvent(new Event('input', { bubbles: true }));
  };
  const email = document.querySelector('input[type="email"]');
  if (!email) {                       // already signed in
    const out = [...document.querySelectorAll('button')]
      .find(x => x.textContent.trim() === 'Sign out');
    if (out) { out.click(); return 'signed out — rerun'; }
    return 'no form; url=' + location.pathname;
  }
  set(email, 'persona@example.com');
  set(document.querySelector('input[type="password"]'), 'password');
  return new Promise(r => setTimeout(() => {
    document.querySelector('button[type="submit"]').click();
    setTimeout(() => r('logged in; url=' + location.pathname), 3500);
  }, 300));
})()
```

Two notes learned the hard way: the session cookie is usually `httpOnly`, so
clearing `document.cookie` does nothing — use the app's own sign-out. And a
protected `/login` visit redirects when a session exists, so sign out *first*.

### Read text, not pixels

Prefer extracting page text over screenshots. It is cheaper, greppable, and
catches wording problems. Screenshot only to show the user a visual result, or
when layout itself is the question.

### Probe several routes at once

```js
(async () => {
  const out = [];
  for (const p of ['/admin/payouts','/admin/identity','/admin/disputes']) {
    const r = await fetch(p, { credentials: 'include' });
    const t = await r.text();
    out.push({ path: p, status: r.status,
               refusal: (t.match(/cannot do this[^<"]*/) || [null])[0] });
  }
  return JSON.stringify(out, null, 1);
})()
```

Caveat: a page shell often returns 200 while its data action fails. So follow
up by actually rendering the ones you care about and reading what a human
would see.

### Confirm in the database, not the response

After any mutation, check the row. The UI can claim success while nothing was
written, and — as found in a real run — it can claim *failure* while the write
succeeded.

```
dispute OPEN, freezesPayout: true, payout PENDING -> ON_HOLD
```

### Verify both directions of a guard

A permission or validation change has two halves, and testing one is worse than
testing neither because it produces false confidence:

- the user who should be refused **is** refused, and nothing changed in the DB
- the user who should be allowed **still can**

A permission system that locks everyone out is worse than none. Check the
allow path every time.

### A missing button is not proof

If a control is absent for an unauthorised user, that is UI. Check the
**server** refuses too — read the guard, or call the endpoint directly. The
standard: *a server action is a public HTTP endpoint; a disabled button is not
access control.*

---

## Flows worth re-running every time something shared changes

Keep a named list in your log and work it after any change to a repository,
service, or view model that several screens share:

1. Identity: submit -> staff approves -> provider becomes listed
2. Booking: browse -> book -> payment confirmed -> provider accepts
3. Work: clock in -> checklist -> clock out -> completion
4. Money: fee charged -> payout raised -> approved -> settled
5. Dispute: raise -> payout freezes -> approval refused -> resolve -> released
6. The paid-unlock or equivalent revenue event
7. Each staff role hitting each queue

Number 5 is the one most often assumed rather than run, because it mutates
data. Run it. In the real run it was skipped for several cycles on the grounds
that integration tests covered it — then when finally exercised end to end it
worked, but the point is that "the tests cover it" was doing the work of
evidence for days.

---

## What the in-app browser cannot do

Be explicit about this rather than quietly not testing it:

- **No camera or microphone.** Face/liveness capture, QR scanning, voice —
  untestable here. Say so, and put it on the human-verification list.
- **No real geolocation.** You can stub coordinates, not a real fix.
- **No push notification permission prompt** in a meaningful way.
- **No native app store or payment sheet.**

A real run had a video-upload flow that had **never once worked** — a
framework default rejected any body over 1 MB, so every recording failed with a
bare 500. Tests passed. The overseer could not test it. The user found it in
five minutes on a phone.

So: when a flow is untestable in your environment, that is a finding in itself.
Write it down, tell the user it needs a device, and ask them to try it. Do not
let it sit as "presumably fine."

---

## After a schema or config change: restart the server

The dev server holds a generated ORM client in memory. After a migration it
will throw validation errors about fields that exist on disk, which looks like
a code bug and is not. Same for framework config — `next.config.js` and friends
are read at boot.

If a page fails right after you changed the schema or the config: **restart
before you debug.** And see `09-traps.md` for the service worker, which causes
the same symptom for a completely different reason.
