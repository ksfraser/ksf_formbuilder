<?php
declare(strict_types=1);

namespace Tests\Unit;

use ksfraser\FormBuilder\Dto\FormActionDto;
use ksfraser\FormBuilder\Dto\FormSubmissionDto;
use ksfraser\FormBuilder\Exceptions\FormBuilderException;
use ksfraser\FormBuilder\Service\ActionProcessorInterface;
use ksfraser\FormBuilder\Service\FormActionParamService;
use ksfraser\FormBuilder\Service\FormActionService;
use ksfraser\FormBuilder\Service\FormFieldService;
use ksfraser\FormBuilder\Service\FormProcessorService;
use ksfraser\FormBuilder\Service\FormService;
use ksfraser\FormBuilder\Service\FormSubmissionService;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-FB-001-004-001
 * @since 1.0.0
 */
class FormProcessorServiceTest extends TestCase
{
    private FormProcessorService $processor;
    private FormService $formService;
    private FormFieldService $fieldService;
    private FormSubmissionService $submissionService;
    private FormActionService $actionService;
    private FormActionParamService $actionParamService;

    protected function setUp(): void
    {
        $this->formService = new FormService();
        $this->fieldService = new FormFieldService();
        $this->submissionService = new FormSubmissionService();
        $this->actionService = new FormActionService();
        $this->actionParamService = new FormActionParamService();

        $this->processor = new FormProcessorService(
            $this->formService,
            $this->fieldService,
            $this->submissionService,
            $this->actionService,
            $this->actionParamService
        );
    }

    public function testCreateFormSuccess(): void
    {
        $dto = $this->formService->createForm([
            'name' => 'Lead Form',
            'slug' => 'lead-form',
            'status' => 'active',
        ]);

        $this->assertSame(1, $dto->id);
        $this->assertSame('Lead Form', $dto->name);
        $this->assertSame('lead-form', $dto->slug);
        $this->assertSame('active', $dto->status);
    }

    public function testCreateFormNameRequired(): void
    {
        $this->expectException(FormBuilderException::class);
        $this->expectExceptionCode(400);
        $this->formService->createForm(['name' => '', 'slug' => 'test']);
    }

    public function testProcessSubmissionFullFlow(): void
    {
        // Create form
        $form = $this->formService->createForm([
            'name' => 'Test Form',
            'slug' => 'test-form',
            'status' => 'active',
        ]);

        // Create fields
        $this->fieldService->createField([
            'form_id' => $form->id,
            'field_name' => 'email',
            'label' => 'Email',
            'field_type' => 'email',
            'is_required' => true,
        ]);
        $this->fieldService->createField([
            'form_id' => $form->id,
            'field_name' => 'name',
            'label' => 'Name',
            'field_type' => 'text',
            'is_required' => true,
        ]);

        // Create action
        $action = $this->actionService->createAction([
            'form_id' => $form->id,
            'action_type' => 'create_lead',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        // Register a mock processor
        $processor = new TestActionProcessor('create_lead', ['success' => true, 'lead_id' => 42]);
        $this->processor->registerProcessor($processor);

        // Process submission
        $result = $this->processor->processSubmission(
            $form->id,
            ['email' => 'test@example.com', 'name' => 'Test User'],
            ['submitter_id' => 1, 'submitter_type' => 'user', 'submitter_name' => 'Test User', 'submitter_email' => 'test@example.com', 'ip_address' => '127.0.0.1']
        );

        // Verify submission created
        $this->assertSame(1, $result['submission']['id']);
        $this->assertSame($form->id, $result['submission']['form_id']);
        $this->assertSame('processed', $result['submission']['status']);

        // Verify action executed
        $this->assertCount(1, $result['actions']);
        $this->assertSame('success', $result['actions'][0]['status']);
        $this->assertSame('create_lead', $result['actions'][0]['action_type']);
        $this->assertSame(42, $result['actions'][0]['lead_id']);

        // Verify submission marked processed
        $submission = $this->submissionService->findSubmissionById($result['submission']['id']);
        $this->assertSame('processed', $submission->status);
        $this->assertNotNull($submission->processed_at);

        // Verify submission values saved
        $values = $this->submissionService->getSubmissionValues($submission->id);
        $this->assertCount(2, $values);
    }

    public function testProcessSubmissionFormNotFound(): void
    {
        $this->expectException(FormBuilderException::class);
        $this->expectExceptionCode(404);
        $this->processor->processSubmission(999, ['email' => 'test@test.com'], []);
    }

    public function testProcessSubmissionInactiveForm(): void
    {
        $form = $this->formService->createForm([
            'name' => 'Inactive Form',
            'slug' => 'inactive-form',
            'status' => 'draft',
        ]);

        $this->expectException(FormBuilderException::class);
        $this->processor->processSubmission($form->id, ['email' => 'test@test.com'], []);
    }

    public function testProcessSubmissionMissingRequiredField(): void
    {
        $form = $this->formService->createForm([
            'name' => 'Required Form',
            'slug' => 'required-form',
            'status' => 'active',
        ]);
        $this->fieldService->createField([
            'form_id' => $form->id,
            'field_name' => 'email',
            'label' => 'Email',
            'field_type' => 'email',
            'is_required' => true,
        ]);

        $this->expectException(FormBuilderException::class);
        $this->expectExceptionCode(400);
        $this->processor->processSubmission($form->id, ['name' => 'Test'], []);
    }

    public function testProcessSubmissionActionNotFound(): void
    {
        $form = $this->formService->createForm([
            'name' => 'No Action Form',
            'slug' => 'no-action',
            'status' => 'active',
        ]);
        $this->fieldService->createField([
            'form_id' => $form->id,
            'field_name' => 'email',
            'label' => 'Email',
            'field_type' => 'email',
            'is_required' => true,
        ]);
        // Create an action but don't register a processor for it
        $this->actionService->createAction([
            'form_id' => $form->id,
            'action_type' => 'create_lead',
            'is_active' => true,
        ]);

        $this->expectException(FormBuilderException::class);
        $this->processor->processSubmission($form->id, ['email' => 'test@test.com'], []);
    }

    public function testValidateSubmissionValid(): void
    {
        $form = $this->formService->createForm([
            'name' => 'Valid Form',
            'slug' => 'valid-form',
            'status' => 'active',
        ]);
        $this->fieldService->createField([
            'form_id' => $form->id,
            'field_name' => 'email',
            'label' => 'Email',
            'field_type' => 'email',
            'is_required' => true,
        ]);

        $result = $this->processor->validateSubmission($form->id, ['email' => 'test@test.com']);
        $this->assertTrue($result['valid']);
        $this->assertEmpty($result['errors']);
    }

    public function testValidateSubmissionMissingRequired(): void
    {
        $form = $this->formService->createForm([
            'name' => 'Required Form',
            'slug' => 'required-form',
            'status' => 'active',
        ]);
        $this->fieldService->createField([
            'form_id' => $form->id,
            'field_name' => 'email',
            'label' => 'Email',
            'field_type' => 'email',
            'is_required' => true,
        ]);

        $result = $this->processor->validateSubmission($form->id, []);
        $this->assertFalse($result['valid']);
        $this->assertArrayHasKey('email', $result['errors']);
    }

    public function testExecuteAction(): void
    {
        $form = $this->formService->createForm([
            'name' => 'Test',
            'slug' => 'test',
            'status' => 'active',
        ]);
        $submission = $this->submissionService->createSubmission([
            'form_id' => $form->id,
            'submitter_id' => 1,
        ]);
        $action = $this->actionService->createAction([
            'form_id' => $form->id,
            'action_type' => 'create_lead',
        ]);

        $processor = new TestActionProcessor('create_lead', ['success' => true, 'lead_id' => 99]);
        $this->processor->registerProcessor($processor);

        $result = $this->processor->executeAction($action, $submission, ['email' => 'test@test.com']);
        $this->assertSame(true, $result['success']);
        $this->assertSame(99, $result['lead_id']);
    }

    public function testExecuteActionNoProcessor(): void
    {
        $form = $this->formService->createForm([
            'name' => 'Test',
            'slug' => 'test',
            'status' => 'active',
        ]);
        $submission = $this->submissionService->createSubmission(['form_id' => $form->id]);
        $action = $this->actionService->createAction([
            'form_id' => $form->id,
            'action_type' => 'create_lead',
        ]);

        $this->expectException(FormBuilderException::class);
        $this->processor->executeAction($action, $submission, []);
    }
}

class TestActionProcessor implements ActionProcessorInterface
{
    private string $actionType;
    private array $result;

    public function __construct(string $actionType, array $result)
    {
        $this->actionType = $actionType;
        $this->result = $result;
    }

    public function getActionType(): string
    {
        return $this->actionType;
    }

    public function process(FormActionDto $action, FormSubmissionDto $submission, array $submissionValues, array $params): array
    {
        return $this->result;
    }
}
