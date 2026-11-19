<?php
declare(strict_types=1);

namespace ksfraser\FormBuilder\Service;

use ksfraser\FormBuilder\Dto\FormActionDto;
use ksfraser\FormBuilder\Dto\FormSubmissionDto;
use ksfraser\FormBuilder\Exceptions\FormBuilderException;

/**
 * CreateLeadProcessor — stub implementation.
 *
 * The standalone package cannot create FA leads. The FA adapter
 * (ksf_FA_FormBuilder) provides a real implementation that calls
 * ksf_FA_CRM's CREATE_CUSTOMER hook or direct FA db_* functions.
 *
 * @BABOK Related: FR-FB-001-004
 * @since 1.0.0
 */
class CreateLeadProcessor implements ActionProcessorInterface
{
    public function getActionType(): string
    {
        return 'create_lead';
    }

    public function process(FormActionDto $action, FormSubmissionDto $submission, array $submissionValues, array $params): array
    {
        throw FormBuilderException::actionFailed(
            'create_lead',
            'Lead creation requires the FA adapter (ksf_FA_FormBuilder) with ksf_FA_CRM integration'
        );
    }
}
