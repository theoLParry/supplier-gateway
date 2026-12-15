# Practice take-home: "Supplier Gateway"

> A practice brief I wrote, based on a public-sector procurement dynamic purchasing system (DPS).

## Context

A **dynamic purchasing system (DPS)** is a list of approved suppliers that public bodies can buy from. Unlike a framework, it **stays open**: suppliers can apply to join a category at any time. A procurement team checks each application, and only approved suppliers appear to buyers.

Build a small web app that runs this application-and-approval process. Every decision must be auditable.

## Users and organisations

- Every user belongs to one **organisation**, which is one of:
  - **operator:** the procurement team that runs the DPS
  - **supplier:** e.g. "Acme Roofing Ltd"
  - **buyer:** e.g. "Preston City Council"
- Seed at least: 1 operator, 3 suppliers and 1 buyer organisation, each with one user, and these 3 **categories**: Roofing, Electrical, Groundworks. Simple auth is fine (a starter kit, or a seeded login). Put the logins in the README.

## Requirements

1. **Apply (supplier).** A supplier user can apply to join a category with:
   - a company registration number (8 characters, letters and digits)
   - a public liability insurance **expiry date**, which must be at least 30 days in the future
   - a short statement (max 1,000 characters)

   A supplier organisation can have **at most one pending or approved application per category**. If an application was **rejected**, they may apply to that category again.
2. **My applications (supplier).** A supplier user can see their own organisation's applications with their status, and the reason for any rejection. They must never see other suppliers' applications.
3. **Review (operator).** An operator user sees a queue of **pending** applications, oldest first, and can **approve** or **reject** each one. A rejection needs a reason; an approval doesn't. An application can only be decided **once**: if two operators decide the same application at the same time, only one decision may count.
4. **Supplier directory (buyer).** A buyer user can browse approved suppliers, filtered by category. A supplier whose insurance has **expired** must not appear, even though their application was approved.
5. **Audit trail.** Record who did what and when for: application submitted, approved, rejected. An operator can see the audit trail on an application's page.
6. **Front end.** At least the operator's review page (the application's details, approve/reject, audit trail) should be built in **Vue**. Other pages can be Blade or Vue: your choice.

## What we're looking for

- Working software that meets the requirements; please list any assumptions you make.
- Clean, readable code and sensible structure.
- **Automated tests** for the important behaviour.
- A **README**: how to run it, the logins, your assumptions and decisions, and what you'd do next with more time.
- **AI tools are encouraged.** Include a short `AI-NOTES.md`: how you used AI, what you accepted, what you changed or rejected, and how you checked its output.

## Practicalities

- Suggested time: **3 hours.** Don't worry about finishing everything; tell us what you'd do next. Please tell us roughly how long you spent.
- Laravel (any recent version) + Vue. Use any database (SQLite is fine).
- Submit as a link to a GitHub repository with your commit history.
