# Contributing

Thank you for your interest in contributing!

## Issues

Before opening an issue:

- Search existing issues to avoid duplicates.
- Review the documentation and FAQ.
- Verify the issue still occurs on the latest version.

## Pull Requests

When submitting a pull request:

- Keep changes focused and relevant.
- Describe how the change was tested.
- Update documentation when needed.

## Translations

Translations are always welcome. See the [languages directory](https://github.com/pushpasta/simple-honeypot-cf7/tree/main/languages) for available translations and contribution guidelines.

## Security

Report vulnerabilities privately through [GitHub Security Advisories](https://github.com/pushpasta/simple-honeypot-cf7/security/advisories/new) instead of a public issue. See [SECURITY.md](SECURITY.md) for the policy and secure-by-default practices.

## Development

Match the PHP, WordPress, and Contact Form 7 versions listed in the [plugin readme](../README.md#requirements) when developing and testing.

This project follows the WordPress Coding Standards, enforced through PHPCS (`phpcs.xml`). Check and fix your changes with:

- `composer install` — install development tooling.
- `composer cs` — check coding standards.
- `composer cbf` — auto-fix fixable issues.

### Tests

The PHPUnit suite runs inside the WordPress test library and requires a separate WordPress core directory, a test database, and Contact Form 7. Configure `WP_TEST_WORDPRESS_DIR`, `CF7_PLUGIN_FILE`, `WP_TEST_DB_NAME`, `WP_TEST_DB_USER`, `WP_TEST_DB_PASSWORD`, and `WP_TEST_DB_HOST`, then run `composer test`. The GitHub Actions workflow provisions WordPress, Contact Form 7, and MySQL and runs the suite across the supported baseline and current PHP/WordPress combinations.
