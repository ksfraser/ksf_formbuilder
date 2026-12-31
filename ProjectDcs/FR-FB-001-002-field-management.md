# Functional Requirement — FB-001-002: Field Management

**File**: `FR-FB-001-002-field-management.md`
**Module**: FB (FormBuilder)
**Parent BR**: BR-FB-001-form-builder-core
**Status**: Draft

## 1. Description

System shall allow definition of form fields with type, label, validation rules,
options, and optional links to active module records.

## 2. Acceptance Criteria

| ID | Criterion |
|----|-----------|
| FR-FB-001-002-001 | `FormFieldService::createField()` accepts field data array |
| FR-FB-001-002-002 | Empty field_name or label throws `FormBuilderException` |
| FR-FB-001-002-003 | Invalid field_type throws `FormBuilderException` |
| FR-FB-001-002-004 | `module_link` fields require source_module and source_field |
| FR-FB-001-002-005 | `findFieldById()` returns field or null |
| FR-FB-001-002-006 | `getFieldsForForm()` returns fields sorted by sort_order |
| FR-FB-001-002-007 | `searchFields()` filters by form_id, field_type, source_module, is_required |
| FR-FB-001-002-008 | `updateField()` updates fields and refreshes record |
| FR-FB-001-002-009 | `deleteField()` removes field by id |
| FR-FB-001-002-010 | `validateFieldReferences()` returns errors for missing field ids |

## 3. Test Coverage

Related UT files: `UT-FB-001-002-001-*` through `UT-FB-001-002-010-*`

## Relationships

**Use Cases:** `ksf_formbuilder/ProjectDcs/UC-FB-001-create-form.md`
**Tests:** UAT-FB-001
