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

Perfect10 contains live production data. Discovery must remain read-only.
The review branch does not isolate changes to the hosted database.

Gameweek 16 closes Saturday 19 December 2026 at 12:00 GMT.
The Christmas schedule includes gameweeks only a few days apart.
Preserving live React functionality, predictions, scoring, clubs and
scheduled processing is mandatory. There is no forced deployment deadline.

Do not apply broad grants changes, schema refactors or untested fixes.
Prioritise urgent integrity risks, establish isolated testing and recovery,
then assess narrowly scoped production corrections individually.
Defer the group refactor until its dependencies and timing are safe.

Both Laravel repositories were made private on 15 December; the user
confirmed Cloud repository access checks were satisfactory. Prior public
exposure is not ruled out. No evidence of abuse has been identified.

## 3. Discovery checklist

- [x] 26.1 Database overview
- [x] 26.1A Extension and application function separation
- [x] 26.2 Database roles and schema permissions
- [x] 26.3 Application database connections
- [x] 26.4 Table inventory
- [x] 26.5 Table and sequence permissions
- [x] 26.6 Row-level security policy inventory
- [x] 26.6A Priority constraints, triggers and helpers collected
- [x] 26.6B Initial security findings documentation
- [x] 26.6C Prediction window comparisons and priority functions
- [x] 26.6D Priority ownership, triggers and caller evidence
- [ ] 26.6E Application paths and Data API exposure (code reviewed; API settings outstanding)
- [ ] 26.7 Functions and RPCs
- [ ] 26.8 Views
- [ ] 26.9 Triggers
- [ ] 26.10 Realtime
- [ ] 26.11 Scheduled jobs
- [ ] 26.12 Security Advisor
- [ ] 26.13 Backup, recovery and isolated testing (brought forward)
- [ ] 26.14 Consolidated assessment

Completed items indicate evidence collection, not a security certification.
Priority findings remain open or investigating until verified and remediated.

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
| P10-DB-009 | Inconsistent prediction deadline enforcement | Critical (provisional) | Investigating |
| P10-DB-010 | Uncontrolled SECURITY DEFINER search paths | Medium (provisional) | Open |
| P10-DB-011 | Unrestricted execution of privileged club maintenance functions | Critical (provisional) | Investigating |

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

Proposed remediation:

- Inventory Laravel database operations.
- Establish required database privileges.
- Introduce a dedicated least-privilege runtime role.
- Separate runtime and administrative privileges.
- Verify React and Laravel compatibility.
- Test authorised and unauthorised operations.

### P10-DB-002: Excessive existing table privileges

Identified: 15 December 2026

Evidence:

The anon, authenticated and service_role roles have
all eight assessed table privileges on 48 of the
49 public application tables.

The elsewhere_provisioning_cache table is the exception.

All 49 tables have RLS enabled, but RLS does not
govern every granted table privilege.

Impact:

Application roles possess substantially broader
privileges than their expected responsibilities require.

Proposed remediation:

- Establish required privileges per table and role.
- Remove unnecessary privileges.
- Review service_role separately.
- Preserve legitimate application operations.
- Verify React, Laravel and Realtime compatibility.

### P10-DB-003: Overly permissive default object privileges

Identified: 15 December 2026

Evidence:

Configured default privileges for postgres and
supabase_admin grant broad application role access
to newly created public schema objects.

These include broad table privileges, sequence
privileges and function execution permissions.

PostgreSQL built-in default privileges must also
be considered.

Impact:

New database objects may automatically receive
unintended access permissions.

Proposed remediation:

- Review default privileges for object creators.
- Establish restricted application object defaults.
- Explicitly grant necessary privileges in migrations.
- Account for built-in PUBLIC function privileges.
- Verify Supabase platform compatibility.

### P10-DB-004: Excessive sequence privileges

Identified: 15 December 2026

Evidence:

The anon, authenticated and service_role roles
have SELECT, UPDATE and USAGE privileges on
all 28 public schema sequences.

Impact:

Application roles possess sequence privileges beyond
their expected responsibilities.

UPDATE permits sequence value modification.

Proposed remediation:

- Identify associated tables and columns.
- Remove unnecessary sequence privileges.
- Retain USAGE only where necessary.
- Correct corresponding default privileges.
- Verify identifier generation.

### P10-DB-005: Club membership insertion authorisation

Identified: 15 December 2026

Affected objects:

- club_memberships
- club_memberships_insert_self
- get_my_profile_id()
- is_club_admin()
- Membership-related triggers and functions.

Evidence:

The authenticated INSERT policy validates membership
profile ownership but does not explicitly validate
joining eligibility or requested membership roles.

The membership primary key prevents duplicate
memberships.

The one_owned_club_per_profile partial unique index
prevents a profile from owning multiple clubs.

Neither constraint establishes authority to join
a club or assign an administrative role.

The is_club_admin() helper recognises owner and
captain membership roles as administrative authority.

Membership triggers perform club status and prediction
recalculation.

Potential impact:

Unauthorised club membership, privilege escalation
and manipulation of membership-dependent operations.

Proposed remediation:

- Review all membership creation workflows.
- Enforce invitation and joining requirements.
- Restrict administrative role assignment.
- Review direct INSERT privileges.
- Consider controlled membership RPC functions.
- Test legitimate and unauthorised operations
  in an isolated environment.

### P10-DB-006: Overly broad user profile visibility

Identified: 15 December 2026

Evidence:

The authenticated username lookup policy permits
SELECT access to every user profile row.

Authenticated users possess table-wide SELECT
privileges.

No column-specific restrictions have been configured.

Impact:

Username lookup exposes additional profile attributes
beyond those required for its intended purpose.

Proposed remediation:

- Define public and private profile attributes.
- Restrict lookup results to necessary information.
- Preserve legitimate invitation functionality.
- Consider a restricted lookup function or view.
- Preserve appropriate own-profile access.

### P10-DB-007: Profile update attribute restrictions

Identified: 15 December 2026

Evidence:

Authenticated users possess table-wide UPDATE
privileges on user_profiles.

The ownership policy does not explicitly distinguish
editable attributes from protected identity attributes.

Reviewed triggers update timestamps and synchronise
display names but do not explicitly protect auth_id.

Potential impact:

Unauthorised modification of protected profile
or authentication attributes.

Proposed remediation:

- Define permitted user-editable attributes.
- Protect authentication and application identifiers.
- Review React and Laravel update workflows.
- Use restricted grants or controlled update functions.
- Test protected attribute modification attempts
  in an isolated environment.

### P10-DB-008: Club invitation update restrictions

Identified: 15 December 2026

Evidence:

The club invitation UPDATE policy permits updates
by the recipient or a club administrator.

Authenticated users possess table-wide UPDATE
privileges.

No column-specific restrictions protect invitation
identifiers or relationship attributes.

No non-internal invitation triggers were identified.

The club_invites_pending_unique partial unique index
prevents duplicate pending invitations but does not
enforce authorised status transitions.

Potential impact:

Unauthorised modification of invitation participants,
relationships or status transitions.

Proposed remediation:

- Define permitted invitation operations.
- Establish authority for each operation.
- Protect invitation identity and relationship attributes.
- Assess appropriate foreign key requirements.
- Preserve legitimate invitation workflows.

### P10-DB-009: Inconsistent prediction deadline enforcement

Identified: 15 December 2026

Affected objects:

- predictions
- Prediction INSERT and UPDATE policies.
- can_update_predictions()
- upsert_predictions(jsonb)
- Fixture and gameweek prediction windows.
- Club prediction aggregation functions.

Evidence:

The can_update_predictions() helper calculates
prediction windows from individual fixture kickoff
times and prediction format intervals.

It does not use the stored authoritative prediction
window timestamps.

The Gameweek 16 comparison confirms that nine of
ten fixtures have calculated closing times later
than the shared gameweek deadline.

Calculated opening times also differ from the
stored shared gameweek opening time.

The upsert_predictions(jsonb) function:

- Uses SECURITY DEFINER.
- Resolves the authenticated user's profile.
- Rejects missing profile identity.
- Performs prediction insertion and updates.
- Contains no explicit prediction window validation.
- Has no configured search path.
- Is executable by anon and authenticated.

Ownership is confirmed: postgres has BYPASSRLS, so the
existing RLS policies do not enforce deadlines within this RPC.
The two non-internal prediction triggers reviewed do not
explicitly enforce a deadline. React main calls this RPC.
Laravel instead validates campaign, status, effective windows and
batch completeness server-side before direct transactional writes.

Potential impact:

Prediction submissions or modifications outside
the intended submission window.

The deadline discrepancy and missing RPC validation
are confirmed.

Function ownership and direct prediction triggers are verified.
Data API exposure, other write paths and isolated behavioural
tests remain outstanding. Preserve independent windows for
rearranged GWK fixtures as well as normal GWK and PFX behaviour.

No actual late prediction submission has been
demonstrated.

Proposed remediation:

- Establish the authoritative prediction window source.
- Correct the RLS eligibility helper.
- Enforce prediction eligibility within elevated RPCs.
- Review all prediction write paths.
- Define consistent opening and closing boundaries.
- Review gameweek and per-fixture format behaviour.
- Assess fixture status and scored prediction protection.
- Test permitted and rejected submissions in isolation.
- Verify React and Laravel compatibility.

Operational priority:

Immediate investigation and targeted remediation once safely
tested. No rushed production deployment before Saturday or
during the compressed Christmas schedule.

### P10-DB-010: Uncontrolled SECURITY DEFINER search paths

Identified: 15 December 2026

Confirmed affected functions include:

- update_club_predictions()
- upsert_predictions(jsonb)

Evidence:

These SECURITY DEFINER functions have no configured
search path.

Other reviewed elevated functions configure their
search path to public.

Impact:

Elevated routines may depend on unintended or
caller-influenced database object resolution.

Proposed remediation:

- Inventory all elevated functions.
- Review ownership and execution privileges.
- Establish a secure search path convention.
- Qualify database object references.
- Account for temporary schema resolution.
- Test behaviour following hardening.

### P10-DB-011: Unrestricted privileged club maintenance functions

Identified: 15 December 2026

Affected objects:

- refresh_club_predictions(uuid)
- refresh_club_status(uuid)

Evidence:

Both functions use SECURITY DEFINER.

Both are owned by postgres (BYPASSRLS) and executable by
PUBLIC, anon, authenticated and service_role.

Neither function explicitly validates caller identity
or caller authority.

refresh_club_predictions(uuid) accepts a supplied
profile identifier and does not explicitly validate
that the target represents a club.

The function can update or delete unscored predictions.

Although its comments refer to open predictions,
the implementation does not check prediction
opening or closing timestamps.

refresh_club_status(uuid) performs club status
updates without explicit caller authorisation.

Potential impact:

Unauthorised invocation of internal maintenance
operations, inappropriate prediction modification
or deletion, and inconsistent club state.

The stored caller search found update_club_active_status().
Neither React nor the searched Laravel files directly reference
these maintenance functions. Scheduled jobs and other callers
remain to be checked. The second membership trigger has explicit
window checks; the first maintenance pathway does not.
The practical extent depends on API exposure and remaining controls.

Proposed remediation:

- Review all function callers and dependencies.
- Confirm function ownership and effective privileges.
- Remove unnecessary public execution privileges.
- Preserve authorised internal trigger execution.
- Validate target profile types.
- Enforce applicable prediction window restrictions.
- Protect scored and closed predictions.
- Test authorised maintenance operations.
- Test rejection of unauthorised invocation.

Operational priority:

Immediate investigation and targeted containment.

### Overall finding status

No production database changes have been applied
during this review.

No unauthorised modifications have been attempted
against live production records.

Immediate priorities are DB-005, DB-009 and DB-011.
No actual exploitation or historical abuse has been demonstrated.

Severity classifications remain provisional where
exploitability or additional protective controls
require further verification.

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

An isolated local PostgreSQL integration suite already exists.
A separate local Supabase environment and verified restore
strategy remain to be established. The free local route is
preferred before taking on new subscription costs.
Historical Git secrets review is outstanding; private visibility
does not revoke credentials or erase previous copies.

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
- Recorded security findings P10-DB-001 to P10-DB-011.
- Prioritised club membership authorisation and
  prediction submission deadline investigations.
- Clarified that campaign groups are independent
  of individual fixture rounds and stages.

- Confirmed priority function ownership and execution ACLs.
- Reviewed React and Laravel prediction submission paths.
- Confirmed normal gameweek and rearranged fixture requirements.
- Made both Laravel repositories private; Cloud access checked.
- Deferred paid Supabase upgrade and prioritised local isolation.
- Assessed laptop hardware, WSL 2 and current memory pressure.

No production database modifications have been made
during this review.

## 12. Related documentation

- inventory.md
- development-standard.md
