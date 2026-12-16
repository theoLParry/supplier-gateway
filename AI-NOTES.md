# AI notes

## How I used AI

_To be written at the end._

## Decision log

1. **Concurrent decisions:** I planned to use `lockForUpdate()` and a conditional update. Claude pointed out the lock does nothing on SQLite, so the only guard is `UPDATE … WHERE status = 'pending'`, followed by a check that exactly one row changed. If none did, someone else already decided the application.
2. **One pending/approved application per category:** Claude suggested a partial unique index. I rejected it because MySQL doesn't support partial indexes, and I didn't want an extra "active" flag column either. The rule is enforced in application code instead.

## How I checked the output
- **Slice 1:** Logged in as each seeded user and check one passed. Removed `can:buyer` from the middleware and ran the tests: two failed in "users cannot reach another type", saying we got 403 instead of a 200, which is expected; added it back and they passed. Seeing the different data set named in the failure showed me how the data provider loops through the cases. Checked the index with `EXPLAIN QUERY PLAN` and checked the diffs: all looks good.
