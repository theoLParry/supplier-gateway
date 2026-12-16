# AI notes

## How I used AI

I used Claude Code throughout, under rules I wrote in `CLAUDE.md`: I make the decisions and it advises, with no code until I say go. We worked in small slices, building the brief's core rules first, each with tests. After each slice it summarised what changed, pointed me at the risky logic, and suggested checks for me to run myself before committing.

- **Planning:** I read the brief and talked through my own design first: the tables, the categories table, action classes, gates per user type applied to route groups, and an atomic update for decisions. Claude then reviewed it and pointed out gaps.
- **What I accepted:** PHP backed enums stored as strings rather than database enums, deciding on the application page rather than in a modal on the queue, and guarding the decision on `status = pending` rather than a separate decision-time column.
- **What I changed or rejected:** see the decision log. I rejected the partial unique index and the "active" column because they don't suit MySQL. I kept the duplicate check only in the action, not in the form request as well, and dropped `submitted_by` because the audit trail already records it. Claude corrected my plan to use `lockForUpdate()` on decisions, since SQLite ignores it.
- **Problems found along the way:**
  - My two-tab manual check found the "already decided" error was hidden, which the tests missed.
  - Claude caught its own mistakes too:
    - The shell environment had made it the git author, and it fixed the commit to make me the author.
    - Running Prettier without the repo's config restyled files, and it reformatted them back.
    - An edit garbled this file, and it repaired it.
- **Proving the tests:** for each slice, Claude deliberately broke the key line (the organisation scope, the 30-day rule, the `WHERE status = pending` guard, the expiry filter) to show a test failed, then restored it. I also broke individual examples myself from the checks Claude suggested. The apply lock is the one thing no test could prove.

## Decision log

1. **Concurrent decisions:** I planned to use `lockForUpdate()` and a conditional update. Claude pointed out the lock does nothing on SQLite, so the only guard is `UPDATE … WHERE status = 'pending'`, followed by a check that exactly one row changed. If none did, someone else already decided the application.
2. **One pending/approved application per category:** Claude suggested a partial unique index. I rejected it because MySQL doesn't support partial indexes, and I didn't want an extra "active" flag column either. The rule is enforced in application code instead.
3. **Decision fields are not mass-assignable:** `status`, `rejection_reason` and `decided_at` are left out of `$fillable` on `Application` (the pending default comes from `$attributes`). Otherwise a supplier could POST `status=approved` and approve their own application; only the decide action changes them.

## How I checked the output
- **Slice 1:** I logged in as each seeded user, checked each landed on its own page and a supplier got a 403 on the review queue, and it was fine. Removed `can:buyer` from the middleware and ran the tests: two failed in "users cannot reach another type", saying it expected 403 but got 200, which is expected; added it back and they passed. Seeing the different data set named in the failure showed me how the data provider loops through the cases. Checked the index with `EXPLAIN QUERY PLAN` and checked the diffs: all looks good.
- **Slice 2:** Submitting a duplicate Roofing application as Acme showed the error, and re-applying to Electrical after a rejection succeeded. The network tab wouldn't show me the request payload, but the duplicate check firing and the created applications having the category ID set make me believe the dropdown is sending it. I removed `lockForUpdate` and the tests still passed, which shows we can't test the lock is doing anything; I'd explain it as stopping the race condition of two users from the same organisation creating an application at the same time, by queuing up their requests.
- **Slice 3:** I logged in as Acme and saw only Acme's applications with the rejection reason, logged in as the operator and buyer and saw only their own sidebar link, and changed `latest()` to `oldest()` and saw the order test fail. It was all fine.
- **Slice 4:** I logged in as the operator and saw the queue oldest first, opened an application and saw its details and audit trail, opened an approved application and saw both audit entries, and visited the operator's application page as a supplier and got a 403. It was all fine.
- **Slice 5:** I rejected an application with a reason, saw the toast and saw the reason as the supplier, and it was fine. I opened the same application in two tabs, approved in one and rejected in the other: I didn't get the "already decided" message, the page just ended up on the single page for that application with no message, but the status badge did say approved and the audit trail had just the approval. So the guard worked but the error was hidden along with the form, which the tests missed (they only check the session has the error); Claude moved the message above the details, and on re-checking the red alert shows now. I commented out the `WHERE status = pending` line and the "already decided" and "two simultaneous decisions" tests failed; resetting the line, all tests pass.
- **Slice 6:** I logged in as the buyer and saw Groundworks empty (Solid Ground's insurance has expired) and Bright Sparks under Electrical, used the breadcrumb and "Choose a different category" to get back, and visited `/directory?category=999` and got the "could not be found" alert. It was all fine.
