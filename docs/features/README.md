# Feature specifications

One file per MVP, named `<name>.md` (e.g. `membership-management.md`; the MVP number goes in the
title). Create or expand a
spec when its MVP is being defined, not before. Do not finalise database schemas or business rules
that depend on an open decision in [../decisions.md](../decisions.md); list them under Business
rules as open, or mark them as assumptions.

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
- MVPs, decisions (C#/R#/O#) and packages this needs

## Business rules
- Confirmed rule (cite decision C#)
- Assumption / default (cite R#), easy to change
- Open (cite O#): must be resolved before the dependent increment is implemented

## UI approach
- Direct implementation | External design (per roadmap recommendation)
- Reference screens and components from ../ui-guidelines.md
- For external design: link the approved design reference and note how it maps onto Sneat
  components. Loading, empty, validation and error states covered

## Acceptance criteria
- [ ] Observable, testable criterion
- [ ] Permission: user without `<permission>` gets 403 for page and action
- [ ] UI uses existing Sneat Bootstrap 5 layouts and component patterns

## Implementation increments
1. Increment: migration / model / policy / permissions / component / route / menu / tests

## Verification
| Check | Result | Scope or limitation |
|---|---|---|

## Known limitations
- Open decisions or assumptions affecting this feature
```
