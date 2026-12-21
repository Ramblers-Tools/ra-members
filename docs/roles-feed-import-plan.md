# Member roles from the supporter feed: draft implementation plan

Status: draft for discussion, 4 December 2026 (updated 7 December 2026)

## Purpose

Roles are now held in two tables:

- `#__ra_roles`: the list of roles a member can hold (Walk leader, Chair, ...), each published or unpublished.
- `#__ra_member_roles`: one row per role held by a member in an organisation, linked to `#__ra_roles` by `role_id`.

At present, rows in `#__ra_member_roles` are entered by hand through view Member_role. This plan describes how the
`volunteerRoles` data in the supporter feed could populate the same tables, as an optional alternative to manual input,
and lists the design decisions needed before it is built.

## The role data in the feed

Each supporter in the feed (contract 1.0.0, see `supporter-api/1.0.0/openapi.yaml`) carries an array `volunteerRoles`.
Each element is:

| Property | Type | Nullable | Example |
|---|---|---|---|
| `roleName` | string | no | `Walk Leader` |
| `startDate` | date | no | `2024-05-17` |
| `displayName` | string | yes | `Walk Leader` |
| `walkLeaderStatus` | string | yes | `Active` |
| `wellbeingWalksRole` | boolean | no | `false` |

Points to note:

- **There is no role identifier**, only the free-text `roleName`. Matching to `#__ra_roles` has to be by name.
- **There is no organisation code on the role.** The feed is retrieved for one group (one API site), so a role is
  taken to belong to that group.
- **There is no end date.** A role that has ended simply disappears from the array.
- **The full list of `roleName` values is not documented.** The test fixture contains a single role (`Walk Leader`).
  The spelling and capitalisation can differ from `#__ra_roles` (`Walk Leader` in the feed, `Walk leader` in the table).
- The supporter also has profile flags `walkLeader` and `wellbeingWalker`, stored in `#__ra_profiles`, which overlap
  with the roles.

## What the code does today

- `SupporterMapper::mapVolunteerRoles()` turns each role into a row with `member_id`, `organisation_code` (the group
  being imported), `role` (`roleName`), `role_start_date`, `display_name`, `walk_leader_status` and
  `wellbeing_walks_role`.
- `LoadHelper::syncRoles()` deletes all rows for the member and group, then inserts the mapped rows. It still targets
  `#__ra_roles`, and it only runs when that table has a `member_id` column. With the new design `#__ra_roles` has no
  such column, so **role import is currently skipped**, and it cannot damage the list of roles.
- The complete feed record, including `volunteerRoles`, is also kept in `#__ra_profiles.sourcePayload`, so roles from
  earlier imports can be reprocessed later.

## Proposed implementation

1. **Schema**
   - `#__ra_member_roles.source` now exists (default `M`): `M` for manual entry, `F` for the feed.
   - Add a nullable `feed_name` to `#__ra_roles`: the `roleName` the feed uses for that role, where it differs from the
     display name. Matching uses `feed_name` if set, otherwise `role`.
   - **Decided:** names are compared ignoring case (and surrounding spaces), so `Walk leader` and `Walk Leader` are
     the same role. This applies to every comparison of role names: matching a `roleName` to `#__ra_roles`, finding
     a member's existing feed row by its raw `role` text, and listing unmatched names in the report (one entry for
     `Walk Leader` and `walk leader`). Compare with `strcasecmp()` in PHP, or `LOWER(...) = LOWER(...)` in SQL, so
     the result does not depend on the database collation. `RoleTable::check()` and `Member_roleTable::check()`
     already compare names this way.
   - Keep `#__ra_member_roles.role` to hold the raw `roleName` from the feed, so nothing is lost when no match exists.
   - Add a unique key on (`member_id`, `organisation_code`, `role_id`, `source`) so one role is not stored twice.
2. **Setting**: add an option to com_ra_members, for example "Populate member roles from the feed: Yes/No", default No.
   When it is No, the import leaves `#__ra_member_roles` untouched.
3. **Import** (rewrite `LoadHelper::syncRoles()`)
   - Target `#__ra_member_roles`.
   - Resolve each `roleName` to a `role_id` as in step 1, ignoring case.
   - Respect `#__ra_roles.allow_multiple`: a role without it (for example Chair) may be held by only one member in
     a group, so `Member_roleTable::check()` will refuse a second holder. The import should report the conflict
     rather than stop.
   - Touch only rows with `source = 'F'` for that member and group. Manual rows are never changed by the import.
   - Insert roles that are new, update `role_start_date`, `display_name`, `walk_leader_status` and
     `wellbeing_walks_role` on roles that already exist, and deal with roles that have disappeared (decision D4).
   - Record changes with `ToolsHelper::createAuditRecord()`, as profile changes are.
4. **Unmatched role names**: list them in the import report (`#__ra_import_reports`) and in the messages shown after
   an import, so the role list can be extended (decision D1).
5. **Existing sites** (decision D9): the install SQL does not run when a component is updated, so the new tables need
   an update path.
6. **Tests and documentation**
   - Extend `tests/SupporterMapperTest.php` and the fixture with several roles, an unknown role name and a removed
     role.
   - Update `supporter-api/1.0.0/field-mapping.md`, which still says `volunteerRoles` map to `#__ra_roles`.

## Design decisions needed

| # | Decision | Options | Suggestion |
|---|---|---|---|
| D1 | A `roleName` that matches no published role | (a) skip it and report it; (b) store it with role "Other" and keep the text in `role`; (c) create a new unpublished role automatically | (b) plus a report: nothing is lost, and the role list stays under control |
| D2 | How feed names are matched to roles | (a) name only, ignoring case; (b) `feed_name` column on `#__ra_roles`; (c) separate mapping table | (b): simple, and allows several roles to be told apart. **Decided:** whichever option, case is ignored |
| D3 | Feed roles and manual roles for the same person | (a) the feed replaces manual roles; (b) both kept, marked by `source`; (c) manual input disabled while the feed is enabled | **Decided: (c)**. When `enable_json_feed` is 1, member roles cannot be added, edited, published, unpublished or deleted manually (implemented 7 December 2026) |
| D4 | A role that disappears from the feed | (a) delete the row; (b) set `state = 0`; (c) add `role_end_date` and set it | (b), or (c) if the history of roles matters |
| D5 | Which organisation a feed role belongs to | (a) the group being imported; (b) the member's home group | (a), as now. Areas may need separate handling |
| D6 | `wellbeingWalksRole = true` | (a) store the flag only; (b) also give the member the "Wellbeing Walk leader" role | Depends on what Central Office sends; confirm with real data |
| D7 | `walkLeaderStatus` other than `Active` | (a) store only; (b) treat as inactive (`state = 0`) | Needs the list of possible values |
| D8 | Should lists show unpublished member roles? | Member view and Organisation view currently show all rows | Show published only, with unpublished visible in view Member_roles |
| D9 | Update path for existing sites | (a) update SQL file (the component has no `sql/updates` folder yet); (b) code in `script.php` | (b): it can rename the old table to `#__ra_roles_old`, create both new tables, and copy the old rows across, mapping `walkLeader`, `chair` and `viewmembershipData` to Walk leader, Chair and Membership Secretary |
| D10 | Effect of roles elsewhere | Roles may later drive Joomla user groups, contacts or mailing lists (ra-setup already uses Chair and Webmaster) | Out of scope for the first version; keep the import data-only |

## Information still needed

- The full set of `roleName` values Central Office can send, and the possible values of `walkLeaderStatus`.
- Whether one person can hold the same role twice (for example with different start dates) in one group.
- Whether area-level feeds (four-character codes are groups; two-character codes are areas) carry roles.
