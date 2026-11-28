# Changelog

All notable changes to `byjesper/laravel-custom-fields` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [3.0.0] - 2026-11-28

### Fixed

- The index no longer diverges from a model's custom field values under
  concurrent saves. The sync now locks the parent row, re-reads its stored
  values and diffs them against the active index rows, instead of diffing the
  in-memory values captured before the save. A swallowed unique violation could
  previously abort the sync's PostgreSQL transaction and silently discard it,
  and two saves could be indexed in the opposite order to their writes
  ([#21](https://github.com/byjesper/laravel-custom-fields/issues/21)).
- The observer no longer keeps a `custom_field_old_values` container binding,
  which grew by one entry per created model in long-running workers.

### Changed

- **Breaking:** `CustomFieldSyncService::syncToIndex()` now takes only the
  model: `syncToIndex($model)`. It reads the values to index from the database,
  so the `$changedFields` and `$deletedFields` arguments are gone.
- Active index rows for fields that are no longer present in the model's
  values, or whose definition has been deleted, are expired on the next sync.

- `composer test` no longer runs the unit suite twice. `test:unit` and
  `test:parallel` select exactly the same tests — the only difference is serial
  vs. 3 processes — and both were in the `test` chain, so every run (and every
  leg of the CI matrix) executed the unit suite once serially and once in
  parallel. `@test:parallel` is dropped from the chain; the script stays defined
  for running the suite in parallel on demand
  ([#4](https://github.com/byjesper/laravel-package-template/issues/4)).

## [2.0.1] - 2026-06-23

### Fixed
- Restore Pint code style after the `byjesper` vendor rename (import ordering and
  minor formatting normalised across the package; no functional change).

## [2.0.0] - 2026-06-23

### Changed
- **Breaking:** renamed vendor and namespace `yezper` → `byjesper`
  (`Yezper\LaravelCustomFields\` → `ByJesper\LaravelCustomFields\`). Update `use`
  statements and the `composer require` name accordingly.
