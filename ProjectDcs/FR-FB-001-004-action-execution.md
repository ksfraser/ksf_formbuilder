# Functional Requirement — FB-001-004: Action Execution

**File**: `FR-FB-001-004-action-execution.md`
**Module**: FB (FormBuilder)
**Parent BR**: BR-FB-001-form-builder-core
**Status**: Draft

## 1. Description

System shall support post-submission actions that create or update records in
other modules, executed via registered action processors.

## 2. Acceptance Criteria

| ID | Criterion |
|----|-----------|
| FR-FB-001-004-001 | Action types: create_lead, create_debtor, create_branch, create_contact, create_invoice, create_meeting, create_ticket, send_email, webhook |
| FR-FB-001-004-002 | `FormActionService::createAction()` validates action_type against validTypes() |
| FR-FB-001-004-003 | `ActionProcessorInterface::process()` receives action, submission, values, params |
| FR-FB-001-004-004 | `FormActionParamDto` maps source form field to target module field |
| FR-FB-001-004-005 | `FormFieldDto.source_module` / `source_field` provides schema xref to module records |
| FR-FB-001-004-006 | Standalone processors throw `FormBuilderException` (FA adapter provides real impl) |
| FR-FB-001-004-007 | `FormRenderer` generates static HTML form from FormDto + FormFieldDto[] |

## 3. Test Coverage

Related UT files: `UT-FB-001-004-001-*` through `UT-FB-001-004-007-*`

## Relationships

**Use Cases:** `ksf_formbuilder/ProjectDcs/UC-FB-002-submit-form.md`
**Tests:** UAT-FB-002
