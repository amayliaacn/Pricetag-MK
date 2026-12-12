# Kelompok 2A Validation & Notification Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Implement the approved 27-variation business validation and atomic POP One validation/warning notifications without changing renderers or unrelated workflows.

**Architecture:** Keep the existing shared JSON request validator as the structural gate, then add product-aware business classification/validation after product lookup and scope authorization. Return grouped structured errors, preserve the popup state, and render only after all rejection checks pass.

**Tech Stack:** PHP, CodeIgniter 4, existing JavaScript popup, PHPUnit, existing HTTP/browser test tooling.

**Spec:** `docs/superpowers/specs/2026-12-11-kelompok-2a-validasi-notifikasi-pop-one.md`

## Global Constraints

- Do not change renderer, layout, font, background, database schema/data, route, dependency, token mechanism, scheduled cleanup, or non-print FormData workflows.
- Preserve Kelompok 1 request integrity, authorization scope, product order, qty, All Varian, Vegetable Tanggung pairing, and atomic rejection.
- Do not change database values automatically when calculating a print price.
- Keep VAL-01, VAL-02, and VAL-03 behavior as explicit validation outcomes; do not add Vegetable discount calculation.
- Do not create arbitrary business limits; reject only unsafe/non-integer values according to existing type constraints.

## Review Focus

- A5 Diskon Only must remain the only Diskon Only variation; test Segitiga and A4 rejection.
- Vegetable with percentage discount must be rejected before rendering, not converted into a computed promo.
- Product-dependent All Varian/allocation and pairing checks must run only after lookup and scope authorization; test inaccessible IDs without leaking data.
- Mixed valid/invalid batches must never invoke renderer, write PDF/metadata, or issue tokens.
- Warning confirmation must become stale after popup data changes and must not bypass backend validation.

### Task 1: Lock approved warning contract

**Files:**
- Modify: `docs/superpowers/specs/2026-12-11-kelompok-2a-validasi-notifikasi-pop-one.md`

- [x] Use HTTP 409 with `print_warning_confirmation_required`; retry uses root `warning_confirmation_token` and no separate validation endpoint.
- [x] Count `summary.valid` by product ID without blocking errors; warning-only products remain valid.
- [x] Ignore start period for A4 Turun Harga; validate optional start period for A4 Diskon, including equality with end period.

### Task 2: Add product-aware validation tests first

**Files:**
- Create or modify: `tests/unit/Controllers/PrintBusinessValidationTest.php`
- Create or modify: `tests/unit/Libraries/DiscountValidatorTest.php` only if uncovered existing behavior requires it

- [ ] Add tests for all 27 variation classifications and field requirements, using the 6/4/4/3/3/2/1/1/2/1 distribution.
- [ ] Add tests for VAL-01, VAL-02, and VAL-03.
- [ ] Add tests for null, empty, whitespace, zero, negative, decimal, overflow, promo/discount conflict, period ordering, expired period warning, and allocation. Verify Kecil Diskon Allocation ignores start period and requires valid end period.
- [ ] Add tests separating raw promo, raw discount, and effective promo; verify conflict rejection precedes calculation and Vegetable rejects percentage discount.
- [ ] Add tests proving product lookup/scope precedes product-dependent checks.
- [ ] Add tests proving mixed valid/invalid batches reject atomically and do not call renderer/publication/token collaborators.
- [ ] Run focused PHPUnit and confirm failures are attributable to missing behavior.

### Task 3: Implement a product-aware validation/classification boundary

**Files:**
- Modify: `app/Libraries/PrintRequestValidator.php` or create the smallest focused business-validator class following repository conventions
- Modify: `app/Controllers/BaseController.php` only if shared error formatting is required

- [ ] Define exact input/output types for normalized request plus authorized product rows.
- [ ] Implement classification only when required source data is present; return a specific incomplete-data result otherwise.
- [ ] Implement field rules from the specification, including template-specific required/forbidden fields.
- [ ] Reuse `DiscountValidator` and preserve existing error priority.
- [ ] Produce grouped product problems and safe summary data without exposing out-of-scope products.

### Task 4: Integrate both print controllers atomically

**Files:**
- Modify: `app/Controllers/PrintPdf.php`
- Modify: `app/Controllers/PrintMpdf.php`

- [ ] Invoke business validation only after product lookup and scope checks.
- [ ] Preserve existing renderer selection and final calculated values; reject invalid calculated values before renderer.
- [ ] Return the agreed status/code contract for business rejection and HTTP 409 `print_warning_confirmation_required` before rendering when warnings need confirmation.
- [ ] Verify a signed stateless `warning_confirmation_token` is bound to user/scope, endpoint, import, normalized payload, relevant product data, product order, qty, size, mode, All Varian, pairing, warning set, and expiry. Do not require single-use state; reject altered/expired tokens and never log token or secret.
- [ ] Ensure every rejection returns before renderer, temporary/final PDF writes, metadata, and token publication.
- [ ] Preserve order, qty, All Varian, pairing, and all existing successful paths.

### Task 5: Implement grouped frontend warning and rejection UX

**Files:**
- Modify: `app/Views/pricetag/index.php`

- [ ] Display grouped product errors with name, available PLU, template, problem, and solution.
- [ ] Display selected/valid/problem summary only when all selected products are safely identified.
- [ ] Combine empty-variant and expired-period warnings in one popup with Periksa Kembali and Tetap Cetak.
- [ ] Treat HTTP 409 warning response as non-success; only the confirmed retry may continue to PDF creation.
- [ ] Keep preview state and loading behavior intact on rejection, failure, or recheck.
- [ ] Invalidate warning confirmation when selected products, qty, order, mode, All Varian, or pairing changes.
- [ ] Keep non-print FormData behavior unchanged.

### Task 6: Regression, runtime, and static verification

- [ ] Run focused PHPUnit for validator/controller tests.
- [ ] Run full PHPUnit and PHP syntax checks.
- [ ] Run actual HTTP tests for both endpoints, including atomic filesystem/token checks.
- [ ] Run browser tests for all 27 variations, warning/recheck flows, VAL-01/02/03, and regression templates.
- [ ] Run `git diff --check` and inspect prohibited-file changes.
- [ ] Verify matrix distribution: 6 Tanggung, 4 Kecil, 4 A4, 3 A5, 3 Segitiga, 2 Segitiga Kecil, 1 Butcher, 1 Vegetable, 2 Vegetable Tanggung, 1 Pricetag.
- [ ] Report automated, isolated, HTTP, browser, and static results separately.

## Handoff

This plan is documentation only. Implementation must not begin until the user approves the corrected specification and plan.

