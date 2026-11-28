# Operations and recovery

Use separate complete application directories and a dedicated HTTPS host and session store per installation. HTTPS uses a host-only `__Host-STUDYCLUBSESSID` cookie at `Path=/`, with Secure, HttpOnly and SameSite=Lax. Host-scoped cookies are shared across ports, so separate distinct installations by hostname or browser profile during local testing. Local HTTP development uses a different cookie scoped to `/STUDYCLUB/`. Trust the Apache TLS state. After a sensitive password confirmation, refresh forms that still carry the pre-confirmation CSRF token.

## Diagnostics

Confirm the origin and exact SQL target before running any check. Use `php scripts/product-health.php "$DATABASE" --check-fresh` and independently confirm ten InnoDB tables, the generated name column and uniqueness constraint, approved table/column grants, private path denials, certificate trust, and authenticated journeys. The inherited `scripts/deployment-check.php` probes the six base tables and selected access/transport checks. Its output leaves production readiness unverified, including full schema and grants, host controls and backup custody. Keep diagnostic reports local and redact evidence.

## Backup, upgrade and rollback

1. Schedule an approved maintenance window and quiesce writes. Record the deployment version, schema and recovery point.
2. Create a consistent logical backup with the institution’s scoped backup identity. Encrypt it immediately using institution-approved keys and verify integrity. Keep recovery material under independent approved custody.
3. Restore into a separately named empty authorized database. Compare table definitions, constraints, canonical row digests and counts, then verify the three role journeys against synthetic restoration data during rehearsal.
4. Change the application target only after verification. Preserve the previous release, private configuration, snapshot and target until recovery is accepted. Reconcile intervening legitimate writes before any cutover.
5. The RC11 to RC12 transition keeps the schema and grants. For an application-only rollback return Apache to the previous verified app directory and rerun its health and role checks. Recover the database from an approved pre-upgrade snapshot into a separate empty target when a schema rollback is needed.

For a version before migration 005, rehearse on a restored copy. Run the club-name preflight before attempting 005, and review conflicting names without deleting or merging historic clubs. Keep the pre-upgrade encrypted snapshot. A failed migration does not certify the environment safe for retries. Inspect the resulting schema and recover on a separate target when required.
