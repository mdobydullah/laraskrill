# Contributing

Thanks for helping with LaraSkrill.

## Questions and Ideas

Please use [Discussions](https://github.com/mdobydullah/laraskrill/discussions). For security problems, see [SECURITY.md](SECURITY.md).

## Pull Requests

1. Fork the repo and create a branch from `main`.
2. Run the tests:

   ```bash
   composer install
   composer test
   ```

3. Add a test for your change. The tests fake all calls to Skrill with `Http::fake()`, so they run offline.
4. Keep support for all Laravel versions in `composer.json`. Don't use PHP syntax newer than 7.2.
5. Add a line to `CHANGELOG.md` under a new "Unreleased" heading.

GitHub Actions runs the tests on Laravel 11, 12 and 13 for every pull request.
