# Role and resource permissions

This matrix assumes a verified fresh-v1 installation with both account and membership features activated and all ten tables present.

| Action | Administrator | Supervisor | Student |
|---|---|---|---|
| Provision and manage accounts | Authorized operations with password reauthentication, audit and last-admin safeguards | Own profile and password | Own profile and password |
| Create, edit, assign, archive or reactivate clubs | Authorized | Assignment provides club operations, with club administration reserved | View available clubs |
| Create or edit events | Authorized within active clubs | Assigned active clubs | Read accessible events |
| Request or cancel pending membership | Reviews within policy | Reviews assigned clubs within policy | Own applications |
| Approve or reject applications | Within active clubs and policy | Assigned active clubs within policy | View own outcome |
| Add a member directly | Authorized for a new eligible pair in an active club | — | — |
| Remove an active member | Active club, with a reason | Assigned active club, with a reason | — |
| Leave an eligible own membership | Own membership | Own membership | Own membership, including archived clubs |
| Club roster, history and aggregate CSV | Institution scope | Assigned-club scope | Own membership state. Private roster, removal reason and CSV are restricted to authorized staff |
| Private messages | Participant access | Participant access | Participant access |
| Notifications | Own records only | Own records only | Own records only |

The installer closes public registration in fresh-v1 mode. Accounts come from institution-controlled provisioning. Archive pauses new applications, approvals, additions and events, routine edits and staff removals. Students can still leave their own eligible membership or cancel a pending request. Previous relationships remain available within authorized scope. Terminal application and membership rules remain enforced. Ownership and role checks apply at the PHP route and mutation layer, including direct requests. Audit, CSRF and current session-version checks continue to apply. For source-of-truth details, see route handlers in `dashboard/`, account policy in `includes/account-lifecycle.php`, and club/membership policy in `includes/club-lifecycle.php` and `includes/membership.php`.

[Operation coverage, prerequisites and visual evidence](workflows/COVERAGE.md).
