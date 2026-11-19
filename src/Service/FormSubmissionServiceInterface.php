<?php
declare(strict_types=1);

namespace ksfraser\FormBuilder\Service;

use ksfraser\FormBuilder\Dto\FormSubmissionDto;
use ksfraser\FormBuilder\Dto\FormSubmissionValueDto;
use ksfraser\FormBuilder\Exceptions\FormBuilderException;

/**
 * FormSubmissionServiceInterface — contract for form submission CRUD.
 *
 * Submissions store form data and trigger post-submission actions.
 *
 * @BABOK Related: FR-FB-001-003
 * @since 1.0.0
 */
interface FormSubmissionServiceInterface
{
    public function createSubmission(array $data): FormSubmissionDto;
    public function findSubmissionById(int $id): ?FormSubmissionDto;
    public function searchSubmissions(array $criteria): array;
    public function updateSubmission(int $id, array $data): FormSubmissionDto;
    public function deleteSubmission(int $id): void;
    public function addSubmissionValue(int $submissionId, int $fieldId, string $value, ?string $valueJson = null): FormSubmissionValueDto;
    public function getSubmissionValues(int $submissionId): array;
    public function markSubmissionProcessed(int $submissionId): void;
}
