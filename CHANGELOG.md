# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

- `Added` for new features.
- `Changed` for changes in existing functionality.
- `Deprecated` for soon-to-be removed features.
- `Removed` for now removed features.
- `Fixed` for any bug fixes.
- `Security` in case of vulnerabilities

## [2.2.0] - 2026.12.08

### Added

- Added `bool`, `int`, `float`, `filename`, `header` and `chars` methods.
- Added `CHARS_*` constants for the `chars` method.
- Added `$allow_traversal` parameter to the `path` method. `..` segments are removed when it is `false`.
- Added PHPUnit tests, PHPStan (level 9) and a GitHub Actions workflow.
- Added `ext-filter` requirement.
- Tested up to PHP v8.5.

### Changed

- Updated README to clarify that this package sanitizes and does not validate.

### Fixed

- Fixed `escape` method returning an empty string for invalid code unit sequences.
- Fixed `path` method not collapsing three or more consecutive slashes.
- Fixed `path` method leaving a leading slash when the path began with a backslash.

### Security

- The `path` method now removes null bytes.

## 2.1.2- 2025.06.17

### Fixed

- Fixed bug where non-string values were passed to `htmlspecialchars` in `_escapeRecursive` method.

## 2.1.1- 2024.12.23

### Added

- Tested up to PHP v8.4.

## 2.1.0 - 2024.10.31

### Added

- Added type constants for `cast` method.

### Changed

- Updated GitHub issue templates.
- Fixed depreciation notice using `array_walk_recursive` in `escape` method.

## 2.0.0 - 2023.01.26

### Added

- Added support for PHP 8.

## [1.0.0] - 2020.07.27

### Added

- Initial release.