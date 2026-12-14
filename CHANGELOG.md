# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## Unreleased

### Fixed

- Remove the API key from the request held by a wrapped HTTP client exception in the `getPrevious()` chain of a `ServiceException`.
- Remove the API key from the HTTP client exception passed to the logger on transport errors.
- Keep the API key out of string stack traces when the `ServiceFactory` constructor fails.

## 1.0.0

### Added

- Retrieve current and future sales product versions from the Products API (Post & Parcel Germany).
