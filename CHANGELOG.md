# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## 1.0.0

### Added

- Retrieve current and future sales product versions from the Products API (Post & Parcel Germany).
- Keep the API key out of exceptions, including the `getPrevious()` chain of a `ServiceException`, out of the
  logger context on transport errors, and out of string stack traces when the `ServiceFactory` constructor fails.
