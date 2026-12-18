---
paths:
  - 'database/migrations/**'
---

# Migrations

## Schema::getTables() reaches every database on the connection
With no argument it returns tables from every schema the MySQL user can see, not just the current database: on a dev machine holding several projects that is the same table name once per schema. A data migration that iterated it updated each row once per appearance — 399 columns where the schema has 87, so a "+8 hours" shift moved everything +16.

Pass the database name: `Schema::getTables(DB::getDatabaseName())` on MySQL/Postgres, plain `Schema::getTables()` on SQLite, which has one schema and rejects the name. Key the result by "table.column" as well, so a duplicate can only ever be applied once.

Rehearse any data migration against a real dump before it touches production; the suite runs on SQLite, where a single schema hides this entirely.

## Index and foreign key names must fit MySQL's 64 characters
Laravel generates "{table}_{columns}_index" / "_foreign"; on long tables with composite indexes this passes on SQLite (the suite) and fails on production MySQL mid-deploy (lindung_consultant_licenses, 18 Dec 2026, left a half-created table behind since MySQL DDL is not transactional). Give long indexes an explicit short name as the second argument. tests/Feature/MigrationIdentifierLengthTest.php guards this; keep it.
