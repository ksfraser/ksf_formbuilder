# Unit Test Specification — FB-001-001-001: Form Creation Success

**File**: `UT-FB-001-001-001-form-creation-success.md`
**Module**: FB (FormBuilder)
**Parent FR**: FR-FB-001-001-form-creation
**Status**: Draft

## 1. Test Case

| Field | Value |
|-------|-------|
| Test ID | UT-FB-001-001-001 |
| Name | Form Creation Success |
| Priority | High |

## 2. Preconditions

- FormService is instantiated

## 3. Test Steps

1. Call `$service->createForm(['name' => 'Lead Capture', 'slug' => 'lead-capture', 'type' => 'lead', 'status' => 'active'])`
2. Assert returned Dto has id = 1
3. Assert returned Dto has name = 'Lead Capture'
4. Assert returned Dto has slug = 'lead-capture'
5. Assert returned Dto has status = 'active'
6. Assert created_at is not null

## 4. Expected Result

Form created successfully with auto-assigned id and timestamps.

## 5. Related Code

- `src/Service/FormService.php::createForm()`
- `src/Dto/FormDto.php`
- `tests/Unit/FormServiceTest.php::testCreateFormSuccess()`
