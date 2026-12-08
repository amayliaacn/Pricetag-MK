# PDF Download Cleanup Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Add a safe, dry-run-by-default Spark command that removes expired POP One download artifacts without racing active PDF writers/readers, and make `PrintMpdf` roll back an orphan PDF when metadata writing fails.

**Architecture:** A reusable `PdfDownloadCleanup` service owns filename validation, metadata/expiry decisions, grace periods, lock acquisition, dry-run reporting, and deletion. A thin Spark command supplies CLI options and logs the summary. `PrintPdf` and `PrintMpdf` share a per-token lock around final artifact publication and download reads; cleanup skips locked tokens.

**Tech Stack:** CodeIgniter 4, PHP 8.2+, Spark Commands, filesystem locks, isolated PHP harness fixtures.

**Spec:** Batch 4C — Implementasi Scheduled Cleanup PDF.

## Global Constraints

- Keep token expiry at 1 hour.
- Default command mode is dry-run; actual deletion requires explicit `--execute`.
- Scope is only `writable/pricetag_downloads/`.
- Do not clean `writable/pricetag_tmp/` or `writable/mpdf/`.
- Do not change renderer, layout, frontend, database, dependencies, or PHP configuration.
- Do not delete existing user-generated PDF or metadata files during testing.
- Do not enable local or production scheduling.

## Review Focus

- Active token pair must be retained: fixture test with future `expires_at`.
- Expired pair must be deleted only in execute mode: dry-run and execute tests.
- New orphan/invalid metadata must receive a grace period: young/old fixture tests.
- Cleanup must not race publication or download: shared per-token lock tests.
- Filename traversal/non-token files must remain untouched: filename allow-list test.

### Task 1: Reusable cleanup service

**Files:**
- Create: `app/Libraries/PdfDownloadCleanup.php`
- Test: isolated TEMP harness outside the repository

**Interfaces:**
- `cleanup(string $directory, bool $execute = false, int $graceSeconds = 900): array`
- Return counters for inspected, retained, candidate, deleted, failed, skipped-locked, and freed bytes.
- Use a lock file inside the target directory to serialize cleanup runs, plus a per-token lock file shared with controller read/write paths.

- [ ] Implement token filename allow-list for exactly 32 lowercase hexadecimal characters with `.pdf`/`.json` suffixes.
- [ ] Classify valid pairs by JSON `expires_at`; retain active pairs.
- [ ] Classify orphan/invalid artifacts only when older than the grace period.
- [ ] In dry-run, report candidates without deleting.
- [ ] In execute mode, delete only validated POP One artifacts and report failures.
- [ ] Skip any token whose per-token lock cannot be acquired immediately.

### Task 2: Spark command

**Files:**
- Create: `app/Commands/CleanupPdfDownloads.php`

**Interfaces:**
- Command name: `pdf:cleanup-downloads`
- Default: dry-run.
- Explicit option: `--execute`.
- Optional option: `--grace-seconds`, default `900`.

- [ ] Add command registration using CodeIgniter Spark conventions.
- [ ] Resolve only `WRITEPATH . 'pricetag_downloads/'`.
- [ ] Log inspected, retained, deleted, failed, skipped, and freed-byte totals.
- [ ] Refuse execution if the target path is not the expected downloads directory.

### Task 3: Shared controller locking and rollback

**Files:**
- Modify: `app/Controllers/PrintPdf.php`
- Modify: `app/Controllers/PrintMpdf.php`
- Modify or reuse: `app/Libraries/PdfDownloadCleanup.php`

- [ ] Keep expiry at `time() + 3600`.
- [ ] Acquire the token lock before publishing the PDF/JSON pair and release it after publication.
- [ ] Acquire the same token lock while reading metadata and PDF for download.
- [ ] Make `PrintMpdf` unlink the PDF if JSON writing fails, matching `PrintPdf`.
- [ ] Do not invoke cleanup from either print request.

### Task 4: Isolated lifecycle testing

**Files:**
- Create only under `%TEMP%\pop-one-batch4c-cleanup-testing`.

- [ ] Test active pair retention.
- [ ] Test expired pair dry-run and execute deletion.
- [ ] Test old/new orphan PDF, orphan JSON, invalid metadata, and non-token files.
- [ ] Test locked/in-process artifacts are skipped.
- [ ] Test concurrent cleanup invocation and lock serialization.
- [ ] Test metadata-write failure rollback for `PrintMpdf` using an isolated fixture/stub.
- [ ] Run PHP lint and relevant regression checks without touching application artifacts.

### Task 5: Documentation and final verification

- [ ] Report dry-run and execute commands.
- [ ] Provide Linux cron and Windows Task Scheduler examples without enabling either.
- [ ] Run `git diff --check`, `git diff --stat`, and `git status --short`.
- [ ] Confirm no changes to renderer, frontend, database, configuration, or unrelated writable directories.
