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
- [ ] 26.4 Table inventory
- [ ] 26.5 Table permissions
- [ ] 26.6 Row-level security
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
| P10-DB-001 | Laravel runtime uses an excessively privileged database role | High (provisional) | Open |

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
- Recorded initial least-privilege security finding.
- Established database review documentation.

## 12. Related documentation

- inventory.md
- development-standard.md