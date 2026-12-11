# Business Requirement — FB-001: Form Builder Core

**File**: `BR-FB-001-form-builder-core.md`
**Module**: FB (FormBuilder)
**Status**: Draft
**Author**: KSF Development Team

## 1. Overview

The Form Builder provides framework-agnostic business logic for creating forms,
defining fields, processing submissions, and executing post-submission actions
that create or update records in other modules (FA customers, CRM leads, support
tickets, etc.).

## 2. Business Requirements

| ID | Requirement | Priority |
|----|-------------|----------|
| BR-FB-001-001 | System shall allow creation of form definitions with name, slug, type, status | High |
| BR-FB-001-002 | System shall allow definition of form fields with type, label, validation, options | High |
| BR-FB-001-003 | System shall process form submissions: validate, store, execute actions | High |
| BR-FB-001-004 | System shall support post-submission actions: create_lead, create_debtor, create_branch, create_contact, create_invoice, create_meeting, create_ticket, send_email, webhook | High |
| BR-FB-001-005 | System shall render static HTML forms for external (non-FA) sites | Medium |
| BR-FB-001-006 | Form fields may link to active module records via source_module/source_field xref | High |

## 3. Module Code

`FB` — FormBuilder

## 4. Traceability

Related FR files: `FR-FB-001-001-*` through `FR-FB-001-005-*`

## Relationships

**Use Cases:** `ksf_formbuilder/ProjectDcs/UC-FB-001-create-form.md`, `ksf_formbuilder/ProjectDcs/UC-FB-002-submit-form.md`
**Tests:** UAT-FB-001, UAT-FB-002, UT-FB-001-001-001
