## Deployment Procedure

**Make release branch:**

- From `src/cms`, on the `develop` branch with a clean working tree, run
  `task release VERSION=v1.2.3`. This automates:
  - creating `release/v1.2.3` from `develop`
  - generating the SQL files for the release, if the migrations added since the last release
    require a schema change (see [docs/database.md](docs/database.md#schema-versioning)), and
    updating `.db_requirements` accordingly
  - adding the version entry to the Hosting Changelog
  - committing the result
  - testing the release on a clean install and on an upgrade from the previous version, each in
    isolated containers
- Verify that the Hosting Changelog entry is complete: add any steps `task release` could not
  detect automatically (data migrations, one-off commands, env var changes, ...) and commit
- Push changes to the release branch
- Make a PR to merge with `main`

**Make release:**

- After PR merge, make a PR to merge `main` back to `develop`
- Publish a new (pre-)release:
  - Create a release via Github and auto-generate release notes
  - Wait for the action to complete and copy link to the artifact

**Deploy release:**

- Send an email to the helpdesk:
  - asking for a deploy of the (pre-)release to the appropriate environment
  - include the link to the artifact
  - include all steps from the Hosting Changelog related to the version

