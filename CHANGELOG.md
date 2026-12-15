# Changelog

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

Previous review package retained in dist/.
