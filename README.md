<p align="center"><img src="assets/images/logo.png" width="112" alt="Original STUDYCLUB crest"></p>

<h1 align="center">STUDYCLUB</h1>

<p align="center"><strong>Educational Club Management Platform</strong></p>

<p align="center">Ayman Bounaouj — Project Creator &amp; Product Owner</p>

<p align="center">A self-hosted workspace for educational institutions to manage clubs, membership decisions, events and private communication.</p>

<p align="center">
  <a href="#product-showcase">Product showcase</a> ·
  <a href="docs/workflows/END_TO_END.md">Workflows</a> ·
  <a href="#engineering-evidence">Engineering evidence</a> ·
  <a href="docs/INSTALL.md">Installation</a> ·
  <a href="docs/README.fr.md">Français</a> ·
  <a href="docs/README.ar.md">العربية</a>
</p>

<p align="center">
  <img src="docs/badges/php.svg" alt="PHP 8.2+" height="24">
  <img src="docs/badges/mariadb.svg" alt="MariaDB" height="24">
  <img src="docs/badges/javascript.svg" alt="JavaScript" height="24">
  <img src="docs/badges/html5.svg" alt="HTML5" height="24">
  <img src="docs/badges/css3.svg" alt="CSS3" height="24">
  <img src="docs/badges/apache.svg" alt="Apache" height="24">
</p>

<p align="center">
  <img src="docs/badges/phpunit.svg" alt="PHPUnit" height="24">
  <img src="docs/badges/phpstan.svg" alt="PHPStan" height="24">
  <img src="docs/badges/playwright.svg" alt="Playwright" height="24">
  <a href="https://github.com/aymanbounaouj/STUDYCLUB/actions/workflows/checks.yml"><img src="https://github.com/aymanbounaouj/STUDYCLUB/actions/workflows/checks.yml/badge.svg?branch=main" alt="GitHub Actions workflow status" height="24"></a>
</p>

<p align="center">
  <img src="docs/badges/multilingual.svg" alt="Multilingual" height="24">
  <img src="docs/badges/arabic-rtl.svg" alt="Arabic RTL" height="24">
  <img src="docs/badges/responsive.svg" alt="Responsive" height="24">
  <img src="docs/badges/self-hosted.svg" alt="Self-hosted" height="24">
  <a href="LICENSE"><img src="docs/badges/license.svg" alt="MIT · scoped" height="24"></a>
</p>

<p align="center">
  <a href="docs/gallery/current/admin-workspace-populated.png"><img src="docs/gallery/current/admin-workspace-populated.png" width="880" alt="STUDYCLUB administrator dashboard with eight clubs, nine registered members, five upcoming events, two active supervisors and four pending applications"></a>
</p>

The administrator dashboard reads current activity from the institution's database. This capture uses a populated synthetic installation. [Administrator walkthrough](docs/workflows/ADMINISTRATOR.md)

## Product showcase

Institutions provision their own accounts and assign supervisors to specific clubs. Students can explore clubs, follow membership decisions, and view events after signing in. All three roles can manage personal notifications and settings and participate in private messages.

### Supervisor and student workspaces

<p align="center">
  <a href="docs/gallery/current/supervisor-dashboard.png"><img src="docs/gallery/current/supervisor-dashboard.png" width="370" alt="Supervisor dashboard with assigned clubs, roster counts and staff shortcuts"></a>
  <a href="docs/gallery/current/student-dashboard.png"><img src="docs/gallery/current/student-dashboard.png" width="370" alt="Student dashboard with personal club membership, events and application history"></a>
</p>

- **Supervisor workspace** brings assigned clubs and staff actions into one view. [Supervisor walkthrough](docs/workflows/SUPERVISOR.md)
- **Student workspace** gives students access to their own memberships, applications and club activity. [Student walkthrough](docs/workflows/STUDENT.md)

### Membership decisions and event management

<p align="center">
  <a href="docs/gallery/current/application-approve-queue.png"><img src="docs/gallery/current/application-approve-queue.png" width="370" alt="Pending membership application with approve and reject controls in the assigned supervisor queue"></a>
  <a href="docs/gallery/current/supervisor-event-edit.png"><img src="docs/gallery/current/supervisor-event-edit.png" width="370" alt="Supervisor editing an event with title, date, status and assigned-club selection"></a>
</p>

- **Application queue** lets authorized staff review a pending request in scope. [Decision sequence](docs/workflows/END_TO_END.md#3-submit-and-review-a-membership-application)
- **Event editing** lets staff schedule events in active clubs they can manage. [Event sequence](docs/workflows/END_TO_END.md#5-manage-an-event-and-view-it-as-a-student)

### Responsive layout and Arabic RTL

<p align="center">
  <a href="docs/gallery/current/supervisor-en-mobile.png"><img src="docs/gallery/current/supervisor-en-mobile.png" width="170" alt="Supervisor application queue in English at a browser-emulated mobile width"></a>
  <a href="docs/gallery/current/student-ar-event-detail.png"><img src="docs/gallery/current/student-ar-event-detail.png" width="480" alt="Arabic right-to-left student event detail with right-side navigation and a mixed-direction event title"></a>
</p>

Navigation and forms adapt to narrow screens. Arabic uses a right-to-left layout alongside the French and English interfaces. [Interface and localization](docs/INTERFACE.md) · [Full gallery](docs/GALLERY.md)

## Architecture and workflow

```mermaid
flowchart TD
    Browser -->|HTTPS| Apache
    Apache --> Routes["PHP routes and authorization"]
    Routes -->|PDO| Database[("MariaDB · 10 InnoDB tables")]
    Routes --> Views["PHP views, localization and local assets"]
```

The institution owns its configuration, accounts and database. The application checks role and resource scope, validates requests and uses CSRF protection for mutations. Sensitive administrator operations require password reauthentication. A private message stays within its participant pair. [Architecture and ERD](docs/ARCHITECTURE.md) · [Security model](SECURITY.md) · [Permission matrix](docs/PERMISSIONS_MATRIX.md)

```mermaid
flowchart TD
    Apply["Student applies"] --> Pending["Pending"]
    Pending --> Approved["Approved · membership recorded"]
    Pending --> Rejected["Rejected"]
    Pending --> Cancelled["Cancelled by applicant"]
```

Approval writes the membership and notification in the decision transaction. Departure or removal preserves the original decision and records a separate membership history. [Cross-role walkthrough](docs/workflows/END_TO_END.md)

## Engineering evidence

| Measure | Verified result and scope |
|---|---|
| Account roles and documented operations | 3 roles and 47 operations in the [coverage matrix](docs/workflows/COVERAGE.md). |
| Visual evidence | 110 genuine screenshots in the 300-file visual baseline, plus the populated administrator capture verified separately for this presentation update. |
| Cross-role scenarios | 8 walkthroughs covering provisioning, decisions, events, messages and lifecycle changes. |
| Database and interface assets | 10 InnoDB tables and 43 locally hosted semantic SVG icons. |
| Hosted tests | 164 PHPUnit tests and 2,753 assertions. PHPStan reported no errors on the qualified 300-file baseline. |

The original **189-file engineering baseline** at [6b6563c](https://github.com/aymanbounaouj/STUDYCLUB/commit/6b6563cb7dcf8bb448931ea1b8602fb87c713393) passed [run 46095312787, attempt 3](https://github.com/aymanbounaouj/STUDYCLUB/actions/runs/46095312787/attempts/3). The **300-file visual documentation baseline** at [cc57d0a](https://github.com/aymanbounaouj/STUDYCLUB/commit/cc57d0a7528255b731d9a8f333c67465b7f02391) passed [run 46567819023](https://github.com/aymanbounaouj/STUDYCLUB/actions/runs/46567819023). These results apply to their linked commits. [Testing methods and scope](docs/TESTING.md)

## Install and reproduce

Use Apache HTTPS, PHP 8.2 or later, and a supported MariaDB installation with InnoDB and the documented UCA 14 collation. Start with an empty approved schema, apply the ordered migrations, configure scoped grants and bootstrap the first administrator through the institution-controlled CLI. [Installation](docs/INSTALL.md) · [Operations and recovery](docs/OPERATIONS.md) · [Documentation index](docs/INDEX.md)

The desktop and mobile gallery uses synthetic data and browser-emulated viewport widths. Physical-device, assistive-technology and institutional acceptance remain separate. The frozen RC12 package is the private internal engineering baseline.

## License and creator credit

**STUDYCLUB — Created by Ayman Bounaouj**

The [scoped MIT license](LICENSE) applies to listed first-party source and documentation. The bundled Lucide icons retain their upstream terms. The crest, screenshots and badge artwork have separate terms. [Third-party notices](THIRD_PARTY_NOTICES.md)
