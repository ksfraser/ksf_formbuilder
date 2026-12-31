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

    public function testProcessSubmissionActionSkippedConditions(): void
    {
        $form = $this->formService->createForm([
            'name' => 'Conditional Form',
            'slug' => 'conditional-form',
            'status' => 'active',
        ]);
        $this->fieldService->createField([
            'form_id' => $form->id,
            'field_name' => 'email',
            'label' => 'Email',
            'field_type' => 'email',
            'is_required' => true,
        ]);
        $this->fieldService->createField([
            'form_id' => $form->id,
            'field_name' => 'opt_in',
            'label' => 'Opt In',
            'field_type' => 'checkbox',
            'is_required' => false,
        ]);

        $action = $this->actionService->createAction([
            'form_id' => $form->id,
            'action_type' => 'create_lead',
            'conditions_json' => json_encode([['field' => 'opt_in', 'operator' => 'equals', 'value' => 'yes']]),
            'is_active' => true,
        ]);

        // Register a processor that would fail if called
        $processor = new TestActionProcessor('create_lead', ['success' => true]);
        $this->processor->registerProcessor($processor);

        // opt_in is not 'yes', so conditions fail → action skipped
        $result = $this->processor->processSubmission(
            $form->id,
            ['email' => 'test@test.com', 'opt_in' => 'no'],
            ['submitter_id' => 1, 'submitter_type' => 'user', 'submitter_name' => 'Test', 'submitter_email' => 'test@test.com', 'ip_address' => '127.0.0.1']
        );

        $this->assertCount(1, $result['actions']);
        $this->assertSame('skipped', $result['actions'][0]['status']);
        $this->assertSame('conditions not met', $result['actions'][0]['reason']);
    }

    public function testProcessSubmissionActionError(): void
    {
        $form = $this->formService->createForm([
            'name' => 'Error Form',
            'slug' => 'error-form',
            'status' => 'active',
        ]);
        $this->fieldService->createField([
            'form_id' => $form->id,
            'field_name' => 'email',
            'label' => 'Email',
            'field_type' => 'email',
            'is_required' => true,
        ]);

        $action = $this->actionService->createAction([
            'form_id' => $form->id,
            'action_type' => 'create_lead',
            'is_active' => true,
        ]);

        // Register a processor that throws
        $processor = new FailingActionProcessor('create_lead');
        $this->processor->registerProcessor($processor);

        $result = $this->processor->processSubmission(
            $form->id,
            ['email' => 'test@test.com'],
            ['submitter_id' => 1, 'submitter_type' => 'user', 'submitter_name' => 'Test', 'submitter_email' => 'test@test.com', 'ip_address' => '127.0.0.1']
        );

        $this->assertCount(1, $result['actions']);
        $this->assertSame('error', $result['actions'][0]['status']);
        $this->assertSame('create_lead', $result['actions'][0]['action_type']);
    }

    public function testProcessSubmissionConditionNotEquals(): void
    {
        $form = $this->formService->createForm([
            'name' => 'Conditional Form',
            'slug' => 'conditional-form-2',
            'status' => 'active',
        ]);
        $this->fieldService->createField([
            'form_id' => $form->id,
            'field_name' => 'email',
            'label' => 'Email',
            'field_type' => 'email',
            'is_required' => true,
        ]);
        $this->fieldService->createField([
            'form_id' => $form->id,
            'field_name' => 'status',
            'label' => 'Status',
            'field_type' => 'select',
            'is_required' => false,
        ]);

        $action = $this->actionService->createAction([
            'form_id' => $form->id,
            'action_type' => 'create_lead',
            'conditions_json' => json_encode([['field' => 'status', 'operator' => 'not_equals', 'value' => 'closed']]),
            'is_active' => true,
        ]);

        $processor = new TestActionProcessor('create_lead', ['success' => true]);
        $this->processor->registerProcessor($processor);

        // status IS 'closed', so not_equals fails → action skipped
        $result = $this->processor->processSubmission(
            $form->id,
            ['email' => 'test@test.com', 'status' => 'closed'],
            ['submitter_id' => 1, 'submitter_type' => 'user', 'submitter_name' => 'Test', 'submitter_email' => 'test@test.com', 'ip_address' => '127.0.0.1']
        );

        $this->assertSame('skipped', $result['actions'][0]['status']);
    }

    public function testProcessSubmissionConditionContains(): void
    {
        $form = $this->formService->createForm([
            'name' => 'Conditional Form',
            'slug' => 'conditional-form-3',
            'status' => 'active',
        ]);
        $this->fieldService->createField([
            'form_id' => $form->id,
            'field_name' => 'email',
            'label' => 'Email',
            'field_type' => 'email',
            'is_required' => true,
        ]);
        $this->fieldService->createField([
            'form_id' => $form->id,
            'field_name' => 'notes',
            'label' => 'Notes',
            'field_type' => 'textarea',
            'is_required' => false,
        ]);

        $action = $this->actionService->createAction([
            'form_id' => $form->id,
            'action_type' => 'create_lead',
            'conditions_json' => json_encode([['field' => 'notes', 'operator' => 'contains', 'value' => 'urgent']]),
            'is_active' => true,
        ]);

        $processor = new TestActionProcessor('create_lead', ['success' => true]);
        $this->processor->registerProcessor($processor);

        // notes contains 'urgent' → action executed
        $result = $this->processor->processSubmission(
            $form->id,
            ['email' => 'test@test.com', 'notes' => 'this is urgent'],
            ['submitter_id' => 1, 'submitter_type' => 'user', 'submitter_name' => 'Test', 'submitter_email' => 'test@test.com', 'ip_address' => '127.0.0.1']
        );

        $this->assertSame('success', $result['actions'][0]['status']);
    }

    public function testProcessSubmissionConditionGreaterThan(): void
    {
        $form = $this->formService->createForm([
            'name' => 'Conditional Form',
            'slug' => 'conditional-form-4',
            'status' => 'active',
        ]);
        $this->fieldService->createField([
            'form_id' => $form->id,
            'field_name' => 'email',
            'label' => 'Email',
            'field_type' => 'email',
            'is_required' => true,
        ]);
        $this->fieldService->createField([
            'form_id' => $form->id,
            'field_name' => 'amount',
            'label' => 'Amount',
            'field_type' => 'number',
            'is_required' => false,
        ]);

        $action = $this->actionService->createAction([
            'form_id' => $form->id,
            'action_type' => 'create_lead',
            'conditions_json' => json_encode([['field' => 'amount', 'operator' => 'greater_than', 'value' => 100]]),
            'is_active' => true,
        ]);

        $processor = new TestActionProcessor('create_lead', ['success' => true]);
        $this->processor->registerProcessor($processor);

        // amount 150 > 100 → action executed
        $result = $this->processor->processSubmission(
            $form->id,
            ['email' => 'test@test.com', 'amount' => 150],
            ['submitter_id' => 1, 'submitter_type' => 'user', 'submitter_name' => 'Test', 'submitter_email' => 'test@test.com', 'ip_address' => '127.0.0.1']
        );

        $this->assertSame('success', $result['actions'][0]['status']);
    }

    public function testProcessSubmissionConditionNotContains(): void
    {
        $form = $this->formService->createForm([
            'name' => 'Conditional Form',
            'slug' => 'conditional-form-5',
            'status' => 'active',
        ]);
        $this->fieldService->createField([
            'form_id' => $form->id,
            'field_name' => 'email',
            'label' => 'Email',
            'field_type' => 'email',
            'is_required' => true,
        ]);
        $this->fieldService->createField([
            'form_id' => $form->id,
            'field_name' => 'notes',
            'label' => 'Notes',
            'field_type' => 'textarea',
            'is_required' => false,
        ]);

        $action = $this->actionService->createAction([
            'form_id' => $form->id,
            'action_type' => 'create_lead',
            'conditions_json' => json_encode([['field' => 'notes', 'operator' => 'not_contains', 'value' => 'spam']]),
            'is_active' => true,
        ]);

        $processor = new TestActionProcessor('create_lead', ['success' => true]);
        $this->processor->registerProcessor($processor);

        // notes does not contain 'spam' → action executed
        $result = $this->processor->processSubmission(
            $form->id,
            ['email' => 'test@test.com', 'notes' => 'hello world'],
            ['submitter_id' => 1, 'submitter_type' => 'user', 'submitter_name' => 'Test', 'submitter_email' => 'test@test.com', 'ip_address' => '127.0.0.1']
        );

        $this->assertSame('success', $result['actions'][0]['status']);
    }

    public function testProcessSubmissionConditionLessThan(): void
    {
        $form = $this->formService->createForm([
            'name' => 'Conditional Form',
            'slug' => 'conditional-form-6',
            'status' => 'active',
        ]);
        $this->fieldService->createField([
            'form_id' => $form->id,
            'field_name' => 'email',
            'label' => 'Email',
            'field_type' => 'email',
            'is_required' => true,
        ]);
        $this->fieldService->createField([
            'form_id' => $form->id,
            'field_name' => 'amount',
            'label' => 'Amount',
            'field_type' => 'number',
            'is_required' => false,
        ]);

        $action = $this->actionService->createAction([
            'form_id' => $form->id,
            'action_type' => 'create_lead',
            'conditions_json' => json_encode([['field' => 'amount', 'operator' => 'less_than', 'value' => 50]]),
            'is_active' => true,
        ]);

        $processor = new TestActionProcessor('create_lead', ['success' => true]);
        $this->processor->registerProcessor($processor);

        // amount 30 < 50 → action executed
        $result = $this->processor->processSubmission(
            $form->id,
            ['email' => 'test@test.com', 'amount' => 30],
            ['submitter_id' => 1, 'submitter_type' => 'user', 'submitter_name' => 'Test', 'submitter_email' => 'test@test.com', 'ip_address' => '127.0.0.1']
        );

        $this->assertSame('success', $result['actions'][0]['status']);
    }

    public function testProcessSubmissionInactiveActionSkipped(): void
    {
        $form = $this->formService->createForm([
            'name' => 'Inactive Action Form',
            'slug' => 'inactive-action',
            'status' => 'active',
        ]);
        $this->fieldService->createField([
            'form_id' => $form->id,
            'field_name' => 'email',
            'label' => 'Email',
            'field_type' => 'email',
            'is_required' => true,
        ]);

        $action = $this->actionService->createAction([
            'form_id' => $form->id,
            'action_type' => 'create_lead',
            'is_active' => false,
        ]);

        $processor = new TestActionProcessor('create_lead', ['success' => true]);
        $this->processor->registerProcessor($processor);

        $result = $this->processor->processSubmission(
            $form->id,
            ['email' => 'test@test.com'],
            ['submitter_id' => 1, 'submitter_type' => 'user', 'submitter_name' => 'Test', 'submitter_email' => 'test@test.com', 'ip_address' => '127.0.0.1']
        );

        $this->assertCount(0, $result['actions']);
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

class FailingActionProcessor implements ActionProcessorInterface
{
    private string $actionType;

    public function __construct(string $actionType)
    {
        $this->actionType = $actionType;
    }

    public function getActionType(): string
    {
        return $this->actionType;
    }

    public function process(FormActionDto $action, FormSubmissionDto $submission, array $submissionValues, array $params): array
    {
        throw new FormBuilderException('simulated failure', 500);
    }
}
