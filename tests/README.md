# Local regression tests

Use Node 24 and Python 3. Run `python3 build.py` at the repository root. From **tests** run `npm ci` then `npm test`. The GitHub workflow runs local checks only. It never deploys.

WordPress Playground boots a temporary SQLite site using the pinned WordPress 6.5 package. The suite covers homepage gaps, embedded forms, approval, usage accounting, stale estimates, duplicate dialog copies, manual confirmation and a simulated Google queue. Provider calls use fixtures. No keys or production database are required.

The PHP fragments in this folder modify test data. Run them only through the disposable test runner. Keep this folder outside production. Update runtime-files.txt when adding or removing runtime files. See [release notes](../RELEASE.md).
