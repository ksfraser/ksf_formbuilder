# Functional Requirement — FB-001-001: Form Creation

**File**: `FR-FB-001-001-form-creation.md`
**Module**: FB (FormBuilder)
**Parent BR**: BR-FB-001-form-builder-core
**Status**: Draft

## 1. Description

System shall allow creation of form definitions with a unique slug, name, type,
status, and optional description/title.

## 2. Acceptance Criteria

| ID | Criterion |
|----|-----------|
| FR-FB-001-001-001 | `FormService::createForm()` accepts name, slug, type, status data array |
| FR-FB-001-001-002 | Empty name throws `FormBuilderException` |
| FR-FB-001-001-003 | Missing slug is auto-generated from name via `slugify()` |
| FR-FB-001-001-004 | Duplicate slug throws `FormBuilderException` |
| FR-FB-001-001-005 | Created form has auto-assigned id, created_at, updated_at |
| FR-FB-001-001-006 | `findFormById()` returns form or null |
| FR-FB-001-001-007 | `findFormBySlug()` returns form or null |
| FR-FB-001-001-008 | `updateForm()` updates fields and refreshes updated_at |
| FR-FB-001-001-009 | `deleteForm()` removes form by id |
| FR-FB-001-001-010 | `searchForms()` filters by status, is_public, query |

## 3. Test Coverage

Related UT files: `UT-FB-001-001-001-*` through `UT-FB-001-001-010-*`

## Relationships

**Use Cases:** `ksf_formbuilder/ProjectDcs/UC-FB-001-create-form.md`
**Tests:** UAT-FB-001, UT-FB-001-001-001
