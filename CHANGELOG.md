# Changelog

All notable changes to this project are documented here. This project adheres
to [Semantic Versioning](https://semver.org/).

## [0.1.0] - 2026-06-21

Initial release.

- Zero Composer dependencies - built on the native cURL and JSON extensions.
- Full coverage of the Scout REST API: `search`, `page`, `extract`, `company`, `lists`, `products`, `site`, `jobs`, `monitors`, `chat`.
- Typed exception hierarchy (`AuthenticationException`, `RateLimitException`, `InsufficientCreditsException`, ...).
- Automatic retries with exponential backoff + jitter, honoring `Retry-After`.
- Idempotency keys on writes.
- Auto-pagination via `Generator` (`iterate()`).
