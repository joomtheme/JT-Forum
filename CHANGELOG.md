# Changelog

## [Unreleased]

### Added
- Optional JT Forum credit at the bottom of forum pages, enabled by default. Only the project name links to GitHub.

## [1.3.0] - 2026-12-16

### Added
- Quote a post or a selection with the author and source link. The editor keeps the draft and places the cursor below the quote.
- Static WebP uploads, thumbnails and gallery viewing. Uploads require a working GD WebP decoder. Animated images are excluded.
- Separate switches for PNG, JPEG, WebP, PDF and UTF-8 TXT uploads. Existing files keep their download permissions.

### Changed
- The file chooser and help list only available formats. File selection and drag-and-drop distinguish unsupported types, empty files, size and count limits.

### Fixed
- After posting or following Beginning, Latest, accepted answer or direct links, only the destination post number is highlighted. Keyboard focus remains visible.
- Joomla’s update dialog now reads the changelog from the matching release tag to avoid stale cached notes from the previous version.

## [1.2.0] - 2026-12-16

### Added
- SEF paths based on the Joomla menu, full category hierarchy and stored topic alias. Numeric links still resolve. Public category and topic pages declare canonical URLs.
- A unique category and topic alias index for MySQL and PostgreSQL, resumable migration batches and repeat-installation checks. Topic aliases are editable in frontend and administrator forms.

### Fixed
- Newly generated topic aliases use `o` and `u` for Turkish `ö` and `ü` and collapse repeated hyphens. Existing URLs are preserved.
- Topic and reply links retain the new-tab selection. The server adds `rel="noopener noreferrer"`. Other links stay in the same tab.

## [1.1.2] - 2026-12-16

### Fixed
- Preserve site-root paths and full HTTP and HTTPS links when saving or editing topics and replies. TinyMCE keeps forum destinations intact. Invalid links keep their labels. The server strips all link attributes except validated destinations.

### Changed
- Editor help explains accepted links. Reinsert addresses lost in earlier versions.
- Tests cover editor round trips and installation of the exact release package over 1.1.1 via a loopback update feed. Database schema markers advance without table changes.

## [1.1.1] - 2026-12-16

### Added
- Joomla can check for full-package updates and show bilingual release notes. The stable feed includes Joomla and PHP requirements, the full release ZIP URL and its SHA-256 digest.
- Automated checks cover direct upgrades from 1.1.0, manual upload in Atum and installation from a local test feed with data, settings and plugin state comparisons.

### Changed
- Install the full package manually once on 1.1.0 or earlier to register the update site. The MySQL and PostgreSQL schema markers advance to 1.1.1 without table changes.

## [1.1.0] - 2026-12-16

### Added
- Configure optional or required Joomla version, PHP version and hosting fields per category. Order version choices independently. An optional website field explains who can see it. All fields default to off.
- Display technical details once per topic. Validate submissions on the server, preserve drafts, retain retired choices and allow older topics to be edited. Include details in privacy exports and erase them on anonymization.
- Hide the sidebar tag list independently of topic tags, assignment and filters. The default is visible.

### Changed
- The Atum dashboard now groups topics, open reports and categories in responsive cards.
- MySQL and PostgreSQL add one nullable topic column. Direct upgrade tests include 1.0.23 and check category settings and access rules.

### Fixed
- Administrator edits now submit the original revision and restore drafts on validation errors or conflicts. Revision checks include changes to technical details.

## [1.0.23] - 2026-12-15

### Fixed
- Only top-level categories appear as cards on the forum homepage and Categories page, even when a child is featured. Child categories remain accessible through indented navigation links, their parent page and existing URLs. Permissions and per-category counts are unchanged.

## [1.0.22] - 2026-12-15

### Changed
- Site-wide Joomla Smart Search now explains which forum titles are indexed in a keyboard-accessible disclosure. Indexing and access rules are unchanged.
- Reduced mobile navigation spacing. Single-message topics omit the timeline while retaining any generated table of contents.

### Fixed
- Topic and reply edits compare the original content revision after acquiring the write lock. A conflict restores the submitted draft and warns the editor. Custom edit overrides must include the hidden revision field.

### Performance
- Count topics independently of published replies for homepage category totals. Locate later page boundaries by indexed reply ID before fetching bodies.

### Added
- Regression tests for two browser sessions, conflicting replies, mixed article and topic search results, solution links, single-message layouts and direct upgrades from 1.0.21.

## [1.0.21] - 2026-12-15

### Added
- Permission-aware guest login cards and discussion invitations, with individual controls for each invitation and the registration link.
- Real Joomla permission, browser, concurrency, SMTP, restore and scale tests. PHPStan and a Joomla coding standard audit.

### Changed
- Package and component removal now require explicit permanent deletion permission. Leave this off during upgrades and verify backups before allowing removal.
- Native Joomla login returns visitors to their original topic or category page.

### Fixed
- Removed duplicate named landmarks around topic content.
- Removed obsolete preview wording from the package description.

### Performance
- Compute reply counts and latest activity together for broad topic lists.

## [1.0.20] - 2026-12-15

### Added
- Reproducible package builder, PHP 8.3–8.5 CI, language and permission fixtures.

### Changed
- Category and paginated browser titles now include context in both languages. Compose and edit views request no indexing.
- The gallery announces position changes and leaves modified arrow keys to the browser.

### Fixed
- Upgrading from 1.0.1 preserves disabled plugins. Fresh installations still enable all five.

### Performance
- Index subscriptions by target and notification preference on both database engines. Insert queued recipients in groups of up to 250.
- Exclude the next page's preview row before loading authors, reactions and tags.

## [1.0.1]

The original review package and checksums are in [the archive](archive/1.0.1/).
