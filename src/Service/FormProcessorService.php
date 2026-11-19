<?php
declare(strict_types=1);

namespace ksfraser\FormBuilder\Service;

use ksfraser\FormBuilder\Dto\FormActionDto;
use ksfraser\FormBuilder\Dto\FormSubmissionDto;
use ksfraser\FormBuilder\Exceptions\FormBuilderException;

/**
 * FormProcessorService — processes form submissions into other module records.
 *
 * This is the core of the form builder's cross-module integration. When a
 * form is submitted, the processor:
 *   1. Validates the submission against form fields
 *   2. Stores the submission and field values
 *   3. Executes configured post-submission actions in order:
 *      - create_lead: Create a CRM lead from form data
 *      - create_debtor: Create a FA debtor/customer
 *      - create_branch: Create a FA branch for the debtor
 *      - create_contact: Create a CRM contact linked to debtor
 *      - create_invoice: Create a sales invoice (with line items from form)
 *      - create_meeting: Create a calendar meeting (consultation booking)
 *      - create_ticket: Create a support ticket
 *      - send_email: Send confirmation email
 *      - webhook: POST to external webhook
 *
 * The actual record creation in other modules is delegated to
 * ActionProcessorInterface implementations. The standalone package
 * provides stub implementations; the FA adapter (ksf_FA_FormBuilder)
 * provides real implementations that call FA's db_* functions and hooks.
 *
 * @BABOK Related: FR-FB-001-004
 * @since 1.0.0
 */
class FormProcessorService
{
    /** @var FormServiceInterface */
    private $formService;
    /** @var FormFieldServiceInterface */
    private $fieldService;
    /** @var FormSubmissionServiceInterface */
    private $submissionService;
    /** @var FormActionServiceInterface */
    private $actionService;
    /** @var FormActionParamServiceInterface */
    private $actionParamService;
    /** @var ActionProcessorInterface[] */
    private array $processors = [];

    public function __construct(
        FormServiceInterface $formService,
        FormFieldServiceInterface $fieldService,
        FormSubmissionServiceInterface $submissionService,
        FormActionServiceInterface $actionService,
        FormActionParamServiceInterface $actionParamService
    ) {
        $this->formService = $formService;
        $this->fieldService = $fieldService;
        $this->submissionService = $submissionService;
        $this->actionService = $actionService;
        $this->actionParamService = $actionParamService;
    }

    /**
     * Register an action processor for a specific action type.
     *
     * @param ActionProcessorInterface $processor
     * @return void
     */
    public function registerProcessor(ActionProcessorInterface $processor): void
    {
        $this->processors[$processor->getActionType()] = $processor;
    }

    /**
     * Process a form submission: store the submission, save field values,
     * and execute all configured post-submission actions in order.
     *
     * @param int $formId
     * @param array $fieldValues Field name => value pairs from the form submission
     * @param array $submitterInfo Submitter info (submitter_id, submitter_type, submitter_name, submitter_email, ip_address, user_agent)
     * @return array ['submission' => FormSubmissionDto, 'actions' => array of action results]
     * @throws FormBuilderException
     */
    public function processSubmission(int $formId, array $fieldValues, array $submitterInfo): array
    {
        // Step 1: Get the form
        $form = $this->formService->findFormById($formId);
        if ($form === null) {
            throw FormBuilderException::notFound('Form', $formId);
        }
        if ($form->status !== 'active') {
            throw FormBuilderException::inactiveForm($form->name);
        }

        // Step 2: Validate the submission
        $validation = $this->validateSubmission($formId, $fieldValues);
        if (!$validation['valid']) {
            throw FormBuilderException::invalidData($validation['errors']);
        }

        // Step 3: Create the submission record
        $submissionData = [
            'form_id' => $formId,
            'submitter_id' => $submitterInfo['submitter_id'] ?? null,
            'submitter_type' => $submitterInfo['submitter_type'] ?? null,
            'submitter_name' => $submitterInfo['submitter_name'] ?? null,
            'submitter_email' => $submitterInfo['submitter_email'] ?? null,
            'ip_address' => $submitterInfo['ip_address'] ?? '',
            'user_agent' => $submitterInfo['user_agent'] ?? null,
            'status' => 'submitted',
        ];
        $submission = $this->submissionService->createSubmission($submissionData);

        // Step 4: Save field values
        $fields = $this->fieldService->getFieldsForForm($formId);
        $fieldMap = [];
        foreach ($fields as $field) {
            $fieldMap[$field->field_name] = $field;
        }

        foreach ($fieldValues as $fieldName => $value) {
            if (!isset($fieldMap[$fieldName])) {
                continue; // Skip unknown fields
            }
            $field = $fieldMap[$fieldName];
            $valueJson = null;
            if (is_array($value)) {
                $valueJson = json_encode($value);
                $value = implode(', ', $value);
            }
            $this->submissionService->addSubmissionValue(
                $submission->id,
                $field->id,
                is_string($value) ? $value : (string)$value,
                $valueJson
            );
        }

        // Step 5: Execute actions in order
        $actions = $this->actionService->getActionsForForm($formId);
        $actionResults = [];

        foreach ($actions as $actionDto) {
            if (!$actionDto->is_active) {
                continue;
            }

            // Check conditions
            if (!$this->evaluateConditions($actionDto, $fieldValues)) {
                $actionResults[] = [
                    'action_id' => $actionDto->id,
                    'action_type' => $actionDto->action_type,
                    'status' => 'skipped',
                    'reason' => 'conditions not met',
                ];
                continue;
            }

            // Get action parameters
            $params = $this->actionParamService->getParamsForAction($actionDto->id);
            $paramMap = [];
            foreach ($params as $param) {
                $paramMap[$param->target_field] = $param;
            }

            // Get the processor for this action type
            $processor = $this->processors[$actionDto->action_type] ?? null;
            if ($processor === null) {
                throw FormBuilderException::actionFailed(
                    $actionDto->action_type,
                    'no processor registered'
                );
            }

            try {
                $result = $processor->process($actionDto, $submission, $fieldValues, $paramMap);
                $actionResults[] = array_merge([
                    'action_id' => $actionDto->id,
                    'action_type' => $actionDto->action_type,
                    'status' => 'success',
                ], $result);
            } catch (FormBuilderException $e) {
                $actionResults[] = [
                    'action_id' => $actionDto->id,
                    'action_type' => $actionDto->action_type,
                    'status' => 'error',
                    'reason' => $e->getMessage(),
                ];
            }
        }

        // Step 6: Mark submission as processed
        $this->submissionService->markSubmissionProcessed($submission->id);

        return [
            'submission' => $submission->toArray(),
            'actions' => $actionResults,
        ];
    }

    /**
     * Validate form field values against field definitions.
     *
     * @param int $formId
     * @param array $fieldValues
     * @return array ['valid' => bool, 'errors' => array of field_name => error_message]
     */
    public function validateSubmission(int $formId, array $fieldValues): array
    {
        $form = $this->formService->findFormById($formId);
        if ($form === null) {
            return ['valid' => false, 'errors' => ['form' => 'Form not found']];
        }

        $fields = $this->fieldService->getFieldsForForm($formId);
        $errors = [];

        foreach ($fields as $field) {
            if ($field->is_required && (!isset($fieldValues[$field->field_name]) || $fieldValues[$field->field_name] === '')) {
                $errors[$field->field_name] = sprintf('Field "%s" is required', $field->label);
            }
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }

    /**
     * Execute a single action against a submission.
     *
     * @param FormActionDto $action
     * @param FormSubmissionDto $submission
     * @param array $submissionValues Field name => value
     * @return array Action result
     * @throws FormBuilderException
     */
    public function executeAction(FormActionDto $action, FormSubmissionDto $submission, array $submissionValues): array
    {
        $processor = $this->processors[$action->action_type] ?? null;
        if ($processor === null) {
            throw FormBuilderException::actionFailed(
                $action->action_type,
                'no processor registered'
            );
        }

        $params = $this->actionParamService->getParamsForAction($action->id);
        $paramMap = [];
        foreach ($params as $param) {
            $paramMap[$param->target_field] = $param;
        }

        return $processor->process($action, $submission, $submissionValues, $paramMap);
    }

    /**
     * Evaluate action conditions against submission values.
     *
     * @param FormActionDto $action
     * @param array $submissionValues
     * @return bool
     */
    private function evaluateConditions(FormActionDto $action, array $submissionValues): bool
    {
        $conditions = $action->getConditions();
        if ($conditions === null || empty($conditions)) {
            return true;
        }

        foreach ($conditions as $condition) {
            $fieldName = $condition['field'] ?? null;
            $operator = $condition['operator'] ?? 'equals';
            $expectedValue = $condition['value'] ?? null;

            if ($fieldName === null || !isset($submissionValues[$fieldName])) {
                return false;
            }

            $actualValue = $submissionValues[$fieldName];

            switch ($operator) {
                case 'equals':
                    if ($actualValue !== $expectedValue) {
                        return false;
                    }
                    break;
                case 'not_equals':
                    if ($actualValue === $expectedValue) {
                        return false;
                    }
                    break;
                case 'contains':
                    if (!is_string($actualValue) || strpos($actualValue, $expectedValue) === false) {
                        return false;
                    }
                    break;
                case 'not_contains':
                    if (is_string($actualValue) && strpos($actualValue, $expectedValue) !== false) {
                        return false;
                    }
                    break;
                case 'greater_than':
                    if ((float)$actualValue <= (float)$expectedValue) {
                        return false;
                    }
                    break;
                case 'less_than':
                    if ((float)$actualValue >= (float)$expectedValue) {
                        return false;
                    }
                    break;
            }
        }

        return true;
    }
}
