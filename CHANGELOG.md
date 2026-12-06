# Changelog

## v1.3.0 - 2026-12-07

### Fixed
- Refunds: `prepareRefund()` / `doRefund()` were sent as JSON and Skrill's refund endpoint answered `415 Unsupported Media Type`. All requests are now sent as form data.
- PHP 8.4 deprecation: `SkrillClient::__construct()` now uses an explicit nullable type.
- `SkrillRequest` no longer raises "Undefined array key" for unset fields (it returns `null`). It also supports `isset()` and `unset()`.
- Responses are trimmed and the SID is URL-encoded in `paymentRedirectUrl()`, so an unexpected Skrill response can't break the redirect header.

### Security
- TLS certificate verification is no longer disabled for calls to Skrill.
- New `SkrillIpn::isValid()` to verify the `md5sig` of IPN (status_url) posts. It always returns `false` when the secret word is empty, so a missing config can't let fake IPNs through.

### Added
- Laravel 13 support (tested on Laravel 11, 12 and 13).
- `SkrillClient::getLastResponse()` to check the HTTP status of the last Skrill call.
- `SkrillIpn::signature()`, `SkrillIpn::statusLabel()` and status constants.
- SHA-256 signature support: `SkrillIpn::isValid()` also checks `sha2sig` when Skrill sends it. Pass `true` as the third argument to reject posts without it. `SkrillIpn::sha2Signature()` builds it.
- Test suite (PHPUnit + Orchestra Testbench) and GitHub Actions CI.

### Changed
- `new SkrillClient()` without a request no longer echoes HTML; a `LogicException` is thrown when sending without a request.
- Depends on `illuminate/http` and `illuminate/support` instead of the whole `laravel/framework`.
- README is now short and links to the docs in the new demo app, [laraskrill-integration](https://github.com/mdobydullah/laraskrill-integration). The docs cover config through `config/services.php` and `.env`, payments, refunds, IPN and the current Skrill test merchants and test cards.
