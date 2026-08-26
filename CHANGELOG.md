# Changelog

All notable changes to `byjesper/laravel-custom-fields` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Changed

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
