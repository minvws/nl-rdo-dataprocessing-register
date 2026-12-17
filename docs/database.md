# Database

## Type and version

- PostgreSQL, version 15
- Version 14 is the minimum: the `Database lint` workflow imports all SQL files into `postgres:14`.
- No extensions required, only built-in types.
- Connection settings come from the environment variables listed under **DATABASE** in
  [environment_variables.md](environment_variables.md).

## Schema versioning

- Production is not migrated with `php artisan migrate`.
- Laravel migrations are the source of truth for development and the test suite.
- Per release, `task release` exports them with `php artisan sql-generate <version>` to
  `src/cms/database/sql/<version>/` if a schema change is needed, and the hosting party applies
  those SQL files.
- [.db_requirements](../.db_requirements) names the schema version a release requires. It is set to
  the `VERSION` of the most recent release whose migrations changed the schema, so it equals the
  application version right after such a release and then lags behind it until the next one that
  changes the schema.
- Procedure: [DEPLOY_PROCEDURE.md](../DEPLOY_PROCEDURE.md). Per-release hosting steps:
  [HOSTING_CHANGELOG.md](../HOSTING_CHANGELOG.md).

## Local development

- `sail up -d` starts PostgreSQL with a named volume for its data directory.
- The schema is built with `php artisan migrate:fresh --seed`, not from the SQL files.
- A second database, `testing`, is available for the test suite. See [README.md](../README.md).

## Generating the SQL files for a release

This is automated by `task release VERSION=v1.2.3` (see [DEPLOY_PROCEDURE.md](../DEPLOY_PROCEDURE.md))
and is not a step developers run by hand. From `src/cms`, on the release branch, it runs:

1. `php artisan db:wipe` to drop all existing tables.
2. `php artisan sql-execute` to rebuild the database from the SQL files already in `database/sql/`.
3. `php artisan sql-generate <version>` to write SQL for every migration that does not have a file
   yet into `database/sql/<version>/`, and to update `.db_requirements`.

Only migrations without an existing SQL file are exported, so the version folder contains exactly the
schema changes of that release; if none of the migrations since the last release are new, no version
folder is created and `.db_requirements` is left untouched. `task release` then verifies the result on
a clean install and on an upgrade from the previous version, and commits the new files. The
instructions the hosting party receives are in [HOSTING_CHANGELOG.md](../HOSTING_CHANGELOG.md).
