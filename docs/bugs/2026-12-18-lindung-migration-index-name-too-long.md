# Lindung migrations stopped the production deploy: index name too long for MySQL

| | |
| --- | --- |
| Type | Bug fix |
| Area | Infrastructure |
| Roles | Admin (deploy), Lindung staff and consultants |
| Branch | `fix/lindung-migration-index-name` |
| Reported by | Production deploy of PR #29, 2026-12-18 |
| Date | 2026-12-18 |

## Symptom
`~/bin/deploy-neekah` for PR #29 (Neekah Lindung) stopped at the 10th of 18 Lindung migrations:

```
2026_12_13_113123_create_lindung_consultant_licenses_table ... FAIL
SQLSTATE[42000]: 1059 Identifier name
'lindung_consultant_licenses_consultant_id_verification_status_index' is too long
```

The script exits on the error, so `neekah:robots`, `optimize` and the worker restart never ran.
Production was left on the new code (c9f8e55) with the old route/config cache: public pages
kept working, `/lindung` answered 404, and the scheduled `neekah:lindung-watch` failed on the
missing Lindung tables.

## Root cause
Laravel names a composite index `{table}_{columns}_index`. For
`lindung_consultant_licenses` on `consultant_id` + `verification_status` that is 67
characters, and MySQL allows 64. The test suite runs on SQLite, which accepts any length, so
the migration passed every test and failed only on production.

## Fix
The index gets an explicit, short name. A new test checks every index and foreign key name
in the migrated schema against the 64 character limit, so the next long name fails in the
suite instead of during a deploy.

| File | Change |
| --- | --- |
| `database/migrations/2026_12_13_113123_create_lindung_consultant_licenses_table.php` | Index named `lindung_licenses_consultant_status_index` |
| `tests/Feature/MigrationIdentifierLengthTest.php` | New: all index names and generated foreign key names must be 64 characters or fewer |

The other pending Lindung names were checked and are within the limit (longest:
`lindung_application_status_logs_application_id_changed_at_index`, 63).

## Data repair
MySQL DDL is not transactional: the failed migration had already created
`lindung_consultant_licenses` (empty, without the composite index) but was not recorded in
`migrations`. Before redeploying, drop that empty table so the migration can create it again:

```sql
DROP TABLE lindung_consultant_licenses; -- after checking SELECT COUNT(*) returns 0
```

Then run `~/bin/deploy-neekah`, which runs the remaining 8 migrations, `optimize` and the
worker restart. A database backup from before the first attempt is at
`~/backups/neekah-predeploy-20261218-0859.sql.gz`.

## Verification
- `MigrationIdentifierLengthTest` fails without the fix (reports exactly that index name) and passes with it.
- `tests/Feature/Lindung` plus the new test: 122 passed.

## Watch out
- `lindung_application_status_logs_application_id_changed_at_index` is 63 characters, one under the limit. Any new long table or composite index needs an explicit name.
- The test computes foreign key names the way Laravel does on MySQL, because SQLite does not report constraint names.
