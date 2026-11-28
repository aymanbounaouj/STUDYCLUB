# Verification

Install development tooling from the lockfiles using approved package registries. Use PHP 8.2 with dev test extensions DOM, XML, XMLWriter, tokenizer, ctype, filter and fileinfo as required by the locked tools, and Node.js 20 or later for optional browser checks. Disable install scripts and Composer plugins.

```sh
composer install --no-interaction --no-plugins --no-scripts
composer lint
composer analyse
php scripts/translation-coverage.php
npm ci --ignore-scripts
npm run test:e2e:list
```

Run `composer test:unit` when the complete release inventory is present. The draft permits focused unit checks with `vendor/bin/phpunit --configuration phpunit.xml --filter '^(?:(?!ReleaseInventoryTest::testAllCurrentRuntimeSourcesAndPreparedMigrationsAreAccountedFor).)*$'`. The excluded assertion ties to all retained RC12 release paths, including original bundled documents and logo. The assertion remains intact. The workflow limits its unit scope accordingly until complete publication assets and packing policy are available.

The portable account-form suite uses HTML emitted by PHP with no connected database. With an approved local browser binary, use `STUDYCLUB_BROWSER_ENGINE=edge npm run test:e2e -- tests/browser/account-forms.spec.js` or an approved Playwright engine. Set `STUDYCLUB_PHP` if PHP is outside PATH. The related historical suites depend on older fixture procedures and require separate adaptation and verification before use. Avoid any fixture with an unverified DB identity.

| Requirement | Verification approach |
|---|---|
| Authentication, sessions, CSRF, authorization | Pure session tests, isolated HTTPS and three-role access matrix, dedicated revocation and reauthentication regressions |
| Accounts, clubs, membership and event workflows | Pure validation and policy tests, disposable transactional integration, isolated browser journeys |
| Messages and notifications | Participant/owner access through isolated HTTP and persistence checks |
| Database integrity | Clean SQL from zero tables, product health, scoped grants, unique club names and audited history |
| Local icons and locale parity | Icon registry tests, file and hash inventory, translation coverage and layout smoke |
| Operational readiness | Approved host verification, encrypted recovery, and independent sign-off |

The full frozen RC12 historical qualification is separate from candidate checks and any future GitHub job. There is no remote CI run or public CI badge. Human acceptance and institutional verification remain separate.

## Publication export integrity and fixture isolation

Before installing dependencies, run `php scripts/publication-integrity.php` from a fresh candidate export. The derivative inventory records exact paths, byte counts and SHA-256. It checks required application files, documentation, approved local icons, notices and Git checkout attributes. The inventory excludes its own hash. The external review manifest hashes the inventory itself. `php scripts/publication-integrity.php --require-transfer-assets` also requires inventory-listed approved branding. The candidate uses the metadata-minimized copy of the approved logo. The original private RC12 inventory and its comprehensive archive assertion remain separate and unchanged.

The optional database fixture scripts take their connection only from explicit test environment variables. Run these on a new verified disposable loopback target with scoped DML grants. Set `APP_ENV=test`, `STUDYCLUB_APPROVED_ISOLATED_TARGET`, `STUDYCLUB_ISOLATED_PORT` and `STUDYCLUB_ISOLATED_DATADIR`. Supply the matching `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` and `DB_PASS` via private process configuration. Configuration is checked before connection. The fixture code verifies the actual server port, data directory, selected schema, authenticated account and grants before any fixture write. A conventional database port or an application configuration fallback is refused.

The derivative's optional membership migration preflight uses the same disposable-only target policy and performs only reads. Use `php scripts/migration-preflight.php --approved-disposable "$NEW_DATABASE"` in the full development tree after configuring the private test environment. The institution installation and four accepted SQL migration steps follow the installation guide.
