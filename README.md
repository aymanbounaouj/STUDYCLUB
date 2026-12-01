<p align="center"><img src="assets/images/logo.png" width="116" alt="Original STUDYCLUB crest"></p>

# STUDYCLUB

**STUDYCLUB — Created by Ayman Bounaouj**

**Ayman Bounaouj — Project Creator & Product Owner**

![PHP 8.2+ · Apache · MariaDB · HTML, CSS and native JavaScript](docs/badges/runtime.svg)
![French, English and Arabic RTL · Responsive · Self-hosted](docs/badges/interface.svg)
![PHPUnit · PHPStan · Playwright](docs/badges/verification.svg)
[![Scoped MIT first-party grant](docs/badges/license.svg)](LICENSE)
[![GitHub Actions workflow status](https://github.com/aymanbounaouj/STUDYCLUB/actions/workflows/checks.yml/badge.svg?branch=main)](https://github.com/aymanbounaouj/STUDYCLUB/actions/workflows/checks.yml)

STUDYCLUB gives a single educational institution one place to manage clubs, delegate supervision, record membership decisions, and coordinate activities. It runs on institution-controlled infrastructure and keeps the institution's identity configurable.

![Administrator workspace in a synthetic STUDYCLUB installation](docs/gallery/current/admin-dashboard.png)

[Interface gallery](docs/GALLERY.md) · [End-to-end walkthrough](docs/workflows/END_TO_END.md) · [Operation coverage](docs/workflows/COVERAGE.md) · [Français](docs/README.fr.md) · [العربية](docs/README.ar.md)

## What each role can do

| Role | Core responsibilities |
|---|---|
| [Institution administrator](docs/workflows/ADMINISTRATOR.md) | Provision and manage accounts, assign supervisors, manage club states, and administer membership and events. |
| [Supervisor](docs/workflows/SUPERVISOR.md) | Review membership requests, manage events, and review and maintain rosters in assigned clubs. |
| [Student](docs/workflows/STUDENT.md) | Explore clubs and events after signing in, submit or cancel applications, follow decisions, and leave eligible memberships. |

All three roles can participate in private messages, review their own notifications, and manage their own settings. The club CSV is a scoped aggregate export for authorized staff.

## One cross-role workflow

An administrator provisions accounts and assigns a supervisor to a club. A student submits a membership application. The assigned supervisor can approve or reject it while the club is active. Approval creates a membership and a notification in the same transaction. Rejection records a terminal outcome without creating a membership. Archive, removal and departure preserve historical state.

## Architecture and data

~~~
Browser → HTTPS / Apache → PHP routes → PDO / MariaDB
                                 ↳ PHP views, translations and local assets
~~~

PHP routes validate signed-in identity, methods, CSRF tokens, record state and resource scope before mutations. MariaDB uses ten InnoDB tables for accounts, clubs, rosters, applications, events, messages, notifications and policy/audit records. [Request flow and ERD](docs/ARCHITECTURE.md) · [Permissions](docs/PERMISSIONS_MATRIX.md)

## Security, interface and localization

The installation uses institution-scoped database grants and private configuration. Account lifecycle changes can revoke older sessions, and sensitive administrator actions require password reauthentication. Private messages are limited to their participants. PHP views render French, English and Arabic with a responsive layout and locally hosted icons. Arabic uses a right-to-left document layout. [Security and reporting](SECURITY.md) · [Interface and localization](docs/INTERFACE.md)

## Verification and reproducibility

The qualified hosted baseline passed 164 PHPUnit tests, 2,753 assertions, PHPStan, translation coverage, and the exact 189-file and 43-icon inventory check. These figures describe the December 1, 2026 workflow at commit [6b6563c](https://github.com/aymanbounaouj/STUDYCLUB/commit/6b6563cb7dcf8bb448931ea1b8602fb87c713393). [Baseline hosted run](https://github.com/aymanbounaouj/STUDYCLUB/actions/runs/46095312787/attempts/3) · [Testing methodology](docs/TESTING.md)

For a fresh installation, use Apache HTTPS, PHP 8.2 or later with PDO MySQL, mbstring and sessions, and MariaDB with InnoDB and the UCA 14 collation documented in the installation guide. Apply the baseline and migrations 001, 002, 004 and 005 to an empty approved schema, configure scoped grants, then bootstrap the first administrator through the private CLI. [Installation](docs/INSTALL.md) · [Operations and recovery](docs/OPERATIONS.md) · [Documentation index](docs/INDEX.md)

## Known limits

The repository is the presentation and distribution candidate derived from the frozen private RC12 package. The gallery uses synthetic records and browser-emulated widths. Institutional acceptance, physical-device and assistive-technology acceptance, and public visibility approval have separate gates. Oracle MySQL and unverified host combinations are outside the documented installation scope.

## License and attribution

The [scoped MIT grant](LICENSE) covers listed first-party paths. Bundled icons retain their upstream notices. The original crest, gallery captures and presentation artwork have separate terms. [Third-party notices](THIRD_PARTY_NOTICES.md)
