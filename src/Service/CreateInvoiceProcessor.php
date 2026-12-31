<?php
declare(strict_types=1);

namespace ksfraser\FormBuilder\Service;

use ksfraser\FormBuilder\Dto\FormActionDto;
use ksfraser\FormBuilder\Dto\FormSubmissionDto;
use ksfraser\FormBuilder\Exceptions\FormBuilderException;

/**
 * CreateInvoiceProcessor — stub implementation.
 *
 * @BABOK Related: FR-FB-001-004
 * @since 1.0.0
 */
class CreateInvoiceProcessor implements ActionProcessorInterface
{
    public function getActionType(): string
    {
        return 'create_invoice';
    }

    public function process(FormActionDto $action, FormSubmissionDto $submission, array $submissionValues, array $params): array
    {
        throw FormBuilderException::actionFailed(
            'create_invoice',
            'Invoice creation requires the FA adapter (ksf_FA_FormBuilder)'
        );
    }
}
