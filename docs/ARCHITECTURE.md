# Architecture and data model

One institution runs a dedicated Apache and MariaDB installation with an institution-controlled administrator. PHP scripts are the endpoints. Root entry points handle public landing, login, logout and registration gating. The authenticated dashboard contains 17 PHP endpoints. Views use PHP, local CSS and one integrity-checked JavaScript file. Shared bootstrap, policy, CSRF, output escaping and data-access helpers live in `includes/`. `config/` handles environment values, feature activation, transport policy and product configuration.

## Request flow

```mermaid
sequenceDiagram
  participant B as Browser
  participant A as Apache
  participant P as PHP route
  participant D as MariaDB
  B->>A: HTTPS request
  A->>P: Allowed route
  P->>P: Bootstrap locale, session and request policy
  P->>D: Verify identity, resource scope and session version as needed
  P->>P: Validate method, CSRF and input for mutations
  P->>D: Parameterized read or authorized write
  P-->>B: Render escaped localized HTML or redirect
```

Apache denies sensitive directories and file types. The HTTPS boundary is the server's TLS state. Authentication uses password hashes, rate limits and server sessions. Permissions derive from the current account and resource context. Sensitive administrator actions require password confirmation, rotate the acting session and CSRF token, and preserve revocation and lifetime rules.

## Ten-table schema

```mermaid
erDiagram
  users o|--o{ clubs : supervises
  users ||--o{ membres : joins
  clubs ||--o{ membres : includes
  clubs o|--o{ evenements : schedules
  users ||--o{ messages : sends
  users ||--o{ messages : receives
  users o|--o{ notifications : owns
  users ||--o{ membership_applications : submits
  clubs ||--o{ membership_applications : receives
  users o|--o{ membership_applications : reviews
  users ||--o{ account_audit : acts
  users ||--o{ account_audit : targets
  users ||--o{ club_membership_audit : acts
  clubs ||--o{ club_membership_audit : records
  membres o|--o{ club_membership_audit : references
  account_policy_lock {
    tinyint id PK
  }
```

| Table | Important constraints or purpose |
|---|---|
| users | Unique email, activation flag and session version. |
| clubs | Nullable supervisor, archive timestamp, lifecycle version, indexed generated name normalization. |
| membres | Unique user/club pair. Termination timestamp preserves history. |
| evenements | Club association and date. |
| messages | Required sender and recipient. |
| notifications | User association and read state. |
| membership_applications | Unique user/club pair, four decision states, optional reviewer, indexed decision queue. |
| account_policy_lock | Fixed singleton row serializes sensitive administrator invariants. |
| account_audit | Actor/target-linked account activity. |
| club_membership_audit | Club and actor history, plus unique recorded membership termination. |

Migration 005 canonicalizes whitespace in a generated column and compares names with a case-insensitive, accent-sensitive collation. The unique index protects both creation and renaming under concurrency. Conflicting historical rows require an explicit non-destructive review. Archive and membership termination use audited state changes. Reactivation preserves earlier decisions and membership history. Bootstrap, privileges and self-hosting keep institutional control with the institution.

## Application and club states

```mermaid
stateDiagram-v2
  [*] --> Pending: student applies
  Pending --> Approved: authorized staff approves
  Pending --> Rejected: authorized staff rejects
  Pending --> Cancelled: applicant cancels
  Approved --> [*]
  Rejected --> [*]
  Cancelled --> [*]
```

Approval inserts the active membership as part of the decision transaction. Leaving or removing a member sets an end time and adds a lifecycle audit row. The prior application state remains unchanged. Archive and reactivation update the club state and lifecycle version, and each transition writes an audit row. A reactivated club retains its history.

```mermaid
stateDiagram-v2
  [*] --> Active: administrator creates club
  Active --> Archived: administrator archives
  Archived --> Active: administrator reactivates
```

## Transaction and index boundaries

| Area | Implementation boundary |
|---|---|
| Account changes | The singleton account policy row serializes administrator invariants. The transaction rechecks the acting account and target version, updates the target and records the audit. |
| Club naming and lifecycle | The unique generated normalized-name key guards concurrent create and rename. Archive, reactivation and membership-ending writes lock the club and validate current actor and resource state. |
| Applications and memberships | Unique user/club pairs prevent duplicate applications and memberships. Decisions lock pending rows. Approval inserts membership and notification within that transaction. The active-roster index starts with club and ends with membership ID. |
| Messages and notifications | Message sending locks both users in a stable order and records the message and recipient notification in one transaction. Message access follows participant scope. Notification reads and updates follow owner scope. |
| Deployment | The baseline and ordered migrations build a ten-table MariaDB schema. The runtime account uses narrower grants than the schema operator. The application checks target binding before connecting and verifies the connected identity. |

[Source and screenshot coverage](workflows/COVERAGE.md) · [Permissions](PERMISSIONS_MATRIX.md) · [Deployment and recovery](OPERATIONS.md)
