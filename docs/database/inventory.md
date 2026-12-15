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

Pending Step 26.4.

## 11. Table privileges

Pending Step 26.5.

## 12. Row-level security

Pending Step 26.6.

## 13. Functions and RPCs

Pending Step 26.7.

## 14. Views

Pending Step 26.8.

## 15. Triggers

Pending Step 26.9.

## 16. Realtime

Pending Step 26.10.

## 17. Scheduled jobs

Pending Step 26.11.

## 18. Security Advisor

Pending Step 26.12.

## 19. Backup and recovery

Pending Step 26.13.

## 20. Planned architectural changes

### Competition groups

The group_letter attribute currently resides in the
fixtures table.

A normalised competition group structure is planned.

The design must account for:

- Competition and campaign relationships.
- Stage relationships.
- Team group membership.
- Historical fixture data.
- Per-fixture format providers.
- Existing React application compatibility.
- Laravel application compatibility.
- Other dependent functions and views.

The final schema design has not yet been agreed.

### Statistics suite

Future development is expected to include:

- Individual user statistics.
- Club statistics.
- Team statistics.
- Historical performance analysis.
- Competition and campaign comparisons.

These features must follow the agreed database
development standard.