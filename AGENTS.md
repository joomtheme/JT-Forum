# JT Forum engineering guide

## Scope and platform

JT Forum is Joomla! Türkiye’s GPL-2.0-or-later native forum inspired by Discourse. Preserve public URLs, extension identifiers, override paths and user content. Target Joomla 6.2.2 and subsequent supported 6.x versions on PHP 8.3–8.5. Use the existing checkout. Never patch Joomla core or test on the public demo.

## Architecture

- Keep request handling in site/admin controllers, business rules in models and reusable services, and escaped rendering in tmpl layouts. Respect existing namespaces, typed signatures, service providers and Joomla coding standards. Document new dependencies.
- Use Joomla DI, MVC factories, Form, categories, tags, Router and Web Asset Manager. Keep Content, Finder, Privacy, Task and User plugin event contracts aligned with the component. Avoid heavy frontend dependencies.
- Validate input types and bounds, check Joomla request tokens on writes and enforce ACL, account state, publication and ancestor access server-side. Repeat checks after acquiring locks. Filter rich text and escape values for their output context.
- Bind parameters or use typed database values. Keep related writes transactional and recheck subscriptions and permissions at delivery. Keep files private, validate type and size, and check access on each download. Exclude personal details and secrets from logs and fixtures.
- Preserve both fresh schemas and add matching versioned MySQL and PostgreSQL migrations. Never edit released migrations. Back up data before testing upgrades. Avoid destructive migrations and preserve administrator settings. Explicitly warn that uninstall drops tables.
- Bound queries and worker batches. Check query counts and execution plans for long threads. Invalidate discovery and caches on visibility changes. Report performance only with a reproducible workload.
- Use English code and synchronize en-GB and tr-TR keys, placeholders, JS messages, README and changelogs. Keep UTF-8. Test keyboard focus, screen readers, zoom, RTL, touch and light/dark themes against WCAG 2.2 AA. Preserve template overrides.

## Validation and release

Run `python3 tests/check.py`, `php tests/permissions.php /path/to/joomla`, then `python3 tools/build.py` from the root. Stage new source paths first. Follow CONTRIBUTING.md for checksums. Add regression cases for fixes. Exercise clean install, direct upgrade, preserved records, plugin states, restricted categories, moderation and uninstall on disposable sites. Verify Cassiopeia and Atum. Record blocked and skipped checks.

Use focused Conventional Commits on a branch. Follow Semantic Versioning unless the maintainer supplies a version. Align all seven manifests, assets, schema checks, SQL, badges, links, CI and bilingual release notes. Keep only the current tracked ZIP and SHA-256 in `dist/`. Move the previous ZIP, all its checksums and its release notes from `docs/` to `archive/<version>/` unchanged in the next release PR. Keep published tags, release assets and SQL migrations intact. Verify every nested ZIP and checksum from a clean checkout. Review the diff, open a PR and respect required reviews and checks. After merge tag the verified commit and attach the ZIP and SHA-256 to the release. Never overwrite tags or publish stable builds with critical failures or missing installation or upgrade evidence.

## Release QA

For each release, refresh the bilingual quality report and README links. Check the testing and recovery guides against the current scripts and schema. Date measurements, identify the tested build and keep older results clearly labeled.

Read docs/TESTING.md and docs/BACKUP-RESTORE.md. The default removal guard must refuse package and component removal. Never enable permanent deletion on a real site during QA. Test clean installs and direct upgrades from each archived version on both database drivers. Run the PostgreSQL fixture suite, loopback SMTP capture, Playwright and private-file recovery on disposable sites. Verify registration policy, category ACL and login return URLs after any template change. Use the scale.sql fixture and benchmark.php on dedicated jtbench databases for query changes. Keep PHPCS debt visible and investigate new findings. Require PHPStan, install and upgrade checks before tagging. Run release.yml manually from main with the numeric version only after CI passes and a new merged tag exists.
