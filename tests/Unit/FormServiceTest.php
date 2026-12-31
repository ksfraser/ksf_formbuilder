<?php
declare(strict_types=1);

namespace Tests\Unit;

use ksfraser\FormBuilder\Dto\FormDto;
use ksfraser\FormBuilder\Exceptions\FormBuilderException;
use ksfraser\FormBuilder\Service\FormService;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-FB-001-001-001
 * @since 1.0.0
 */
class FormServiceTest extends TestCase
{
    private FormService $service;

    protected function setUp(): void
    {
        $this->service = new FormService();
    }

    public function testCreateFormSuccess(): void
    {
        $dto = $this->service->createForm([
            'name' => 'Lead Capture Form',
            'slug' => 'lead-capture',
            'description' => 'Capture leads from website',
            'type' => 'email',
            'status' => 'active',
        ]);

        $this->assertSame(1, $dto->id);
        $this->assertSame('Lead Capture Form', $dto->name);
        $this->assertSame('lead-capture', $dto->slug);
        $this->assertSame('active', $dto->status);
        $this->assertNotNull($dto->created_at);
    }

    public function testCreateFormAutoSlug(): void
    {
        $dto = $this->service->createForm(['name' => 'My Great Form']);
        $this->assertSame('my-great-form', $dto->slug);
    }

    public function testCreateFormNameRequired(): void
    {
        $this->expectException(FormBuilderException::class);
        $this->expectExceptionCode(400);
        $this->service->createForm(['name' => '', 'slug' => 'test']);
    }

    public function testCreateFormSlugUniqueness(): void
    {
        $this->service->createForm(['name' => 'First', 'slug' => 'unique-slug']);
        $this->expectException(FormBuilderException::class);
        $this->service->createForm(['name' => 'Second', 'slug' => 'unique-slug']);
    }

    public function testFindFormById(): void
    {
        $created = $this->service->createForm(['name' => 'Test', 'slug' => 'test']);
        $found = $this->service->findFormById($created->id);
        $this->assertNotNull($found);
        $this->assertSame('Test', $found->name);
    }

    public function testFindFormByIdNotFound(): void
    {
        $this->assertNull($this->service->findFormById(999));
    }

    public function testFindFormBySlug(): void
    {
        $this->service->createForm(['name' => 'Slug Test', 'slug' => 'slug-test']);
        $found = $this->service->findFormBySlug('slug-test');
        $this->assertNotNull($found);
        $this->assertSame('Slug Test', $found->name);
    }

    public function testSearchFormsByStatus(): void
    {
        $this->service->createForm(['name' => 'Active A', 'slug' => 'a', 'status' => 'active']);
        $this->service->createForm(['name' => 'Draft B', 'slug' => 'b', 'status' => 'draft']);

        $active = $this->service->searchForms(['status' => 'active']);
        $this->assertCount(1, $active);
        $this->assertSame('Active A', $active[0]->name);

        $drafts = $this->service->searchForms(['status' => 'draft']);
        $this->assertCount(1, $drafts);
        $this->assertSame('Draft B', $drafts[0]->name);
    }

    public function testSearchFormsByQuery(): void
    {
        $this->service->createForm(['name' => 'Spring Campaign', 'slug' => 'spring']);
        $this->service->createForm(['name' => 'Summer Campaign', 'slug' => 'summer']);

        $results = $this->service->searchForms(['query' => 'Spring']);
        $this->assertCount(1, $results);
        $this->assertSame('Spring Campaign', $results[0]->name);
    }

    public function testUpdateFormSuccess(): void
    {
        $created = $this->service->createForm(['name' => 'Original', 'slug' => 'original']);
        $updated = $this->service->updateForm($created->id, ['name' => 'Updated', 'status' => 'active']);

        $this->assertSame($created->id, $updated->id);
        $this->assertSame('Updated', $updated->name);
        $this->assertSame('active', $updated->status);
    }

    public function testUpdateFormNotFound(): void
    {
        $this->expectException(FormBuilderException::class);
        $this->expectExceptionCode(404);
        $this->service->updateForm(999, ['name' => 'x']);
    }

    public function testDeleteFormSuccess(): void
    {
        $created = $this->service->createForm(['name' => 'Delete Me', 'slug' => 'delete-me']);
        $this->service->deleteForm($created->id);
        $this->assertNull($this->service->findFormById($created->id));
    }

    public function testDeleteFormNotFound(): void
    {
        $this->expectException(FormBuilderException::class);
        $this->expectExceptionCode(404);
        $this->service->deleteForm(999);
    }

    public function testGetActiveForms(): void
    {
        $this->service->createForm(['name' => 'Active A', 'slug' => 'a', 'status' => 'active', 'is_public' => true]);
        $this->service->createForm(['name' => 'Inactive B', 'slug' => 'b', 'status' => 'inactive', 'is_public' => true]);
        $this->service->createForm(['name' => 'Private C', 'slug' => 'c', 'status' => 'active', 'is_public' => false]);

        $active = $this->service->getActiveForms();
        $this->assertCount(1, $active);
        $this->assertSame('Active A', $active[0]->name);
    }

    public function testDtoToArray(): void
    {
        $dto = new FormDto(['name' => 'Test Form', 'slug' => 'test-form', 'status' => 'active']);
        $arr = $dto->toArray();
        $this->assertSame('Test Form', $arr['name']);
        $this->assertSame('test-form', $arr['slug']);
        $this->assertSame('active', $arr['status']);
    }

    public function testDtoFromArray(): void
    {
        $dto = FormDto::fromArray(['name' => 'From Array', 'slug' => 'from-array']);
        $this->assertSame('From Array', $dto->name);
        $this->assertSame('from-array', $dto->slug);
    }

    public function testGetStandardFields(): void
    {
        $fields = $this->service->getStandardFields();
        $this->assertArrayHasKey('name', $fields);
        $this->assertArrayHasKey('email', $fields);
        $this->assertArrayHasKey('phone', $fields);
        $this->assertArrayHasKey('company', $fields);
        $this->assertArrayHasKey('subject', $fields);
        $this->assertArrayHasKey('message', $fields);
        $this->assertSame('Full Name', $fields['name']->label);
        $this->assertTrue($fields['email']->is_required);
        $this->assertSame('email', $fields['email']->field_type);
        $this->assertSame('textarea', $fields['message']->field_type);
    }

    public function testCreateContactForm(): void
    {
        $result = $this->service->createContactForm('contact-1', 'Contact Us');
        $this->assertArrayHasKey('form', $result);
        $this->assertArrayHasKey('fields', $result);
        $this->assertSame('Contact Us', $result['form']['name']);
        $this->assertSame('contact', $result['form']['type']);
        $this->assertCount(5, $result['fields']);
        $fieldNames = array_column($result['fields'], 'field_name');
        $this->assertContains('name', $fieldNames);
        $this->assertContains('email', $fieldNames);
        $this->assertContains('phone', $fieldNames);
        $this->assertContains('subject', $fieldNames);
        $this->assertContains('message', $fieldNames);
        $this->assertNotContains('company', $fieldNames);
    }

    public function testCreateLeadForm(): void
    {
        $result = $this->service->createLeadForm('lead-1', 'Lead Capture');
        $this->assertArrayHasKey('form', $result);
        $this->assertArrayHasKey('fields', $result);
        $this->assertSame('Lead Capture', $result['form']['name']);
        $this->assertSame('lead', $result['form']['type']);
        $this->assertCount(7, $result['fields']);
        $fieldNames = array_column($result['fields'], 'field_name');
        $this->assertContains('company_size', $fieldNames);
        $companySizeField = array_values(array_filter($result['fields'], fn($f) => $f['field_name'] === 'company_size'))[0];
        $this->assertSame('select', $companySizeField['field_type']);
        $options = json_decode($companySizeField['options_json'], true);
        $this->assertCount(4, $options);
    }

    public function testSlugifyEmptyNameReturnsForm(): void
    {
        $dto = $this->service->createForm(['name' => '   ', 'slug' => '']);
        $this->assertSame('form', $dto->slug);
    }
}
