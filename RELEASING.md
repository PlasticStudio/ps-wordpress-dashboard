# Releasing

1. Set matching `Version` in `ps-dashboard.php` and `Stable tag` in `readme.txt`; add a changelog entry.
2. Test, commit, and push.
3. Publish a GitHub release tagged `vX.Y.Z` matching that version.
4. Check the **Release to WordPress.org** workflow result.

The workflow lints PHP, builds the ZIP, and deploys to WordPress.org. Drafts and prereleases are skipped.

One-time setup: WordPress.org plugin approval and repository secrets `SVN_USERNAME` and `SVN_PASSWORD`.
