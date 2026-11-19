<?php
declare(strict_types=1);

namespace ksfraser\FormBuilder\Service;

use ksfraser\FormBuilder\Dto\FormActionDto;
use ksfraser\FormBuilder\Dto\FormSubmissionDto;
use ksfraser\FormBuilder\Exceptions\FormBuilderException;

/**
 * CreateDebtorProcessor — stub implementation.
 *
 * The FA adapter creates FA debtors via FA's db_* functions.
 *
 * @BABOK Related: FR-FB-001-004
 * @since 1.0.0
 */
class CreateDebtorProcessor implements ActionProcessorInterface
{
    public function getActionType(): string
    {
        return 'create_debtor';
    }

    public function process(FormActionDto $action, FormSubmissionDto $submission, array $submissionValues, array $params): array
    {
        throw FormBuilderException::actionFailed(
            'create_debtor',
            'Debtor creation requires the FA adapter (ksf_FA_FormBuilder)'
        );
    }
}
