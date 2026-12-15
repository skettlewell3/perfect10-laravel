# Perfect10 Database Inventory

## Document information

- Review commenced: 15 December 2026
- Review branch: security/database-review
- Environment: Live Supabase database
- Status: Discovery in progress

## Purpose

This document provides a maintained reference for the
Perfect10 database architecture, database objects,
application connections and operational dependencies.

## 1. Database environment

| Property | Value |
|---|---|
| Provider | Supabase |
| Database engine | PostgreSQL |
| PostgreSQL version | 17.6 |
| Database name | postgres |
| Database timezone | UTC |
| SQL Editor role | postgres |
| SQL Editor row security | on |
| Public schema owner | pg_database_owner |

## 2. Application architecture

Perfect10 currently supports two application architectures
using the same underlying production database.

### React

- Current live production application.
- Communicates with Supabase through its APIs.
- Uses Supabase authentication.
- Relies on database grants, RLS policies and RPC functions.
- Must remain operational during the Laravel transition.

### Laravel

- Replacement application currently deployed to staging.
- Uses Elsewhere for central authentication.
- Connects directly to PostgreSQL.
- Uses Laravel authentication and authorisation controls.
- Currently connects using the postgres database role.

## 3. Database schema management

The database was originally developed through the Supabase
dashboard before version-controlled migrations were introduced.

### Historical baseline

supabase/schema/20261120_public_baseline.sql

This file represents the public schema baseline from
20 November 2026.

It must be retained as a historical reference.

### Perfect10 database migrations

Location: database/perfect10-migrations/

Existing migrations:

- 2026_11_20_171758_decouple_auth_identity.php
- 2026_11_20_172715_provision_elsewhere_profile.php
- 2026_11_21_153002_create_elsewhere_provisioning_cache_table.php

Standard Laravel infrastructure migrations are maintained
separately within database/migrations/.

Live schema consistency with the baseline and subsequent
migrations has not yet been verified.

## 4. Schema inventory

| Schema | Owner |
|---|---|
| auth | supabase_admin |
| cron | supabase_admin |
| extensions | postgres |
| graphql | supabase_admin |
| graphql_public | supabase_admin |
| pgbouncer | pgbouncer |
| public | pg_database_owner |
| realtime | supabase_admin |
| storage | supabase_admin |
| vault | supabase_admin |

The public schema is the primary application schema.

API exposure of individual schemas remains to be verified.

## 5. Database object inventory

### Public schema

| Object type | Count |
|---|---:|
| Tables | 49 |
| Partitioned tables | 0 |
| Views | 26 |
| Materialized views | 0 |
| Sequences | 28 |
| Foreign tables | 0 |
| Functions and procedures | 357 |

### Functions and procedures

| Source | Total | Definer | Invoker |
|---|---:|---:|---:|
| btree_gist | 188 | 0 | 188 |
| citext | 45 | 0 | 45 |
| Non-extension | 124 | 41 | 83 |
| Total | 357 | 41 | 316 |

The primary function review covers 124 non-extension
routines, including 41 SECURITY DEFINER routines.

Extension-provided routines remain within the scope of
the permissions and extension review.

## 6. Installed extensions

| Extension | Version | Schema |
|---|---|---|
| btree_gist | 1.7 | public |
| citext | 1.6 | public |
| pg_cron | 1.6.4 | pg_catalog |
| pg_stat_statements | 1.11 | extensions |
| pgcrypto | 1.3 | extensions |
| plpgsql | 1.0 | pg_catalog |
| supabase_vault | 0.3.1 | vault |
| uuid-ossp | 1.1 | extensions |

## 7. Database roles

Thirty database roles were identified during discovery.

No dedicated Perfect10 application runtime role was found.

### Relevant roles

| Role | Login | Bypass RLS |
|---|---|---|
| anon | No | No |
| authenticated | No | No |
| authenticator | Yes | No |
| postgres | Yes | Yes |
| service_role | No | Yes |
| supabase_admin | Yes | Yes |
| supabase_etl_admin | Yes | Yes |
| supabase_read_only_user | Yes | Yes |

The authenticator role can assume the anon,
authenticated and service_role roles.

No elevated role memberships were identified for
anon or authenticated in the reviewed membership inventory.

## 8. Public schema privileges

| Role | USAGE | Explicit CREATE |
|---|---|---|
| PUBLIC | Yes | No |
| anon | Yes | No |
| authenticated | Yes | No |
| service_role | Yes | No |
| postgres | Yes | No |
| pg_database_owner | Yes | Yes |

Effective ownership and inherited privileges must also
be considered when assessing access.

Individual database object privileges remain under review.

## 9. Laravel database connections

Verified on 15 December 2026.

| Property | Local | Cloud |
|---|---|---|
| Connection | pgsql | pgsql |
| Database | postgres | postgres |
| Executing role | postgres | postgres |
| Session role | postgres | postgres |
| Row security setting | on | on |
| Search path | public | public |

Both connections currently use a role with BYPASSRLS.

See security finding P10-DB-001.

## 10. Table inventory

The public schema contains 49 application tables.

All tables are owned by postgres.

### Competition and football data

- campaign_groups
- campaigns
- cities
- competitions
- confederations
- countries
- fa
- fixtures
- gameweeks
- league_position_history
- results
- stages
- teams
- teams_domestic
- teams_national
- ties
- venues

### Prediction and scoring

- flavour_competitions
- flavours
- leaderboard
- prediction_formats
- prediction_scores
- predictions
- scoring_criteria

### User profiles and registration

- bot_profiles
- profiles
- signup_codes
- user_profiles

### Clubs and memberships

- club_invites
- club_memberships
- club_ownership_transfer_requests
- club_profiles

### Machine learning and prediction engines

- ml_components
- ml_engine_components
- ml_engine_prediction_scoring
- ml_engine_predictions
- ml_engines
- ml_feature_runs
- ml_feature_snapshots
- ml_model_profiles
- ml_modifier
- ml_p10_profiles
- ml_prediction_runs
- ml_profile_engine_history
- ml_profile_predictions
- ml_scheduler_runs
- ml_team_matchup_history

### Application infrastructure

- elsewhere_provisioning_cache
- migrations

The categorisation is provisional and based on
current architectural knowledge and object names.

### Selected estimated row counts

Captured on 15 December 2026.

| Table | Estimated rows |
|---|---:|
| fixtures | 484 |
| predictions | 7376 |
| prediction_scores | 7176 |
| leaderboard | 828 |
| user_profiles | 17 |
| club_profiles | 4 |
| club_memberships | 14 |
| campaign_groups | 48 |
| ml_scheduler_runs | 82576 |
| ml_feature_runs | 8579 |
| ml_prediction_runs | 5297 |
| ml_profile_predictions | 3500 |

These are PostgreSQL statistical estimates rather
than exact record counts.

## 11. Table and sequence privileges

### Existing table privileges

The anon, authenticated and service_role roles have
all eight assessed table privileges on 48 tables.

The elsewhere_provisioning_cache table grants no
direct privileges to these application roles.

No explicit table privileges granted to PUBLIC
were identified.

No column-specific grants were identified.

See P10-DB-002.

### Sequences

The public schema contains 28 sequences.

All sequences are owned by postgres.

The anon, authenticated and service_role roles
have SELECT, UPDATE and USAGE on all 28 sequences.

See P10-DB-004.

### Default privileges

Configured default privileges for postgres and
supabase_admin grant broad application role access
to newly created public schema objects.

These defaults cover tables, views, sequences
and functions.

PostgreSQL built-in defaults must also be considered.

See P10-DB-003.

## 12. Row-level security

| Property | Count |
|---|---:|
| Application tables | 49 |
| RLS enabled | 49 |
| RLS disabled | 0 |
| FORCE ROW LEVEL SECURITY enabled | 0 |
| Tables with policies | 23 |
| Tables without policies | 26 |
| Total policies | 34 |
| Permissive policies | 34 |
| Restrictive policies | 0 |

### Policy operation coverage

| Operation | Policies |
|---|---:|
| SELECT | 26 |
| INSERT | 5 |
| UPDATE | 3 |
| DELETE | 0 |
| ALL | 0 |

RLS enabled without policies denies ordinary
row-level access by default.

Elevated connections and SECURITY DEFINER functions
may operate outside these restrictions.

### Tables without policies

- bot_profiles
- campaign_groups
- club_ownership_transfer_requests
- elsewhere_provisioning_cache
- leaderboard
- league_position_history
- migrations
- ml_components
- ml_engine_components
- ml_engine_prediction_scoring
- ml_engine_predictions
- ml_engines
- ml_feature_runs
- ml_feature_snapshots
- ml_model_profiles
- ml_modifier
- ml_p10_profiles
- ml_prediction_runs
- ml_profile_engine_history
- ml_profile_predictions
- ml_scheduler_runs
- ml_team_matchup_history
- scoring_criteria
- signup_codes
- teams_domestic
- teams_national

### Priority policy assessment

The following areas require further investigation:

- Club membership insertion authorisation.
- User profile information visibility.
- Protected user profile attributes.
- Club invitation update authorisation.
- Prediction submission window enforcement.

See security findings P10-DB-005 to P10-DB-009.

### RLS helper functions

Initial helper functions reviewed:

- get_my_profile_id()
- get_my_club_ids()
- is_club_admin()
- can_update_predictions()
- generate_club_code()

The first four use SECURITY DEFINER.

All five are executable by anon and authenticated.

The complete function security assessment remains
pending Step 26.7.

## 13. Functions and RPCs

Full inventory pending Step 26.7. Priority review has already
examined five RLS helpers, four priority routines, a source-text
caller search and 23 prediction-window-related routines (overlap
exists between exports).

### Prediction submission paths

- React main calls public.upsert_predictions(jsonb) in
  src/providers/PredictionProvider.jsx (line 106).
- That RPC returns void, resolves the caller using get_my_profile_id(),
  rejects a missing identity, and inserts or updates predictions.
  It does not explicitly enforce prediction windows.
- The RPC is SECURITY DEFINER, owned by postgres (BYPASSRLS),
  has no configured search path and is executable by PUBLIC,
  anon, authenticated and service_role.
- Laravel uses PredictionSubmissionController and
  PredictionSubmissionService, not the legacy submission RPC.
  The service validates the active campaign, upcoming fixture,
  gameweek eligibility, effective window, batch completeness and
  duplicate fixture IDs. The controller validates scores and identity.
  The service uses a database clock and transactional direct upserts.
- Laravel reads predictions via get_user_flavour_predictions;
  its authorisation and execution grants still require review.

### Prediction windows

PFX uses fixture timestamps. GWK fixtures in active league gameweeks
use shared gameweek timestamps. GWK standalone fixtures without a
gameweek must belong to a rearranged stage and use fixture timestamps.
Laravel uses an inclusive opening and exclusive closing boundary.

The existing window-management functions include
refresh_fixture_prediction_window, sync_gameweek_prediction_window,
refresh_prediction_windows, handle_postponed_fixture,
progress_gameweeks and rebuild_gameweek_prediction_windows.
Preserve existing scheduling behaviour; assess all callers before changes.

Gameweek 16 closes on 19 December 2026 at 12:00 UTC. Nine of ten
fixtures have later independently calculated closing times in the
legacy RLS helper. Stored windows agree with the intended gameweek.

### Club maintenance

refresh_club_predictions(uuid) and refresh_club_status(uuid) are
SECURITY DEFINER, owned by postgres, with EXECUTE granted to PUBLIC,
anon, authenticated and service_role. Neither explicitly authorises
its caller. The former can modify or delete unscored predictions
without an explicit window or target-type check.

The stored-function source search identified update_club_active_status()
as a caller. No direct references to these two functions were found
in the searched Laravel and React source. Scheduled jobs and other
possible callers remain unchecked. See DB-009, DB-010 and DB-011.

## 14. Views

Pending Step 26.8.

## 15. Triggers

Full trigger inventory pending Step 26.9.

Priority export covers six non-internal triggers across predictions,
club_memberships and prediction_scores.

- predictions: trg_predictions_updated_at and trg_update_club_predictions.
  Neither explicitly enforces prediction deadlines in its reviewed body.
- club_memberships: trg_update_club_active_status and
  trg_update_club_predictions_membership. The first calls privileged
  maintenance routines; the second has stored-window checks.
- prediction_scores: trg_prediction_scores_changed and
  trg_prediction_scores_updated_at.

Both membership paths must be understood before altering either.
Preserve scoring, aggregation and legitimate membership operations.

## 16. Realtime

Pending Step 26.10.

## 17. Scheduled jobs

Pending Step 26.11.

## 18. Security Advisor

Pending Step 26.12.

## 19. Backup, recovery and isolated testing

Step 26.13 has been brought forward before remediation.

Both hosted projects remain on Supabase Free. Hosted branching and a
paid upgrade are deferred while a free local environment is evaluated.
No Docker or local Supabase installation has yet been performed.

An existing Laravel PostgreSQL integration suite uses the local
perfect10_testing database at 127.0.0.1:5432, with connection guards
and DatabaseTransactions. Four existing submission tests cover complete
and incomplete initial gameweeks, unchanged predictions and later edits.
Retain this environment and do not overwrite it.

Proposed additional environment: local Supabase CLI and Docker using
synthetic data, separate credentials and explicit local-only connections.
Verify schema parity, extensions, roles, grants, RLS, RPCs, triggers,
Auth and Realtime. Keep production jobs and external integrations isolated.

Manual backups, secure storage and a verified restore are outstanding.
Backups containing production data must never be committed to Git.

## 20. Planned architectural changes

### Competition groups

The group_letter attribute currently resides in
the fixtures table.

An existing campaign_groups table represents
a partially implemented group refactor.

Current columns:

- group_id
- campaign_id
- team_id
- group_letter

Current constraints:

- Primary key on group_id.
- Foreign key from campaign_id to campaigns.
- Foreign key from team_id to teams.
- Unique campaign_id and team_id combination.

The table contains an estimated 48 records.

### Proposed group architecture

The preferred design separates group definitions
from team group membership.

Proposed tables:

campaign_groups:

- group_id
- campaign_id
- group_letter

campaign_group_teams:

- group_id
- team_id

A group belongs to a campaign rather than an
individual stage.

Stages represent rounds of fixtures within the
existing Perfect10 architecture.

For example, the World Cup group phase spans
three stages while the participating teams
remain in the same groups.

Group membership must therefore remain independent
of individual stage identifiers.

Competitions with multiple distinct group phases
may require an additional architectural concept.
This does not imply associating groups with
individual rounds of fixtures.

The final schema design remains subject to
dependency assessment and migration testing.

### Group migration requirements

- Assess whether campaign_groups can be reused.
- Preserve existing campaign and team relationships.
- Validate existing group membership data.
- Preserve historical fixture data.
- Assess direct or derived fixture group relationships.
- Review per-fixture format providers.
- Maintain existing React compatibility.
- Maintain Laravel compatibility.
- Review dependent functions and views.
- Apply the agreed database security standard.
- Preserve unique team membership within the
  appropriate campaign or group-phase scope.
- Remove fixtures.group_letter only after its
  dependencies have been safely migrated.

### Statistics suite

Future development is expected to include:

- Individual user statistics.
- Club statistics.
- Team statistics.
- Historical performance analysis.
- Competition and campaign comparisons.

These features must follow the agreed database
development standard.

Statistics access must respect user privacy,
club authorisation and prediction disclosure rules.
