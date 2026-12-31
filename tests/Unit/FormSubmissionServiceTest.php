<?php
declare(strict_types=1);

namespace Tests\Unit;

use ksfraser\FormBuilder\Dto\FormSubmissionDto;
use ksfraser\FormBuilder\Dto\FormSubmissionValueDto;
use ksfraser\FormBuilder\Exceptions\FormBuilderException;
use ksfraser\FormBuilder\Service\FormSubmissionService;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-FB-001-003-001
 * @since 1.0.0
 */
class FormSubmissionServiceTest extends TestCase
{
    private FormSubmissionService $service;

    protected function setUp(): void
    {
        $this->service = new FormSubmissionService();
    }

    public function testCreateSubmissionSuccess(): void
    {
        $dto = $this->service->createSubmission([
            'form_id' => 1,
            'submitter_id' => 5,
            'submitter_type' => 'user',
            'submitter_name' => 'John Doe',
            'submitter_email' => 'john@example.com',
            'ip_address' => '192.168.1.1',
        ]);

        $this->assertSame(1, $dto->id);
        $this->assertSame(1, $dto->form_id);
        $this->assertSame(5, $dto->submitter_id);
        $this->assertSame('user', $dto->submitter_type);
        $this->assertSame('John Doe', $dto->submitter_name);
        $this->assertSame('john@example.com', $dto->submitter_email);
        $this->assertSame('192.168.1.1', $dto->ip_address);
        $this->assertSame('submitted', $dto->status);
        $this->assertNotNull($dto->created_at);
    }

    public function testCreateSubmissionFormIdRequired(): void
    {
        $this->expectException(FormBuilderException::class);
        $this->expectExceptionCode(400);
        $this->service->createSubmission(['form_id' => 0]);
    }

    public function testFindSubmissionById(): void
    {
        $created = $this->service->createSubmission(['form_id' => 1, 'submitter_id' => 1]);
        $found = $this->service->findSubmissionById($created->id);
        $this->assertNotNull($found);
        $this->assertSame('submitted', $found->status);
    }

    public function testFindSubmissionByIdNotFound(): void
    {
        $this->assertNull($this->service->findSubmissionById(999));
    }

    public function testSearchSubmissionsByFormId(): void
    {
        $this->service->createSubmission(['form_id' => 1, 'submitter_id' => 1]);
        $this->service->createSubmission(['form_id' => 2, 'submitter_id' => 1]);
        $this->service->createSubmission(['form_id' => 1, 'submitter_id' => 2]);

        $form1 = $this->service->searchSubmissions(['form_id' => 1]);
        $this->assertCount(2, $form1);
        $this->assertSame(1, $form1[0]->submitter_id);
        $this->assertSame(2, $form1[1]->submitter_id);
    }

    public function testSearchSubmissionsByStatus(): void
    {
        $s1 = $this->service->createSubmission(['form_id' => 1, 'submitter_id' => 1]);
        $s2 = $this->service->createSubmission(['form_id' => 1, 'submitter_id' => 2]);
        $this->service->markSubmissionProcessed($s2->id);

        $submitted = $this->service->searchSubmissions(['status' => 'submitted']);
        $this->assertCount(1, $submitted);
        $this->assertSame($s1->id, $submitted[0]->id);

        $processed = $this->service->searchSubmissions(['status' => 'processed']);
        $this->assertCount(1, $processed);
        $this->assertSame($s2->id, $processed[0]->id);
    }

    public function testAddSubmissionValue(): void
    {
        $submission = $this->service->createSubmission(['form_id' => 1, 'submitter_id' => 1]);
        $value = $this->service->addSubmissionValue($submission->id, 1, 'test value');

        $this->assertSame(1, $value->id);
        $this->assertSame($submission->id, $value->submission_id);
        $this->assertSame(1, $value->field_id);
        $this->assertSame('test value', $value->value);
    }

    public function testAddSubmissionValueWithJson(): void
    {
        $submission = $this->service->createSubmission(['form_id' => 1, 'submitter_id' => 1]);
        $value = $this->service->addSubmissionValue(
            $submission->id,
            2,
            'option1, option2',
            '["option1", "option2"]'
        );

        $this->assertSame('["option1", "option2"]', $value->value_json);
        $decoded = $value->getValueArray();
        $this->assertSame(['option1', 'option2'], $decoded);
    }

    public function testGetSubmissionValues(): void
    {
        $submission = $this->service->createSubmission(['form_id' => 1, 'submitter_id' => 1]);
        $this->service->addSubmissionValue($submission->id, 1, 'value1');
        $this->service->addSubmissionValue($submission->id, 2, 'value2');

        $values = $this->service->getSubmissionValues($submission->id);
        $this->assertCount(2, $values);
        $this->assertSame('value1', $values[0]->value);
        $this->assertSame('value2', $values[1]->value);
    }

    public function testMarkSubmissionProcessed(): void
    {
        $submission = $this->service->createSubmission(['form_id' => 1, 'submitter_id' => 1]);
        $this->assertSame('submitted', $submission->status);

        $this->service->markSubmissionProcessed($submission->id);
        $updated = $this->service->findSubmissionById($submission->id);
        $this->assertSame('processed', $updated->status);
        $this->assertNotNull($updated->processed_at);
    }

    public function testDeleteSubmissionDeletesValues(): void
    {
        $submission = $this->service->createSubmission(['form_id' => 1, 'submitter_id' => 1]);
        $this->service->addSubmissionValue($submission->id, 1, 'value1');
        $this->service->addSubmissionValue($submission->id, 2, 'value2');

        $this->service->deleteSubmission($submission->id);
        $this->assertNull($this->service->findSubmissionById($submission->id));
        $this->assertCount(0, $this->service->getSubmissionValues($submission->id));
    }

    public function testDtoToArray(): void
    {
        $dto = new FormSubmissionDto([
            'form_id' => 1,
            'submitter_id' => 5,
            'submitter_email' => 'test@test.com',
        ]);
        $arr = $dto->toArray();
        $this->assertSame(1, $arr['form_id']);
        $this->assertSame(5, $arr['submitter_id']);
        $this->assertSame('test@test.com', $arr['submitter_email']);
    }

    public function testUpdateSubmission(): void
    {
        $created = $this->service->createSubmission(['form_id' => 1, 'submitter_id' => 1]);
        $updated = $this->service->updateSubmission($created->id, ['status' => 'processed', 'submitter_email' => 'updated@test.com']);

        $this->assertSame($created->id, $updated->id);
        $this->assertSame('processed', $updated->status);
        $this->assertSame('updated@test.com', $updated->submitter_email);
    }

    public function testUpdateSubmissionNotFound(): void
    {
        $this->expectException(FormBuilderException::class);
        $this->expectExceptionCode(404);
        $this->service->updateSubmission(999, ['status' => 'processed']);
    }

    public function testFormSubmissionValueDtoGetValueArrayNull(): void
    {
        $dto = new FormSubmissionValueDto([
            'submission_id' => 1,
            'field_id' => 1,
            'value' => 'plain value',
        ]);
        $this->assertNull($dto->getValueArray());
    }

    public function testFormSubmissionValueDtoToArray(): void
    {
        $dto = new FormSubmissionValueDto([
            'submission_id' => 1,
            'field_id' => 2,
            'value' => 'test value',
            'value_json' => '["a", "b"]',
        ]);
        $arr = $dto->toArray();
        $this->assertSame(1, $arr['submission_id']);
        $this->assertSame(2, $arr['field_id']);
        $this->assertSame('test value', $arr['value']);
        $this->assertSame('["a", "b"]', $arr['value_json']);
    }

    public function testSearchSubmissionsBySubmitterId(): void
    {
        $this->service->createSubmission(['form_id' => 1, 'submitter_id' => 1]);
        $this->service->createSubmission(['form_id' => 1, 'submitter_id' => 2]);
        $this->service->createSubmission(['form_id' => 1, 'submitter_id' => 1]);

        $results = $this->service->searchSubmissions(['submitter_id' => 1]);
        $this->assertCount(2, $results);
        $this->assertSame(1, $results[0]->submitter_id);
        $this->assertSame(1, $results[1]->submitter_id);
    }
}
