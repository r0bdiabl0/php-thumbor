# Changelog

## v1.2.1

### Changed

- Composer downloads no longer include tests, CI and development config files.

## v1.2.0

### Added

- Opt-in encoding of source path segments before signing, with a per-builder override.
- The `allow_unsafe` setting, which requires a signing key when disabled.
- `path()` for signed and unsafe paths without the server URL.
- `withoutDefaultFormat()` to skip the default format on one builder.
- Percentage, `center`, and `repeat` watermark positions and optional size ratios. Existing arguments still work.
- `composer test` and `composer analyse`.

### Fixed

- Blank default formats no longer add a filter. Configured formats are trimmed and lowercased.
- Horizontal and vertical flips work without resizing and with `0` or `orig` dimensions.

### Changed

- CI covers Laravel 12 on PHP 8.2–8.5 and Laravel 13 on PHP 8.3–8.5. Laravel versions before 12 are excluded by Composer. Standalone use still requires PHP `^8.2`.
- Updated development dependencies to Testbench 10/11, PHPUnit 11.5/12, and PHPStan 2.
- Contributor installs default to PHP 8.2 for dependency resolution. CI resolves dependencies on each matrix PHP version.

## v1.1.0

- Added an opt-in default output format for CDN caching.

## v1.0.0 and v1.0.1

- Initial standalone and Laravel release with signed Thumbor URLs and a fluent image transformation API.
