# Perfect10 Database Development Standard

## Document information

- Created: 15 December 2026
- Status: Draft
- Scope: Existing and future Perfect10 database development

## 1. Purpose

This document establishes the expected standards for
secure, consistent and maintainable database development.

The standard applies to new features, schema refactoring,
database migrations, functions, views, policies and
application database access.

Existing database objects will be assessed against
the agreed standard during the security review.

## 2. Core principles

- Least privilege.
- Deny access by default.
- Explicit authorisation.
- Defence in depth.
- Data integrity.
- Separation of administrative and runtime privileges.
- Version-controlled database changes.
- Backwards compatibility where required.
- Testable security controls.
- Protection of production data.

## 3. Database roles

Application runtime connections should use dedicated
roles with only the privileges required for their purpose.

Administrative and migration privileges should be
separated from ordinary application access.

Runtime roles should not possess administrative
privileges or unrestricted RLS bypass permissions
without explicit justification.

Existing Supabase-managed roles must not be modified
without understanding their platform dependencies.

## 4. Schemas and tables

Every new database table must have:

- A clearly defined purpose.
- Appropriate ownership.
- Explicit access requirements.
- Suitable primary keys.
- Appropriate foreign key relationships.
- Suitable uniqueness constraints.
- Appropriate validation constraints.
- Appropriate indexes.
- Documented deletion and retention behaviour.

Schema exposure must be intentional.

Creating a table must not automatically imply that
it should be accessible through a public API.

## 5. Database privileges

Grant only the privileges required by each role.

Access to tables, sequences, views and functions
must be assessed explicitly.

Default privileges must be reviewed to prevent
unintended access to newly created objects.

Application database objects should use a restricted
default access model.

Necessary privileges must be granted deliberately
as part of their migrations.

Ordinary application roles should not receive
TRUNCATE, REFERENCES, TRIGGER or MAINTAIN privileges
without explicit justification.

Table-wide SELECT and UPDATE privileges must be
assessed against the sensitivity and editability
of individual columns.

Column-specific privileges or controlled functions
should be used where necessary to restrict access.

Sequence privileges must be assessed independently
of table privileges.

Sequence UPDATE privileges should not be granted to
ordinary application roles without explicit justification.

Sequence USAGE should be granted only where required
for authorised operations.

PostgreSQL built-in default privileges, inherited
privileges and configured default ACLs must all
be considered.

Avoid broad grants unless their necessity has
been established and documented.

## 6. Row-level security

RLS must be enabled on application tables exposed
through Supabase APIs.

Policies must be based on the intended access model.

Policies must distinguish between:

- Anonymous users.
- Authenticated users.
- Resource owners.
- Club members and club administrators.
- Trusted application operations.
- Administrative operations.

INSERT and UPDATE policies must enforce appropriate
checks on newly written data.

RLS must not be assumed to protect connections
that bypass it.

Both authorised and unauthorised access must be tested.

## 7. Functions and RPCs

SECURITY INVOKER is the preferred default.

SECURITY DEFINER may be used where elevated privileges
are necessary and explicitly justified.

Functions must have:

- A clearly defined purpose.
- Explicit execution permissions.
- Appropriate input validation.
- Appropriate authorisation checks.
- A controlled search path where required.
- Predictable error handling.

SECURITY DEFINER functions must use a securely
configured search path and appropriately qualified
database object references.

Function ownership and effective privileges must
be reviewed.

Do not trust caller-supplied identity parameters
without verifying the caller's authority to use them.

Function execution privileges granted to PUBLIC
must be explicitly assessed. Internal routines should not be
callable by application roles without a documented requirement.
Review trigger and scheduled-job callers before changing EXECUTE.
Secure search paths must account for temporary schema resolution.

Functions must not unintentionally expose restricted
data through their return values.

## 8. Views

Views must be reviewed for:

- Ownership.
- Execution privileges.
- Underlying table access.
- Row-level security behaviour.
- Exposure of private information.

Security invoker views should be used where the
view is intended to respect the caller's underlying
database permissions and RLS policies.

Materialized views must have their own access model
and appropriate refresh controls.

## 9. Triggers and automated operations

Triggers and scheduled operations must have a
documented purpose and execution context.

Elevated privileges must be justified.

Automated operations must protect data integrity
and avoid unintended recursive or duplicate updates.

Changes to prediction scoring, club aggregation
and leaderboard processing require regression testing.

## 10. Realtime

Realtime publications must include only the tables
required for application functionality.

Subscription authorisation and data exposure must
be assessed independently of ordinary API access.

Private information must not become accessible
through realtime subscriptions.

## 11. Application identity

Database operations performed on behalf of a user
must use a trusted authentication context.

Caller-supplied profile identifiers must not be
treated as proof of identity.

Application and authentication identifiers must
be protected from unauthorised modification.

User-editable profile attributes must be explicitly
distinguished from protected account attributes.

Lookup functionality must expose only the information
required for its intended purpose.

Club membership and administrative authority must
be verified before privileged club operations.

Club membership creation must enforce joining
eligibility and permitted role assignment.

Users must not be able to assign themselves
administrative club roles without authorisation.

Club invitation operations must enforce permitted
participants, authority and status transitions.

Ownership checks alone must not be assumed to
authorise every possible attribute modification.

Both React and Laravel access paths must be
considered during the application transition.

## 12. Prediction integrity

Prediction operations must enforce:

- Valid user identity.
- Valid fixture or gameweek relationships.
- Applicable prediction submission windows.
- Appropriate score validation.
- Ownership and authorisation.
- Protection against unauthorised modifications.

The trusted application or database clock must
determine submission eligibility.

Client-supplied timestamps must not determine
whether a prediction deadline has been met.

### Supported prediction window scenarios

Perfect10 supports the following scenarios:

- Individual fixture prediction windows in
  per-fixture format competitions.
- Shared prediction windows for fixtures
  belonging to a normal gameweek.
- Independent prediction windows for rearranged
  or standalone fixtures within gameweek format
  competitions.

A competition's prediction format must not be
assumed to determine every fixture's effective
prediction window.

Rearranged fixtures may fall outside their original
gameweek and remain predictable independently
through the fixtures page.

This existing behaviour must be preserved.

### Authoritative prediction windows

Each fixture must have an authoritative effective
prediction window.

The existing stored fixture and gameweek timestamps are the
proposed authoritative sources, subject to final verification.
Preserve the current Laravel rules: PFX uses fixture timestamps;
normal GWK uses the active league gameweek timestamps; standalone
GWK uses fixture timestamps only for eligible rearranged stages.
Upcoming fixture status and active campaign eligibility also matter.
Laravel currently uses opening-inclusive, closing-exclusive boundaries.
Verify React and database compatibility before adopting a shared rule.

Prediction eligibility must not independently
recalculate windows in a manner that conflicts
with the effective fixture prediction window.

Application interfaces, RLS policies, RPC functions
and automated prediction processing must enforce
consistent submission window rules.

Prediction opening and closing boundary semantics
must be explicitly defined and tested.

### Elevated prediction operations

SECURITY DEFINER functions that bypass RLS must
enforce the necessary identity, authorisation
and prediction eligibility checks themselves,
or rely on an independently enforced database
control that applies to their execution context.

Frontend restrictions alone must not be relied
upon to enforce prediction integrity.

### Club predictions

Club prediction aggregation must respect the
applicable prediction submission window and
protect historical scored predictions from
unauthorised modification.

Internal club maintenance functions must not be
directly accessible to ordinary application roles
unless explicitly required and appropriately
authorised.

### Testing requirements

Prediction security tests must cover:

- Normal per-fixture submissions.
- Normal gameweek submissions.
- Rearranged standalone fixtures.
- Submissions before the opening time.
- Submissions at prediction window boundaries.
- Submissions after the closing time.
- Unauthorised prediction modifications.
- Club prediction aggregation.
- Protection of historical scored predictions.
- React and Laravel application compatibility.

Tests involving unauthorised operations must
use isolated test data rather than live
production predictions.

## 13. Statistics and data exposure

Statistics features must define their intended
audience before implementation.

Potential access categories include:

- Private to the individual user.
- Visible to authorised club members.
- Visible to club administrators.
- Visible to all authenticated users.
- Publicly available.

Statistics, aggregates, rankings and derived data
must not bypass the intended privacy restrictions
of the underlying information.

Particular attention must be given to information
that could reveal predictions before their permitted
disclosure time.

The final prediction visibility policy remains
to be agreed.

## 14. Schema migrations

Perfect10-specific database migrations must be
maintained within:

database/perfect10-migrations/

Standard Laravel infrastructure migrations must
remain separately managed.

The existing historical schema baseline must
be preserved.

Significant schema changes must include:

- Dependency assessment.
- Existing data assessment.
- Migration testing.
- Application compatibility testing.
- Data validation.
- Rollback or recovery planning.

Destructive schema changes should follow an
expand, migrate and contract approach where
appropriate.

Production changes must be represented in
version-controlled migration files.

## 15. Testing requirements

Database changes must be tested at the
appropriate level.

Testing should include:

- Authorised access.
- Unauthorised access.
- Database constraint enforcement.
- RLS behaviour.
- Function execution permissions.
- Data integrity.
- Relevant concurrency behaviour.
- Application compatibility.

SQLite tests may support application testing,
but are not a substitute for PostgreSQL security tests.

Significant production database changes must be
tested in an isolated representative environment.
Preserve the guarded local perfect10_testing suite.
Use synthetic identities and data for local Supabase security tests.
Verify the target host, database and project before destructive
test commands; never link or reset production for testing.
Prevent local jobs, email, provisioning and other integrations
from reaching production services.

## 16. Production change management

Production database changes must be planned around
application operational requirements.

The live prediction schedule must be considered
when changes could affect application availability
or prediction submissions.

Backup and recovery arrangements must be
understood before significant changes. Verify restoration in isolation.
Use explicit approval for production changes and account for lock
contention, active submissions, scheduled jobs and rollback data loss.
Do not assume that a Git branch isolates a hosted database.

Successful migration execution alone does not
establish successful application behaviour.

Post-migration verification is required.

## 17. Credentials and sensitive information

Credentials, connection strings, authentication
tokens and application secrets must not be
committed to Git.

Diagnostic exports must not contain unnecessary
production user data.

Security findings and internal architecture
documentation must be stored with suitable
repository access restrictions.

## 18. Exceptions

Exceptions to the agreed standard must document:

- The affected database object.
- The reason for the exception.
- The associated security implications.
- Any compensating controls.
- Whether the exception is temporary or permanent.

## 19. Standard approval

This document remains a draft until the initial
database security assessment is complete.

Its requirements will be refined based on the
existing database architecture, application
requirements and confirmed security findings.
