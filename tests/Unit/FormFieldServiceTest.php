<?php
declare(strict_types=1);

namespace Tests\Unit;

use ksfraser\FormBuilder\Dto\FormFieldDto;
use ksfraser\FormBuilder\Exceptions\FormBuilderException;
use ksfraser\FormBuilder\Service\FormFieldService;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-FB-001-002-001
 * @since 1.0.0
 */
class FormFieldServiceTest extends TestCase
{
    private FormFieldService $service;

    protected function setUp(): void
    {
        $this->service = new FormFieldService();
    }

    public function testCreateFieldSuccess(): void
    {
        $dto = $this->service->createField([
            'form_id' => 1,
            'field_name' => 'email',
            'label' => 'Email Address',
            'description' => 'Enter your email address',
            'field_type' => 'email',
            'is_required' => true,
            'sort_order' => 1,
        ]);

        $this->assertSame(1, $dto->id);
        $this->assertSame(1, $dto->form_id);
        $this->assertSame('email', $dto->field_name);
        $this->assertSame('Email Address', $dto->label);
        $this->assertSame('Enter your email address', $dto->description);
        $this->assertSame('email', $dto->field_type);
        $this->assertSame(true, $dto->is_required);
        $this->assertSame(1, $dto->sort_order);
    }

    public function testCreateFieldNameRequired(): void
    {
        $this->expectException(FormBuilderException::class);
        $this->expectExceptionCode(400);
        $this->service->createField(['field_name' => '', 'label' => 'Test']);
    }

    public function testCreateFieldLabelRequired(): void
    {
        $this->expectException(FormBuilderException::class);
        $this->expectExceptionCode(400);
        $this->service->createField(['field_name' => 'test', 'label' => '']);
    }

    public function testCreateFieldInvalidType(): void
    {
        $this->expectException(FormBuilderException::class);
        $this->expectExceptionCode(400);
        $this->service->createField(['field_name' => 'test', 'label' => 'Test', 'field_type' => 'invalid_type']);
    }

    public function testCreateModuleLinkFieldRequiresSource(): void
    {
        $this->expectException(FormBuilderException::class);
        $this->expectExceptionCode(400);
        $this->service->createField([
            'field_name' => 'debtor_email',
            'label' => 'Debtor Email',
            'field_type' => 'module_link',
        ]);
    }

    public function testSearchFieldsByFormId(): void
    {
        $this->service->createField(['form_id' => 1, 'field_name' => 'field1', 'label' => 'Field 1']);
        $this->service->createField(['form_id' => 1, 'field_name' => 'field2', 'label' => 'Field 2']);
        $this->service->createField(['form_id' => 2, 'field_name' => 'field3', 'label' => 'Field 3']);

        $form1Fields = $this->service->searchFields(['form_id' => 1]);
        $this->assertCount(2, $form1Fields);
        $this->assertSame('field1', $form1Fields[0]->field_name);
        $this->assertSame('field2', $form1Fields[1]->field_name);

        $form2Fields = $this->service->searchFields(['form_id' => 2]);
        $this->assertCount(1, $form2Fields);
        $this->assertSame('field3', $form2Fields[0]->field_name);
    }

    public function testSearchFieldsByFieldType(): void
    {
        $this->service->createField(['form_id' => 1, 'field_name' => 'email_field', 'label' => 'Email', 'field_type' => 'email']);
        $this->service->createField(['form_id' => 1, 'field_name' => 'text_field', 'label' => 'Text', 'field_type' => 'text']);

        $emailFields = $this->service->searchFields(['field_type' => 'email']);
        $this->assertCount(1, $emailFields);
        $this->assertSame('email_field', $emailFields[0]->field_name);
    }

    public function testGetFieldsForForm(): void
    {
        $this->service->createField(['form_id' => 1, 'field_name' => 'field1', 'label' => 'Field 1', 'sort_order' => 2]);
        $this->service->createField(['form_id' => 1, 'field_name' => 'field2', 'label' => 'Field 2', 'sort_order' => 1]);
        $this->service->createField(['form_id' => 2, 'field_name' => 'field3', 'label' => 'Field 3', 'sort_order' => 1]);

        $fields = $this->service->getFieldsForForm(1);
        $this->assertCount(2, $fields);
        // Should be sorted by sort_order
        $this->assertSame('field2', $fields[0]->field_name);
        $this->assertSame('field1', $fields[1]->field_name);
    }

    public function testUpdateFieldSuccess(): void
    {
        $created = $this->service->createField(['form_id' => 1, 'field_name' => 'original', 'label' => 'Original']);
        $updated = $this->service->updateField($created->id, ['label' => 'Updated Label', 'field_type' => 'textarea']);

        $this->assertSame($created->id, $updated->id);
        $this->assertSame('Updated Label', $updated->label);
        $this->assertSame('textarea', $updated->field_type);
    }

    public function testUpdateFieldNotFound(): void
    {
        $this->expectException(FormBuilderException::class);
        $this->expectExceptionCode(404);
        $this->service->updateField(999, ['label' => 'x']);
    }

    public function testDeleteFieldSuccess(): void
    {
        $created = $this->service->createField(['form_id' => 1, 'field_name' => 'temp', 'label' => 'Temp']);
        $this->service->deleteField($created->id);
        $this->assertNull($this->service->findFieldById($created->id));
    }

    public function testDeleteFieldNotFound(): void
    {
        $this->expectException(FormBuilderException::class);
        $this->expectExceptionCode(404);
        $this->service->deleteField(999);
    }

    public function testDtoToArray(): void
    {
        $dto = new FormFieldDto([
            'form_id' => 1,
            'field_name' => 'test_field',
            'label' => 'Test Field',
            'field_type' => 'text',
            'is_required' => true,
        ]);
        $arr = $dto->toArray();
        $this->assertSame(1, $arr['form_id']);
        $this->assertSame('test_field', $arr['field_name']);
        $this->assertSame('Test Field', $arr['label']);
        $this->assertSame('text', $arr['field_type']);
        $this->assertSame(true, $arr['is_required']);
    }

    public function testDtoFromArray(): void
    {
        $dto = FormFieldDto::fromArray([
            'form_id' => 2,
            'field_name' => 'from_array',
            'label' => 'From Array',
        ]);
        $this->assertSame(2, $dto->form_id);
        $this->assertSame('from_array', $dto->field_name);
        $this->assertSame('From Array', $dto->label);
    }

    public function testFieldDtoGetOptionsNull(): void
    {
        $dto = new FormFieldDto([
            'field_name' => 'test_field',
            'label' => 'Test Field',
        ]);
        $this->assertNull($dto->getOptions());
    }

    public function testValidateFieldReferencesAllValid(): void
    {
        $this->service->createField(['form_id' => 1, 'field_name' => 'field1', 'label' => 'Field 1']);
        $this->service->createField(['form_id' => 1, 'field_name' => 'field2', 'label' => 'Field 2']);

        $errors = $this->service->validateFieldReferences([1, 2]);
        $this->assertEmpty($errors);
    }

    public function testValidateFieldReferencesMissing(): void
    {
        $this->service->createField(['form_id' => 1, 'field_name' => 'field1', 'label' => 'Field 1']);

        $errors = $this->service->validateFieldReferences([1, 999]);
        $this->assertArrayHasKey(999, $errors);
        $this->assertSame('Field not found', $errors[999]);
    }

    public function testSearchFieldsBySourceModule(): void
    {
        $this->service->createField(['form_id' => 1, 'field_name' => 'deb_email', 'label' => 'Debtor Email', 'source_module' => 'ksf_FA_Customer', 'source_field' => 'debtors_master.email', 'field_type' => 'module_link']);
        $this->service->createField(['form_id' => 1, 'field_name' => 'crm_name', 'label' => 'CRM Name', 'source_module' => 'ksf_FA_CRM', 'source_field' => 'crm_persons.name', 'field_type' => 'module_link']);
        $this->service->createField(['form_id' => 1, 'field_name' => 'plain_text', 'label' => 'Plain Text', 'field_type' => 'text']);

        $crmFields = $this->service->searchFields(['source_module' => 'ksf_FA_CRM']);
        $this->assertCount(1, $crmFields);
        $this->assertSame('crm_name', $crmFields[0]->field_name);
    }

    public function testSearchFieldsByIsRequired(): void
    {
        $this->service->createField(['form_id' => 1, 'field_name' => 'req_field', 'label' => 'Required', 'is_required' => true]);
        $this->service->createField(['form_id' => 1, 'field_name' => 'opt_field', 'label' => 'Optional', 'is_required' => false]);

        $required = $this->service->searchFields(['is_required' => true]);
        $this->assertCount(1, $required);
        $this->assertSame('req_field', $required[0]->field_name);

        $optional = $this->service->searchFields(['is_required' => false]);
        $this->assertCount(1, $optional);
        $this->assertSame('opt_field', $optional[0]->field_name);
    }
}
