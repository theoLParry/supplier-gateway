# AI notes

## How I used AI

_To be written at the end._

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
