<?php
declare(strict_types=1);

namespace Tests\Unit;

use ksfraser\FormBuilder\Exceptions\FormBuilderException;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-FB-001-001-003
 * @since 1.0.0
 */
class FormBuilderExceptionTest extends TestCase
{
    public function testInvalidData(): void
    {
        $e = FormBuilderException::invalidData(['name is required', 'email is invalid']);
        $this->assertSame('Invalid data: name is required; email is invalid', $e->getMessage());
        $this->assertSame(400, $e->getCode());
    }

    public function testNotFound(): void
    {
        $e = FormBuilderException::notFound('Form', 42);
        $this->assertSame('Form not found: 42', $e->getMessage());
        $this->assertSame(404, $e->getCode());
    }

    public function testCreationFailed(): void
    {
        $e = FormBuilderException::creationFailed('db error');
        $this->assertSame('Creation failed: db error', $e->getMessage());
        $this->assertSame(500, $e->getCode());
    }

    public function testUpdateFailed(): void
    {
        $e = FormBuilderException::updateFailed('db error');
        $this->assertSame('Update failed: db error', $e->getMessage());
        $this->assertSame(500, $e->getCode());
    }

    public function testDeleteFailed(): void
    {
        $e = FormBuilderException::deleteFailed('db error');
        $this->assertSame('Delete failed: db error', $e->getMessage());
        $this->assertSame(500, $e->getCode());
    }

    public function testActionFailed(): void
    {
        $e = FormBuilderException::actionFailed('create_lead', 'no processor');
        $this->assertSame('Action create_lead failed: no processor', $e->getMessage());
        $this->assertSame(500, $e->getCode());
    }

    public function testInactiveForm(): void
    {
        $e = FormBuilderException::inactiveForm('Lead Form');
        $this->assertSame('Form "Lead Form" is not active', $e->getMessage());
        $this->assertSame(403, $e->getCode());
    }

    public function testFieldNotFound(): void
    {
        $e = FormBuilderException::fieldNotFound('email');
        $this->assertSame('Field "email" not found', $e->getMessage());
        $this->assertSame(400, $e->getCode());
    }

    public function testRequiredFieldMissing(): void
    {
        $e = FormBuilderException::requiredFieldMissing('email');
        $this->assertSame('Required field "email" is missing', $e->getMessage());
        $this->assertSame(400, $e->getCode());
    }

    public function testInvalidFieldType(): void
    {
        $e = FormBuilderException::invalidFieldType('bogus');
        $this->assertSame('Invalid field type: bogus', $e->getMessage());
        $this->assertSame(400, $e->getCode());
    }

    public function testSourceModuleNotActive(): void
    {
        $e = FormBuilderException::sourceModuleNotActive('ksf_FA_CRM');
        $this->assertSame('Source module "ksf_FA_CRM" is not active', $e->getMessage());
        $this->assertSame(400, $e->getCode());
    }
}
