---
paths:
  - 'tests/**'
---

# Tests

## Database-backed unit tests
Use the shared Laravel test case and database reset configured in Pest for Feature, Unit and Browser tests. Unit tests may exercise Eloquent and resolve actions through the container.

## Exception handling and failure paths
Test all new or modified exception handlers and failure paths. Trigger exceptions deterministically and assert expected behavior, including applicable error responses, logging, rollbacks, resource cleanup and absence of unintended side effects. Document any untestable scenarios with justification. Prioritize meaningful assertions over coverage percentages and do not alter production logic solely to increase coverage.