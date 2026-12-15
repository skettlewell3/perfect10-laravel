# Perfect10 Database Security Review

## Document information

- Review commenced: 15 December 2026
- Review branch: security/database-review
- Status: Discovery in progress

## 1. Objectives

- Identify existing database security vulnerabilities.
- Assess database roles and privileges.
- Review row-level security coverage and correctness.
- Review functions, RPCs, views and triggers.
- Protect existing production data.
- Maintain compatibility with the live React application.
- Establish a secure Laravel database access model.
- Establish standards for future database development.

## 2. Review constraints

Perfect10 contains live production data, including
user predictions, results, memberships and leaderboards.

Discovery queries must be read-only.

Production security changes must not be applied without
assessing dependencies, application compatibility,
testing requirements and recovery options.

The Git review branch does not isolate changes made
directly to the production Supabase database.

The next confirmed prediction deadline is:

Saturday 19 December 2026 at 12:00 GMT.

The competition group refactor must not be rushed
to meet this deadline.

## 3. Discovery checklist

- [x] 26.1 Database overview
- [x] 26.1A Extension and application function separation
- [x] 26.2 Database roles and schema permissions
- [x] 26.3 Application database connections
- [x] 26.4 Table inventory
- [x] 26.5 Table and sequence permissions
- [x] 26.6 Row-level security policy inventory
- [ ] 26.6A Priority authorisation investigation
- [x] 26.6B Initial security findings documentation
- [ ] 26.7 Functions and RPCs
- [ ] 26.8 Views
- [ ] 26.9 Triggers
- [ ] 26.10 Realtime
- [ ] 26.11 Scheduled jobs
- [ ] 26.12 Security Advisor
- [ ] 26.13 Backup and recovery
- [ ] 26.14 Consolidated assessment

Completed discovery items indicate that initial evidence
has been collected. They do not certify that the
corresponding database area is secure.

## 4. Finding severity

| Severity | Definition |
|---|---|
| Critical | Severe confirmed exposure or compromise of data or application integrity |
| High | Significant security weakness with substantial potential impact |
| Medium | Security weakness with more limited impact or prerequisites |
| Low | Minor security weakness or hardening opportunity |
| Informational | Relevant observation without a confirmed security weakness |

Severity may be revised as further evidence becomes available.

Transitional requirements are recorded separately from
severity because they describe migration dependencies,
not the impact of a vulnerability.

## 5. Finding status

- Open: Identified and awaiting assessment or remediation.
- Investigating: Further evidence is required.
- Planned: Remediation approach has been agreed.
- In progress: Remediation is being implemented.
- Verification pending: Changes applied but not fully verified.
- Resolved: Remediation completed and verified.
- Accepted: Residual risk explicitly assessed and accepted.
- Deferred: Remediation postponed with documented justification.

## 6. Security findings register

| Reference | Finding | Severity | Status |
|---|---|---|---|
| P10-DB-001 | Excessively privileged Laravel runtime database role | High (provisional) | Open |
| P10-DB-002 | Excessive existing table privileges | High (provisional) | Open |
| P10-DB-003 | Overly permissive default object privileges | High (provisional) | Open |
| P10-DB-004 | Excessive sequence privileges | Medium (provisional) | Open |
| P10-DB-005 | Insufficient club membership insertion authorisation | High (potentially critical) | Investigating |
| P10-DB-006 | Overly broad authenticated user profile visibility | Medium (provisional) | Open |
| P10-DB-007 | Insufficient restriction of profile update attributes | High (provisional) | Investigating |
| P10-DB-008 | Insufficient restriction of club invitation updates | High (provisional) | Investigating |
| P10-DB-009 | Potential prediction submission deadline inconsistency | High (provisional) | Investigating |
| P10-DB-010 | Uncontrolled SECURITY DEFINER search path | Medium (provisional) | Open |

### P10-DB-001: Privileged Laravel database connection

Identified: 15 December 2026

Affected environments:

- Perfect10 Laravel local.
- Perfect10 Laravel Cloud.

Evidence:

- Both applications use the pgsql connection.
- Both executing and session roles are postgres.
- The postgres role has BYPASSRLS enabled.
- The postgres role has extensive administrative privileges.

Impact:

Laravel database operations are not constrained by
row-level security policies when using this role.

An application vulnerability or programming error could
have a greater database impact than necessary.

No unauthorised application access has been demonstrated.

Proposed remediation:

- Inventory all Laravel database operations.
- Identify required database objects and privileges.
- Design a dedicated least-privilege runtime role.
- Separate routine application access from migration
  and administrative access.
- Verify compatibility with existing RPC functions.
- Test successful authorised operations.
- Test rejection of unauthorised operations.
- Verify production and transitional compatibility.

Severity remains provisional pending the full assessment
of Laravel's database access and authorisation model.

No production changes have been applied.

### P10-DB-002: Excessive existing table privileges

Identified: 15 December 2026

Affected objects:

48 of the 49 public application tables.

Evidence:

The anon, authenticated and service_role roles have
all eight assessed table privileges on 48 tables:

- SELECT
- INSERT
- UPDATE
- DELETE
- TRUNCATE
- REFERENCES
- TRIGGER
- MAINTAIN

The elsewhere_provisioning_cache table is the exception.

All 49 public tables have RLS enabled. However, RLS
does not govern every granted table privilege.

Impact:

Application roles have substantially broader database
privileges than their expected responsibilities require.

The practical accessibility of individual operations
through application-facing interfaces remains under review.

Proposed remediation:

- Establish the required privileges for each table.
- Remove unnecessary privileges from application roles.
- Review service_role privileges separately.
- Retain permissions required by authorised operations.
- Verify compatibility with React, Laravel and Realtime.
- Test authorised and unauthorised database operations.

No production changes have been applied.

### P10-DB-003: Overly permissive default object privileges

Identified: 15 December 2026

Affected objects:

Future database objects created under the configured
default privilege rules.

Evidence:

Configured default privileges for postgres and
supabase_admin grant broad access to application roles
for newly created public schema objects.

These include:

- Broad table and view privileges.
- SELECT, UPDATE and USAGE on sequences.
- EXECUTE on functions and routines.

PostgreSQL built-in default privileges must also
be considered, including PUBLIC function execution.

Impact:

New database objects may receive unintended application
role privileges automatically.

New SECURITY DEFINER functions may become executable
by roles for which they were not intended.

Proposed remediation:

- Review default privileges for each object creator.
- Establish restricted defaults for application objects.
- Explicitly grant necessary privileges in migrations.
- Account for PostgreSQL built-in default privileges.
- Verify Supabase platform compatibility.
- Test permissions on newly created database objects.

This finding must be addressed before introducing
substantial new application database structures.

No production changes have been applied.

### P10-DB-004: Excessive sequence privileges

Identified: 15 December 2026

Affected objects:

All 28 public schema sequences.

Evidence:

The anon, authenticated and service_role roles have
SELECT, UPDATE and USAGE on all 28 sequences.

All sequences are owned by postgres.

Impact:

Application roles possess sequence modification
privileges beyond their expected requirements.

UPDATE privileges can permit sequence value changes.

Practical accessibility through application-facing
interfaces remains under review.

Proposed remediation:

- Identify the table and column associated with
  each sequence.
- Establish legitimate sequence usage requirements.
- Remove unnecessary SELECT and UPDATE privileges.
- Retain USAGE only where required.
- Review corresponding default privileges.
- Verify identifier generation following remediation.

No production changes have been applied.

### P10-DB-005: Club membership insertion authorisation

Identified: 15 December 2026

Affected objects:

- club_memberships
- club_memberships_insert_self
- get_my_profile_id()
- is_club_admin()
- Membership-related triggers and functions.

Evidence:

The authenticated INSERT policy checks that the
membership profile_id equals get_my_profile_id().

The policy does not explicitly validate:

- Club invitation requirements.
- Club joining eligibility.
- Requested membership role.
- Authority to join the specified club.

Authenticated users possess table-wide INSERT privileges.

The reviewed constraints enforce profile existence
and membership uniqueness but do not directly establish
joining eligibility or permitted membership roles.

The two reviewed membership triggers execute after
insertion or deletion and do not directly validate
membership authorisation.

Additional called functions and standalone indexes
remain under review.

The is_club_admin() function grants administrative
authority based on owner or captain membership roles.

Potential impact:

Unauthorised club membership creation, privilege
escalation, inappropriate club access and manipulation
of membership-dependent operations.

Membership changes also trigger club status and
prediction recalculation.

Proposed remediation:

- Review all membership creation workflows.
- Review associated functions and indexes.
- Establish explicit joining authorisation.
- Restrict assignment of administrative roles.
- Preserve legitimate club creation and invitation flows.
- Consider controlled RPC-based membership creation.
- Test unauthorised operations in isolation.

Severity may be revised after the remaining
authorisation controls have been assessed.

No production changes have been applied.

### P10-DB-006: Overly broad user profile visibility

Identified: 15 December 2026

Affected objects:

- user_profiles
- Authenticated username lookup SELECT policy.

Evidence:

The authenticated username lookup policy permits
SELECT access to all user profile rows.

The policy is permissive and therefore combines
with the own-profile policy using OR logic.

Authenticated users possess table-wide SELECT privileges.

No column-specific grants have been configured.

Consequently, the lookup policy provides visibility
beyond the attributes required for username discovery.

Potentially exposed attributes include authentication
identifiers, profile identifiers, timestamps and
favourite team selections.

Impact:

Authenticated users have broader access to profile
information than the username lookup feature requires.

The intended visibility of individual profile attributes
must be established before remediation.

Proposed remediation:

- Define public and private profile attributes.
- Restrict username lookup to necessary information.
- Preserve legitimate club invitation functionality.
- Consider a restricted lookup RPC or suitable view.
- Retain appropriate own-profile access.
- Test cross-user visibility restrictions.

No production changes have been applied.

### P10-DB-007: Profile update attribute restrictions

Identified: 15 December 2026

Affected objects:

- user_profiles
- Own-profile UPDATE policy.
- get_my_profile_id()
- Profile update triggers.

Evidence:

Authenticated users possess table-wide UPDATE privileges.

The UPDATE policy uses profile ownership to determine
which rows may be modified.

No column-specific restrictions protect identity
attributes such as auth_id.

The reviewed triggers update timestamps and synchronise
display names but do not explicitly prevent changes
to protected identity attributes.

Impact:

Potential modification of attributes that should be
managed exclusively by trusted account operations.

The effectiveness of existing RLS checks and constraints
against identity reassignment remains to be verified.

Proposed remediation:

- Define the permitted user-editable attributes.
- Protect authentication and application identifiers.
- Review React and Laravel profile update workflows.
- Establish restricted column grants or controlled
  update functions where appropriate.
- Test legitimate profile changes.
- Test rejection of protected attribute changes.

No production changes have been applied.

### P10-DB-008: Club invitation update restrictions

Identified: 15 December 2026

Affected objects:

- club_invites
- Club invitation UPDATE policy.
- Invitation management functions.
- is_club_admin()

Evidence:

The invitation UPDATE policy permits updates by
the recipient or an authorised club administrator.

Authenticated users possess table-wide UPDATE privileges.

No column-specific restrictions protect the invitation
identifier, club, sender or recipient attributes.

The reviewed constraint inventory returned only
the invitation primary key.

No non-internal invitation triggers were identified.

Impact:

Potential unauthorised invitation modification,
invalid status transitions or manipulation of invitation
participants and associated clubs.

Existing RPC and application-level controls require
further assessment.

Proposed remediation:

- Define permitted invitation status transitions.
- Establish authority for each invitation operation.
- Protect invitation identity and relationship attributes.
- Review appropriate foreign key requirements.
- Consider dedicated invitation management functions.
- Preserve legitimate invitation workflows.
- Test unauthorised invitation modifications in isolation.

No production changes have been applied.

### P10-DB-009: Prediction submission deadline inconsistency

Identified: 15 December 2026

Affected objects:

- predictions
- Prediction INSERT and UPDATE policies.
- can_update_predictions()
- Fixture and gameweek prediction windows.
- Club prediction aggregation functions.

Evidence:

The can_update_predictions() helper calculates
submission eligibility from individual fixture kickoff
times and prediction format intervals.

It does not reference the stored prediction window
timestamps or gameweek submission deadlines directly.

The helper accepts p_profile_id but does not use it.

Existing membership-related prediction aggregation
uses stored fixture prediction window timestamps.

Impact:

Potential inconsistency between the prediction deadline
presented by the application and the deadline enforced
by direct database write policies.

Gameweek formats are particularly relevant because
their submission window applies across multiple fixtures.

No unauthorised or late prediction submission has
been demonstrated.

Proposed remediation:

- Establish the authoritative prediction window source.
- Compare calculated and stored submission windows.
- Review per-fixture and gameweek format requirements.
- Review all prediction submission functions.
- Review React and Laravel submission enforcement.
- Ensure consistent deadline boundary handling.
- Test rejection of late submissions in isolation.
- Verify related club prediction processing.

This investigation has operational priority because
Perfect10 currently supports live prediction windows.

No production changes have been applied.

### P10-DB-010: Uncontrolled SECURITY DEFINER search path

Identified: 15 December 2026

Affected objects:

Confirmed initial example:

- public.update_club_predictions()

Additional functions remain under review.

Evidence:

The update_club_predictions() trigger function uses
SECURITY DEFINER without a configured search path.

Its implementation references database tables using
unqualified names.

Other reviewed SECURITY DEFINER routines configure
their search path to public.

Impact:

Elevated functions may depend on caller-controlled
object resolution or resolve objects differently
from their intended configuration.

Practical exploitability depends on database privileges,
execution paths and the available object namespaces.

Proposed remediation:

- Inventory all SECURITY DEFINER routines.
- Review ownership and execution privileges.
- Establish a secure search path convention.
- Qualify application object references.
- Account for temporary schema object resolution.
- Review the necessity of elevated execution.
- Verify behaviour following hardening.

No production changes have been applied.

## 7. Observations requiring further assessment

### SECURITY DEFINER routines

41 non-extension SECURITY DEFINER routines were identified
in the public schema.

Their existence is not itself a vulnerability.

The review must assess execution grants, ownership,
search paths, caller validation, authorisation and
the necessity of elevated privileges.

### Public schema extensions

The btree_gist and citext extensions are installed
in the public schema.

Their placement and permissions require assessment.

No vulnerability has been established.

### Public schema USAGE

PUBLIC has USAGE on the public schema.

Individual object privileges and effective API access
remain to be assessed.

No vulnerability has been established from schema
USAGE alone.

### Schema consistency

The historical baseline and subsequent migrations
have not yet been compared against the live schema.

### Database testing

An isolated PostgreSQL and Supabase-compatible testing
strategy remains to be established.

SQLite application tests do not reproduce the full
PostgreSQL database security model.

## 8. Transitional requirements

The database must support both the current React
application and the replacement Laravel application
until production cutover is complete.

React-specific roles, permissions, functions and
authentication dependencies must not be removed
prematurely.

Permissions that are only required during transition
should be identified for later reassessment.

## 9. Remediation checklist

- [ ] Complete database discovery.
- [ ] Consolidate and prioritise confirmed findings.
- [ ] Verify backup and recovery arrangements.
- [ ] Establish isolated database testing.
- [ ] Agree the database development standard.
- [ ] Implement prioritised security corrections.
- [ ] Verify React compatibility.
- [ ] Verify Laravel compatibility.
- [ ] Assess competition group refactor readiness.
- [ ] Complete remaining security hardening.
- [ ] Verify final database security posture.

The ordering of individual remediation tasks will be
determined by severity and dependencies.

## 10. Production change log

No production database modifications have been made
during this review.

## 11. Review milestones

### 15 December 2026

- Completed application session security review.
- Established database review branch.
- Completed initial database environment inventory.
- Identified 124 non-extension public schema routines.
- Identified 41 SECURITY DEFINER routines.
- Reviewed database roles and role memberships.
- Reviewed public schema permissions.
- Verified local and Cloud Laravel database identities.
- Established database review documentation.
- Inventoried all 49 public application tables.
- Confirmed RLS is enabled on all 49 tables.
- Identified 26 tables without RLS policies.
- Reviewed effective and explicit table privileges.
- Reviewed configured default privileges.
- Reviewed all 28 public sequences.
- Inventoried RLS policies and table columns.
- Reviewed priority constraints, triggers and helpers.
- Recorded security findings P10-DB-001 to P10-DB-010.
- Prioritised club membership authorisation and
  prediction submission deadline investigations.
- Clarified that campaign groups are independent
  of individual fixture rounds and stages.

No production database modifications have been made
during this review.

## 12. Related documentation

- inventory.md
- development-standard.md