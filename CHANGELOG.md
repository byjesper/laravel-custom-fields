# Changelog

All notable changes to `byjesper/laravel-custom-fields` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [2.0.1] - 2026-06-23

### Fixed
- Restore Pint code style after the `byjesper` vendor rename (import ordering and
  minor formatting normalised across the package; no functional change).

## [2.0.0] - 2026-06-23

### Changed
- **Breaking:** renamed vendor and namespace `yezper` → `byjesper`
  (`Yezper\LaravelCustomFields\` → `ByJesper\LaravelCustomFields\`). Update `use`
  statements and the `composer require` name accordingly.
