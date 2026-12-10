# JSON Print Payload Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Replace the active POP print form payload with validated raw JSON and normalize it into the existing controller structure without changing renderers or business rules.

**Architecture:** A shared `PrintRequestValidator` parses and validates request structure, then returns the existing maps used by `PrintPdf` and `PrintMpdf`. Product lookup, scope authorization, and template-specific business validation remain in the controllers after normalization.

**Tech Stack:** PHP, CodeIgniter 4 request APIs, PHPUnit, existing browser JavaScript.

**Spec:** `docs/superpowers/specs/2026-12-09-json-print-payload-design.md`

## Global Constraints

- Change only the active print form and the two active print controllers plus shared validation/tests.
- Do not change renderers, layout, font, database, routes, dependencies, token storage, cleanup, PHP/server configuration, or other FormData features.
- Reject the whole batch before rendering, PDF writes, metadata, or token issuance when request structure is invalid.
- Preserve existing template-specific business rules and nullable/optional database fields.

## Review Focus

- JSON parser must reject empty, malformed, array-root, and wrong content-type requests.
- Numeric fields must reject coercive values, overflow, zero, negative, decimal, and non-integer input.
- Product lookup and scope validation must occur before product-dependent All Varian/allocation checks.
- Pairing must reject incomplete, duplicate, out-of-selection, and mixed-template pairs atomically.
- Legacy FormData must receive 415 without creating a print result; old frontend display remains an unverified runtime concern.

### Task 1: Correct the approved design document

**Files:**
- Modify: `docs/superpowers/specs/2026-12-09-json-print-payload-design.md`

- [ ] Correct the JSON example count to count selected products, not POP quantity.
- [ ] State that expected count is captured from final popup state before serialization.
- [ ] Document 415/reload behavior and old-frontend notification uncertainty.
- [ ] Document capacity/resource testing and overflow constraints.
- [ ] State product-dependent validation occurs after lookup and scope validation.

### Task 2: Add shared request validator tests first

**Files:**
- Create: `tests/unit/Libraries/PrintRequestValidatorTest.php`
- Test: parser, schema, count, numeric types, duplicates, sizes, All Varian, and pairing.

- [ ] Write failing tests for valid normalization and each review-focus rejection.
- [ ] Run the focused PHPUnit test and confirm failure is caused by missing validator behavior.

### Task 3: Implement parser, validator, and normalizer

**Files:**
- Create: `app/Libraries/PrintRequestValidator.php`

- [ ] Implement strict JSON/content-type parsing and structured error results.
- [ ] Implement schema validation without global database-field requirements.
- [ ] Return normalized `tag_ids`, `qty`, `size`, `discount_mode`, `allvar`, `vegetable_pairs`, and `import_id`.
- [ ] Keep product-dependent checks available to controllers after lookup/scope validation.

### Task 4: Integrate both active controllers

**Files:**
- Modify: `app/Controllers/PrintPdf.php`
- Modify: `app/Controllers/PrintMpdf.php`

- [ ] Replace direct print `getPost()` parsing with the shared JSON parser/validator.
- [ ] Convert validator failures to the specified status/code JSON response.
- [ ] Preserve existing product lookup, scope, discount priority, renderer, storage, token, and download behavior.
- [ ] Reject missing products atomically before rendering.

### Task 5: Migrate only the print form frontend

**Files:**
- Modify: `app/Views/pricetag/index.php`

- [ ] Build JSON from final popup state, capturing expected count before serialization.
- [ ] Preserve order, qty, mode, explicit boolean All Varian, and all pairings.
- [ ] Send `application/json` and retain existing loading/error/token behavior.
- [ ] Leave all other FormData callers unchanged.

### Task 6: Verify regression and runtime behavior

- [ ] Run focused PHPUnit tests, then the full project test command.
- [ ] Run PHP syntax checks and static request-path checks.
- [ ] Run available HTTP/browser tests; distinguish unavailable runtime coverage.
- [ ] Inspect diff, verify no prohibited files changed, and verify working tree state.

