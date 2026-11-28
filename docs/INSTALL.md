# Fresh installation

## Prerequisites

Use a dedicated Apache HTTPS host at `/STUDYCLUB/`, PHP 8.2 or later with PDO, pdo_mysql, mbstring and sessions, and a patched MariaDB with InnoDB, utf8mb4 and `uca1400_nopad_as_ci`. The collation appeared in MariaDB 10.10.1. Detect it on the intended server and qualify that server combination independently. The exercised integrated platform family is Apache 2.4, PHP 8.5 and MariaDB 11.8. OpenSSL and cURL are needed for relevant diagnostics. The application needs neither Node.js nor Composer at runtime.

Keep source-preparation metadata, Git, development dependencies and tests outside the served deployment tree. Limit Apache to approved web entry points and public assets. Deny other files, including dotfiles, docs, dependencies, application configuration and operator tooling. Store session files, logs, TLS keys and backups outside the served tree. Review the [Apache template](../deployment/apache-vhost.conf.example), PHP handler and filesystem ACLs. Validate Apache syntax before enabling an approved virtual host.

## Initialize a new target

Confirm the database identity and zero tables before applying any SQL. Run from the candidate directory as a dedicated schema operator. The commands assume a previously prepared empty database and an operator-owned, restricted MariaDB client option file.

```sh
mariadb --defaults-extra-file="$OPERATOR_OPTIONS" "$NEW_DATABASE" < deployment/schema.sql
mariadb --defaults-extra-file="$OPERATOR_OPTIONS" "$NEW_DATABASE" < migrations/001_membership_applications.sql
mariadb --defaults-extra-file="$OPERATOR_OPTIONS" "$NEW_DATABASE" < migrations/002_account_lifecycle.sql
mariadb --defaults-extra-file="$OPERATOR_OPTIONS" "$NEW_DATABASE" < migrations/004_club_membership_lifecycle.sql
mariadb --defaults-extra-file="$OPERATOR_OPTIONS" "$NEW_DATABASE" < migrations/005_unique_club_names.sql
```

DDL commits independently. Step 003 was a private preview phase. Use a different empty target after an installation failure and retain the failed target for private diagnosis. Use [table-scoped runtime grants](../deployment/database-grants.sql.example) with the actual application host and generated private credentials. No global or DDL privileges belong in the runtime account.

Configure the app locally using [example keys](../.env.example). Supply the institution name, database settings, a generated rate-limiting secret and the timezone. For the connection, use an explicit TCP hostname or address and port. In the private installation file, record the operator-approved identity with the four DB_APPROVED keys. Match host, port and schema to the connection settings. Set DB_APPROVED_ACCOUNT to the exact MariaDB user@host principal reported by CURRENT_USER() for the restricted runtime account. DB_PROTECTED_NAMES must be a nonempty, comma-separated list of names this installation must never open. Include any protected databases on the host. These binding values are file-only. Verify them through your private operator console and protect the file alongside the database credentials. In the new installation, run `php scripts/product-health.php "$NEW_DATABASE" --check-fresh`. Set `STUDYCLUB_EDITION=fresh-v1` after verification, repeat the health check, then provision the first administrator in a private shell.

```sh
php scripts/provision-administrator.php --approved-initial-administrator "$NEW_DATABASE" < "$RESTRICTED_BOOTSTRAP_INPUT"
```

Prepare the input privately with fields `nom`, `prenom`, `email` and `password`. Deliver credentials through the institution’s approved secure channel and retire the temporary input. A repeated bootstrap must be rejected. There are no precreated accounts or clubs. For a disposable exercise, add generated accounts and clearly synthetic clubs through the authorized administrator UI. Use a separate empty database and an isolated origin.

Confirm the TLS hostname and trust chain, denial of protected paths, session cookie flags, and three-role smoke journeys. Run a recovery rehearsal before enabling institutional access. The [operations guide](OPERATIONS.md) explains diagnostics and recovery.
