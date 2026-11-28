# Security

Institution-managed operators control identity, database credentials, bootstrap, private state and supported HTTPS configuration. Database grants are scoped. Password hashes, account/session-version checks, authorization, CSRF controls, reauthentication and prepared queries protect request boundaries. HTML output is escaped, scripts are integrity-bound, and local icon assets use a fixed registry. Access boundaries are described in the [architecture](docs/ARCHITECTURE.md) and [permissions](docs/PERMISSIONS_MATRIX.md).

Threats include unauthorized access to other accounts and clubs, altered requests, session misuse, sensitive-path exposure, and leakage through operational evidence. Scope and verification depend on the configured host, grants, secret management, and operator review. This project makes no claim of full ASVS certification.

Use GitHub private vulnerability reporting only after the owner enables and verifies it. Before then, use the maintainer’s separately approved private channel. Describe the affected version and a redacted impact summary. Keep credentials, dumps, raw requests, institutional identifiers and sensitive reproduction details out of issues and public pull requests.

The application and operator commands compare the requested connection with an explicit, file-only database identity before connecting. They then verify the selected schema, MariaDB port and complete authenticated account before any application query or mutation. The disposable fixture policy separately requires an explicit test environment and restricted fixture grants.
