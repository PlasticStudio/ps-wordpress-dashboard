# PS Dashboard

A minimal, modular WordPress plugin that adds a **Status** page under the dashboard menu.

The Status menu, page, all panels, and issue banner are restricted to administrators who can manage options and whose email address ends with `@psdigital.co.nz` (case-insensitive). Other users cannot access the page, including via its direct URL.

The GitHub repository is `PlasticStudio/ps-wordpress-dashboard`; the WordPress.org plugin slug, installation folder, and text domain are `ps-dashboard`.

## Update / release TLDR

1. Develop and review in Git as usual. WordPress.org SVN is for finished releases.
2. Bump `Version` in `ps-dashboard.php` and `Stable tag` in `readme.txt` to the same new `X.Y.Z`; add a changelog entry. Update compatibility headers together and `Tested up to` in `readme.txt` after testing.
3. Test on WordPress, commit the release, then run `python3 scripts/build-release.py`. Install and check the resulting `dist/ps-dashboard-X.Y.Z.zip` on a test site.
4. Push the release commit. On GitHub, create a release with a new tag **`vX.Y.Z`** (for example, `v1.0.0`) targeting that exact commit, then click **Publish release**. The `v` prefix and all three version numbers are required.
5. The GitHub workflow checks the release and deploys it to WordPress.org SVN automatically. Check its result under **Actions** and complete any WordPress.org release confirmation, if enabled.
6. Verify the public download/update. Never overwrite a published version; release a higher version for fixes.

## Automatic releases: one-time setup

After WordPress.org approves the plugin and grants SVN access:

1. In this GitHub repository, open **Settings > Secrets and variables > Actions** and add repository secrets `SVN_USERNAME` and `SVN_PASSWORD`. Use your WordPress.org username and SVN-specific password.
2. Request `ps-dashboard` as the WordPress.org slug. [.github/workflows/wordpress-org-release.yml](.github/workflows/wordpress-org-release.yml) already sets `SLUG: ps-dashboard` explicitly because this Git repository has a different name. If WordPress.org assigns a different slug, update the workflow and package naming before publishing.
3. Commit and push the workflow and release files. Use the TLDR above for each release.

The workflow uses [10up's WordPress.org deploy action](https://github.com/10up/action-wordpress-plugin-deploy) to update SVN trunk and create a version tag in one commit. It deploys the contents of our validated ZIP. GitHub draft releases and prereleases are skipped; ordinary commits and tag pushes do not deploy. The release tag must be `vX.Y.Z`; the numeric part must match the plugin Version and readme Stable tag. For example, GitHub tag `v1.0.0` requires `Version: 1.0.0` and `Stable tag: 1.0.0`, and publishes SVN tag `1.0.0`. Tags such as `1.0.0`, `v1.0`, or `latest` fail validation before deployment. No local SVN installation is needed for automatic releases.

Initial WordPress.org submission/review is still manual. The workflow cannot publish until approval and SVN credentials are in place. Manual SVN instructions below are a fallback; use one publishing method per version.

## Development and packaging

Keep this repository's flat plugin layout in Git. Do not move development into SVN's `trunk/`. Runtime files are `ps-dashboard.php` and `includes/`; `readme.txt` is the public plugin directory documentation, while this README describes development. The plugin is licensed under GPL-2.0-or-later; see [LICENSE](LICENSE).

The declared support baseline is WordPress 6.0 / PHP 7.4. Verify those versions and the current stable versions before publishing. The PHP/MySQL 8.4 thresholds in `includes/config.php` are site policy checks, separate from the plugin's installation requirements.

Build tools: Git and Python 3. Manual SVN publishing also needs an SVN client and `rsync`; the GitHub workflow provides its own tooling. The builder uses `git archive` and `.gitattributes` to exclude development files. It checks release versions, compatibility/license metadata, and the changelog, and builds from a committed revision only:

```sh
python3 scripts/build-release.py          # HEAD
python3 scripts/build-release.py v1.0.0   # an existing Git tag
python3 -m zipfile -l dist/ps-dashboard-1.0.0.zip
```

The ZIP contains a single `ps-dashboard/` folder suitable for WordPress's plugin uploader. `dist/` and local SVN checkouts are ignored by Git. A Git commit or tag alone does not publish to WordPress.org.

Before release, lint the PHP files, run WordPress Plugin Check, and test activation, authorized and unauthorized access (including direct URL access), panels, and the issue notice on a WordPress test site. Check both a fresh install and an upgrade from the previous release. Add the actual WordPress.org contributor username(s) to `readme.txt` and an accurate `Tested up to` value before submission; these have not been guessed.

## First WordPress.org submission

Submit the built ZIP through [Add your plugin](https://wordpress.org/plugins/developers/add/). Address review feedback in Git and rebuild. SVN access is supplied after approval; the approved plugin slug determines the repository URL. `ps-dashboard` below is the intended slug; replace it with the approved slug if different (and align the package folder/text domain as needed).

For manual publishing after approval, create a separate checkout outside this Git repository:

```sh
svn checkout https://plugins.svn.wordpress.org/ps-dashboard/ ../ps-dashboard-svn
```

Use your case-sensitive WordPress.org username and an SVN password from your WordPress.org account settings. Let SVN prompt for the password; keep credentials out of Git and shell commands. The first public release can use the GitHub workflow or the manual steps below.

## Manual SVN fallback

Run the following from the Git project root after committing and testing the ZIP. Replace `1.0.0` with the version being released. Start with a clean SVN working copy; review or resolve existing local changes before continuing.

```sh
svn update ../ps-dashboard-svn
svn status ../ps-dashboard-svn

# Extract the tested artifact into a fresh temporary directory.
release_dir=$(mktemp -d)
python3 -m zipfile -e dist/ps-dashboard-1.0.0.zip "$release_dir"

# Preview the replacement, then apply it. Keep the trailing slashes.
rsync -av --delete --dry-run "$release_dir/ps-dashboard/" ../ps-dashboard-svn/trunk/
rsync -av --delete "$release_dir/ps-dashboard/" ../ps-dashboard-svn/trunk/

cd ../ps-dashboard-svn
svn add --force trunk
svn status
```

For each `!` (missing) entry, run `svn delete -- "trunk/path-to-removed-file"` to schedule its removal. Resolve conflicts or obstructions before continuing. This prevents removed files from remaining in published releases.

```sh
svn diff trunk
# The tag must not already exist locally or in the repository.
svn copy trunk tags/1.0.0
svn status
svn diff --summarize
svn commit trunk tags/1.0.0 -m "Release 1.0.0" --username YOUR_WORDPRESS_ORG_USERNAME
```

The main PHP file and `readme.txt` must sit directly in `trunk/` and `tags/1.0.0/`, without another `ps-dashboard/` wrapper. Keep `Stable tag: 1.0.0` in both copies. Leave old tags intact. If release confirmation is enabled for the plugin, complete it in WordPress.org before expecting the update to publish. Allow time for directory processing, then verify the plugin page, downloadable ZIP, and update from the previous version.

Back in the Git project, tag the exact commit printed by the builder (replace `RELEASE_COMMIT` below with its hash):

```sh
git tag -a v1.0.0 RELEASE_COMMIT -m "Release 1.0.0"
git push origin HEAD
git push origin v1.0.0
```

Optional directory screenshots, icons, and banners belong in SVN's top-level `assets/`, outside `trunk/` and release tags. You can keep their source files in Git under `.wordpress-org/`, which is excluded from release ZIPs; copy them to SVN `assets/`, schedule changes, review, and commit separately.

References: [WordPress.org submission and maintenance](https://developer.wordpress.org/plugins/wordpress-org/planning-submitting-and-maintaining-plugins/) and [WordPress.org SVN workflow](https://developer.wordpress.org/plugins/wordpress-org/how-to-use-subversion/).
