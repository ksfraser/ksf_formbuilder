# Use Case — FB-001: Create Form

@BABOK Related: UC-FB-001, BR-FB-001, FR-FB-001-001, FR-FB-001-002

**File**: `UC-FB-001-create-form.md`
**Module**: FB (FormBuilder)
**Related FR**: FR-FB-001-001-form-creation
**Status**: Draft

## 1. Overview

| Field | Value |
|-------|-------|
| Actor | Form Manager / Developer |
| Priority | High |

## 2. Preconditions

- FormService is instantiated
- Form name is non-empty

## 3. Basic Flow

1. User calls `FormService::createForm()` with name, slug, type, status
2. System validates name is non-empty
3. System auto-generates slug from name if slug is empty
4. System checks slug uniqueness against existing forms
5. System assigns id, created_at, updated_at
6. System stores form and returns FormDto

## 4. Alternative Flows

- **Empty name**: System throws `FormBuilderException`
- **Duplicate slug**: System throws `FormBuilderException`

## 5. Postconditions

- Form entity exists in system
- Form is retrievable by id and slug

## Relationships

**Parent:** `ksf_formbuilder/ProjectDcs/BR-FB-001-form-builder-core.md`
**Children:** _none_
**Requirements covered:** BR-FB-001, FR-FB-001-001, FR-FB-001-002
**Tests:** UAT-FB-001, UT-FB-001-001-001
