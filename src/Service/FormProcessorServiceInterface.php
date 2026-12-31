<?php
declare(strict_types=1);

namespace ksfraser\FormBuilder\Service;

use ksfraser\FormBuilder\Dto\FormDto;
use ksfraser\FormBuilder\Dto\FormSubmissionDto;
use ksfraser\FormBuilder\Exceptions\FormBuilderException;

/**
 * FormProcessorServiceInterface — contract for processing form submissions
 * into other module records.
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
 * @BABOK Related: FR-FB-001-004
 * @since 1.0.0
 */
interface FormProcessorServiceInterface
{
    /**
     * Process a form submission: store the submission, save field values,
     * and execute all configured actions in order.
     *
     * @param int $formId
     * @param array $fieldValues Field name => value pairs from the form submission
     * @param array $submitterInfo Submitter info (submitter_id, submitter_type, submitter_name, submitter_email, ip_address, user_agent)
     * @return array ['submission' => FormSubmissionDto, 'actions' => array of action results]
     * @throws FormBuilderException
     */
    public function processSubmission(int $formId, array $fieldValues, array $submitterInfo): array;

    /**
     * Validate form field values against field definitions.
     *
     * @param int $formId
     * @param array $fieldValues
     * @return array ['valid' => bool, 'errors' => array of field_name => error_message]
     */
    public function validateSubmission(int $formId, array $fieldValues): array;

    /**
     * Execute a single action against a submission.
     *
     * @param FormActionDto $action
     * @param FormSubmissionDto $submission
     * @param array $submissionValues Field name => value
     * @return array Action result
     * @throws FormBuilderException
     */
    public function executeAction(FormActionDto $action, FormSubmissionDto $submission, array $submissionValues): array;
}
