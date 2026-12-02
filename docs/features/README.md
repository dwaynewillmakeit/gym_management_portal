# Feature specifications

One file per MVP, named `<nn>-<name>.md` (e.g. `01-membership-management.md`). Create or expand a
spec when its MVP is being defined, not before. Do not finalise database schemas or business rules
that depend on an open decision in [../decisions.md](../decisions.md); list them under Known
limitations or mark them as assumptions.

## Template

```markdown
# Feature: Name

**Status:** Planned | In progress | Blocked | Complete

## User outcome
What staff can do when this is done, in one or two sentences.

## Scope
- In-scope capability

## Deferred
- Related capability explicitly left for later (and where it goes)

## Dependencies
- MVPs, decisions (O#/R#) and packages this needs

## Acceptance criteria
- [ ] Observable, testable criterion
- [ ] Permission: user without `<permission>` gets 403 for page and action
- [ ] UI uses existing Sneat Bootstrap 5 layouts and component patterns (see AGENTS.md)

## UI design
Standard CRUD: "Existing patterns". Complex workflow: link any approved design reference
(e.g. Stitch export) and note how it maps onto Sneat components.

## Implementation increments
1. Increment: migration / model / policy / permissions / component / route / menu / tests

## Verification
| Check | Result | Scope or limitation |
|---|---|---|

## Known limitations
- Open decisions or assumptions affecting this feature
```
