# Use Case — FB-002: Submit Form

@BABOK Related: UC-FB-002, BR-FB-001, FR-FB-001-003, FR-FB-001-004

**File**: `UC-FB-002-submit-form.md`
**Module**: FB (FormBuilder)
**Related FR**: FR-FB-001-003-submission-processing, FR-FB-001-004-action-execution
**Status**: Draft

## 1. Overview

| Field | Value |
|-------|-------|
| Actor | Website Visitor / System |
| Priority | High |

## 2. Preconditions

- Form exists and is active
- Form fields are defined
- Submission field values provided

## 3. Basic Flow

1. System calls `FormProcessorService::processSubmission()` with form_id, field values, submitter info
2. System validates form is active
3. System validates required fields are present
4. System creates FormSubmission record
5. System saves field values linked to submission
6. System executes configured actions in sort_order
7. System marks submission processed
8. System returns submission and action results

## 4. Alternative Flows

- **Inactive form**: System throws `FormBuilderException`
- **Missing required field**: System returns validation errors
- **Action condition not met**: Action is skipped
- **Action processor error**: Action recorded as error, other actions continue

## 5. Postconditions

- Submission record stored
- Field values stored
- Actions executed (or skipped/errored)
- Submission status is "processed"

## Relationships

**Parent:** `ksf_formbuilder/ProjectDcs/BR-FB-001-form-builder-core.md`
**Children:** _none_
**Requirements covered:** BR-FB-001, FR-FB-001-003, FR-FB-001-004
**Tests:** UAT-FB-002
