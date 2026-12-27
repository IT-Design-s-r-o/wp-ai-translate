# Install or update

Use the install ZIP from the release or run `python3 build.py` at the repository root. Use the ZIP in **dist**. GitHub’s automatic source archives include development files.

1. Back up the database, plugin files and configuration. Try the upgrade on a staging copy first.
2. In WordPress, open **Plugins → Add Plugin → Upload Plugin**. Select the install ZIP. For an existing installation choose **Replace current with uploaded**. Keep the existing plugin directory name.
3. Activate AIT if necessary. Verify the original language, provider, allowed targets, quotas and saved manual translations.
4. Open **Overview → Results** and run **Check without translation**. Review drafts and re-estimate work before starting. Clear page and CDN caches after publishing.

If an update interrupts activation, use WordPress recovery mode or restore the previous folder and matched database backup. Keep the hosting PHP error, file and line for diagnosis. Do not share login links, cookies or credentials.
