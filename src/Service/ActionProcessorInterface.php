<?php
declare(strict_types=1);

namespace ksfraser\FormBuilder\Service;

use ksfraser\FormBuilder\Dto\FormActionDto;
use ksfraser\FormBuilder\Dto\FormSubmissionDto;
use ksfraser\FormBuilder\Exceptions\FormBuilderException;

/**
 * ActionProcessorInterface — contract for processing a single form action.
 *
 * Each action type (create_lead, create_debtor, create_invoice, etc.) has
 * its own processor implementation. The standalone package provides stub
 * implementations that throw exceptions; the FA adapter provides real
 * implementations that call FA's db_* functions and hooks.
 *
 * @BABOK Related: FR-FB-001-004
 * @since 1.0.0
 */
interface ActionProcessorInterface
{
    public function getActionType(): string;

    /**
     * Process the action against a submission.
     *
     * @param FormActionDto $action
     * @param FormSubmissionDto $submission
     * @param array $submissionValues Field name => value
     * @param array $params Action parameters (target_field => source_field mappings)
     * @return array Action result
     * @throws FormBuilderException
     */
    public function process(FormActionDto $action, FormSubmissionDto $submission, array $submissionValues, array $params): array;
}
