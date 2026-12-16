# AI notes

## How I used AI

_To be written at the end._

## Decision log

1. **Concurrent decisions:** I planned to use `lockForUpdate()` and a conditional update. Claude pointed out the lock does nothing on SQLite, so the only guard is `UPDATE … WHERE status = 'pending'`, followed by a check that exactly one row changed. If none did, someone else already decided the application.
2. **One pending/approved application per category:** Claude suggested a partial unique index. I rejected it because MySQL doesn't support partial indexes, and I didn't want an extra "active" flag column either. The rule is enforced in application code instead.
3. **Decision fields are not mass-assignable:** `status`, `rejection_reason` and `decided_at` are left out of `$fillable` on `Application` (the pending default comes from `$attributes`). Otherwise a supplier could POST `status=approved` and approve their own application; only the decide action changes them.

## How I checked the output
- **Slice 1:** Logged in as each seeded user and check one passed. Removed `can:buyer` from the middleware and ran the tests: two failed in "users cannot reach another type", saying it expected 403 but got 200, which is expected; added it back and they passed. Seeing the different data set named in the failure showed me how the data provider loops through the cases. Checked the index with `EXPLAIN QUERY PLAN` and checked the diffs: all looks good.
- **Slice 2:** Submitting a duplicate Roofing application as Acme showed the error, and re-applying to Electrical after a rejection succeeded. The network tab wouldn't show me the request payload, but the duplicate check firing and the created applications having the category ID set make me believe the dropdown is sending it. I removed `lockForUpdate` and the tests still passed, which shows we can't test the lock is doing anything; I'd explain it as stopping the race condition of two users from the same organisation creating an application at the same time, by queuing up their requests.
- **Slice 3:** Logged in as Acme and saw only Acme's applications, including the rejection reason; logged in as operator and buyer and each sidebar showed only its own link; changed `latest()` to `oldest()` and the order test failed. All three checks passed.
