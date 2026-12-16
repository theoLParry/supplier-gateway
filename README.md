# Supplier Gateway

A small dynamic purchasing system (DPS). Suppliers apply to join a category, an operator approves or rejects each application exactly once, and buyers browse the approved suppliers whose insurance is still valid. Every submission and decision is recorded in an audit trail.

Built with Laravel 13, Inertia v3 + Vue 3 (the official Vue starter kit), PHPUnit 12 and SQLite.

## Running it

Requires PHP 8.3+, Composer and Node 22+.

```bash
composer setup                      # install, .env, app key, migrate, npm install + build
php artisan migrate:fresh --seed    # seed organisations, users, categories and sample applications
composer run dev                    # http://localhost:8000
```

Tests:

```bash
php artisan test     # feature tests only
composer test        # Pint, PHPStan, then the tests
```

## Logins

The password for every user is `password`.

| Email | Organisation | Type | Lands on |
|---|---|---|---|
| `operator@example.com` | Framework Operator | operator | Review queue |
| `acme@example.com` | Acme Roofing Ltd | supplier | My applications |
| `bright@example.com` | Bright Sparks Electrical Ltd | supplier | My applications |
| `solid@example.com` | Solid Ground Ltd | supplier | My applications |
| `buyer@example.com` | Preston City Council | buyer | Supplier directory |

The seed data includes applications in each state, so every page has something to show:

- Two pending Roofing applications (Acme and Solid Ground) are in the operator's queue.
- Bright Sparks is approved for Electrical.
- Acme was rejected for Electrical, with a reason.
- Solid Ground is approved for Groundworks, but its insurance has expired, so it doesn't appear in the directory.

## How it works

| Requirement | Where |
|---|---|
| Apply | `ApplicationController@store` → `StoreApplicationRequest` → `Actions/Applications/SubmitApplication` |
| My applications | `ApplicationController@index` |
| Review queue and application page (Vue) | `ReviewController@index` / `@show`, `pages/review/*.vue` |
| Approve / reject | `ReviewController@decide` → `DecideApplicationRequest` → `Actions/Applications/DecideApplication` |
| Supplier directory | `DirectoryController@index` |
| Audit trail | `audit_events` table, written by both actions |

All pages are Vue via Inertia.

## Decisions

- **An application can only be decided once.** `DecideApplication` doesn't read the status in PHP and then save. It runs one conditional update, `UPDATE applications SET … WHERE id = ? AND status = 'pending'`, and checks the number of affected rows. If two operators decide at the same moment, the database lets only one update match. The other affects 0 rows and is refused with "This application has already been decided". The audit row is written in the same transaction, only after a successful update, so a refused decision leaves no trace.
  - `DecideApplicationTest::test_only_the_first_of_two_simultaneous_decisions_counts` copies this with two model instances loaded while the application was pending.
  - There's no `lockForUpdate()` here: the conditional update is atomic on every database, so a lock would add nothing.
- **At most one pending or approved application per organisation and category.**
  - A plain unique index can't express this, because re-applying after a rejection must be allowed.
  - A partial unique index can, but MySQL doesn't support those.
  - So the rule is enforced in `SubmitApplication`. It locks the supplier's organisation row (`lockForUpdate()`), checks for an active application, then inserts, all in one transaction. There's no application row to put a condition on (it's an insert), so the parent organisation row is locked instead. On MySQL/Postgres, two submissions from the same organisation at the same moment therefore run one after the other, and the second gets the friendly "already applied" error. On SQLite, which allows only one write transaction at a time, the second fails with a database-busy error (a 500) rather than creating a duplicate. Different organisations never wait for each other.
  - This lock isn't proven by a PHPUnit test: removing it doesn't fail anything. Proving it needs two real concurrent connections to MySQL or Postgres.
- **Authorisation:**
  - One gate per organisation type (`supplier`, `operator`, `buyer`) is applied as `can:` middleware on three route groups.
  - Supplier data is always scoped by `organisation_id` in the query, and the supplier routes take no application ID, so there's nothing to tamper with.
  - Operators can review any organisation's applications, so the operator routes need no ownership check.
- **Mass assignment:** `status`, `rejection_reason` and `decided_at` aren't fillable. A supplier can't POST `status=approved`, and `organisation_id` always comes from the logged-in user.
- **Enums:** organisation type, application status and audit action are PHP backed enums stored as strings, not database enums, which are awkward to change and not real in SQLite.
- **Indexes:** `(status, created_at)` on `applications` serves the operator queue, which filters by pending and sorts oldest first.

## Assumptions

- There is one DPS, run by one operator organisation.
- Self-registration is turned off. Every user must belong to an organisation, and the brief allows seeded logins.
- A supplier user sees every application from their organisation, not just ones they submitted.
- "At least 30 days in the future" means the expiry date is on or after today + 30 days, so exactly 30 days is accepted.
- Insurance expiring **today** still counts as valid today. It disappears from the directory tomorrow.
- An approved supplier whose insurance expires stays approved. They are only hidden from the directory, and would reappear if their insurance were renewed, which isn't built.
- The company registration number is 8 letters or digits, stored in uppercase. It's converted as you type and again on the server.
- A rejection reason is required and limited to 1,000 characters. An approval stores no reason.

## What I'd do next

- **A real concurrency test** against MySQL with parallel processes, for both the decision guard and the apply lock.
- **A browser test (Dusk or Playwright)** for the "already decided" alert. A manual two-tab check found that this error was originally hidden along with the form. The feature tests passed because they only check the session.
- **Indexes:**
  - `(organisation_id, category_id, status)` for the duplicate check, which runs while the organisation lock is held
  - `(organisation_id, created_at)` for "My applications"
  - Both are skipped for now because one organisation has few rows.
- **Pagination** for the review queue and the directory.
- **A per-application page for suppliers,** plus warnings when their insurance is close to expiring and a way to update the expiry date.
- **More audit coverage:** log in-app views and failed decision attempts, not just successful ones.
- **CI** (GitHub Actions) running `composer test`, plus a committed Prettier config, which the starter kit didn't include.

## Time spent

About **3 hours**, over two sittings: about 55 minutes reading the brief and planning, then about 2 hours building and checking the six slices and writing the README and AI notes.

## AI usage

See [AI-NOTES.md](AI-NOTES.md).
