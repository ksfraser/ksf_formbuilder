# ksfraser/ksf-formbuilder — AGENTS_APPENDIX.md

## Status (as of 2026-11-21)

**GitHub repo**: https://github.com/ksfraser/ksf_formbuilder (pushed, main branch)

## Completed

- Standalone form builder business logic: DTOs (FormDto, FormFieldDto, FormSubmissionDto, FormSubmissionValueDto, FormActionDto, FormActionParamDto)
- Service interfaces and implementations: FormService, FormFieldService, FormSubmissionService, FormActionService, FormActionParamService
- Action processors: CreateLeadProcessor, CreateDebtorProcessor, CreateBranchProcessor, CreateContactProcessor, CreateInvoiceProcessor, CreateMeetingProcessor, CreateTicketProcessor, SendEmailProcessor, WebhookProcessor
- FormProcessorService — validates, stores submissions, executes actions
- `FormRenderer` — generates static HTML forms from FormDto + FormFieldDto[] (uses ksfraser/html)
- `ksfraser/html` added as dependency (path repository)
- `phpunit.xml` + test bootstrap
- `tests/Unit/FormRendererTest.php` (8 tests, all passing)

## Remaining (TODO)

| Item | Details |
|------|---------|
| Pre-existing test failures | `FormServiceTest.php` references non-existent DTO properties (`slug`, `name` vs `title`) — needs fixing |
| Additional unit tests | All service interfaces need test coverage |
| Webhook processor | Needs HTTP client integration (Guzzle or similar) |
| ProjectDocuments | BR/FR/UC/UT traceability files not yet created |

## Dependency

- `ksfraser/html` (^1.0) — for future HTML generation needs
