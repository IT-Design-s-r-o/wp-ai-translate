# Build a release

Run `python3 build.py` from this directory. The allowlist in runtime-files.txt selects plugin files for the install archive. Keep tests and directory media out of the plugin. The plugin's bundled UI images, flags, languages and license files belong in the ZIP.

See [test setup](tests/README.md), [release notes](RELEASE.md), [screenshot tour](docs/screenshots/README.md) and [installation](docs/installation.md). The workflow runs on pushes and pull requests. It has no deployment step.

Run WordPress Plugin Check in update mode on the built plugin. Test on staging with the target WordPress version and actual page builder before tagging a release. Never include production keys in test fixtures.

See the [0.4.30 release evidence](docs/releases/0.4.30/verification.txt). Run `php tests/run.php` to include the dependency-free PHP tests. The PowerShell builder uses the same file list, but ZIP metadata and compression can differ. Use the attached installation archive for checksum verification.
