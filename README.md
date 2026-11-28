# STUDYCLUB

**STUDYCLUB — Created by Ayman Bounaouj**

**Ayman Bounaouj — Project Creator & Product Owner**

STUDYCLUB is a self-hosted application for managing educational clubs within one institution. It brings club assignments, events, membership applications and decisions, private communication and account administration into one application.

**Status · local publication candidate derived from RC12. Private GitHub transfer requires approval.** The interface uses the original approved brand mark, local CSS, JavaScript and semantic SVG icons.

| Role | Core responsibilities |
|---|---|
| Institution administrator | Manage accounts, clubs and supervisor assignments, review applications, archive or reactivate clubs, and make permitted membership changes. |
| Supervisor | Manage activities, applications and membership within assigned clubs. |
| Student | Find clubs and events, apply for membership, view personal decisions and leave eligible active memberships. |

All signed-in roles can use private messages, own notifications, profile and password settings. Institution identity is configured at setup. French is the default. English and Arabic are built in, with right-to-left rendering for Arabic. The UI adapts to narrow screens without a frontend build.

```mermaid
flowchart LR
  B[Browser] -->|HTTPS| A[Apache]
  A --> P[PHP entry points]
  P --> R[Session, authorization, CSRF and role policy]
  P --> D[(MariaDB, ten InnoDB tables)]
  P --> V[PHP views, translations and local assets]
```

Use Apache HTTPS with PHP 8.2 or later, PDO MySQL, mbstring and sessions, and MariaDB with InnoDB and the UCA 14 collation `uca1400_nopad_as_ci`. The documented integration rehearsal used Apache 2.4, PHP 8.5 and MariaDB 11.8. Oracle MySQL and other untested server combinations remain outside the verified scope. Back up and rehearse recovery before opening institutional access.

1. Start with a new empty MariaDB database and a scoped schema operator.
2. Apply the baseline and migrations 001, 002, 004 and 005 in order.
3. Set up narrow runtime grants and a privately managed configuration.
4. Verify the schema and provision the first administrator through the protected CLI.
5. Use the dedicated HTTPS route `/STUDYCLUB/`.

[Installation](docs/INSTALL.md) · [Architecture and ERD](docs/ARCHITECTURE.md) · [Permissions](docs/PERMISSIONS_MATRIX.md) · [Operations and recovery](docs/OPERATIONS.md) · [Testing](docs/TESTING.md) · [All documentation](docs/INDEX.md)

A fresh export can be verified with php scripts/publication-integrity.php before installing development dependencies. Developer commands include `composer lint`, `composer test:unit`, `composer analyse` and `php scripts/translation-coverage.php`. See the testing guide for the draft’s package-inventory limitation and browser fixture rules. [Local CI definition](.github/workflows/checks.yml) awaits its first authorized remote execution.

The security model uses role and resource authorization, CSRF checks, scoped grants, session revocation, and password reauthentication for sensitive administration. [Security and reporting](SECURITY.md) · [Contributing](CONTRIBUTING.md). Technical testing and manual human acceptance are separate gates. Institutional acceptance, an accessibility conformance claim, and commercial distribution approval remain open.

[Français](docs/README.fr.md) · [العربية](docs/README.ar.md) · [Third-party notices](THIRD_PARTY_NOTICES.md)

The [MIT license](LICENSE) covers the listed original application source and documentation. Bundled upstream assets and owner-approved artwork retain separate terms. [Third-party notices](THIRD_PARTY_NOTICES.md)

## Interface gallery

[View the synthetic screenshot gallery](docs/GALLERY.md).
