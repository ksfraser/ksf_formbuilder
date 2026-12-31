<?php
declare(strict_types=1);

namespace ksfraser\FormBuilder\Service;

use ksfraser\FormBuilder\Dto\FormSubmissionDto;
use ksfraser\FormBuilder\Dto\FormSubmissionValueDto;
use ksfraser\FormBuilder\Exceptions\FormBuilderException;

/**
 * FormSubmissionService — in-memory implementation.
 *
 * @BABOK Related: FR-FB-001-003
 * @since 1.0.0
 */
class FormSubmissionService implements FormSubmissionServiceInterface
{
    /** @var FormSubmissionDto[] */
    private array $submissions = [];
    /** @var FormSubmissionValueDto[] */
    private array $submissionValues = [];
    private int $nextId = 1;
    private int $nextValueId = 1;

    public function createSubmission(array $data): FormSubmissionDto
    {
        $dto = FormSubmissionDto::fromArray($data);

        if ($dto->form_id <= 0) {
            throw FormBuilderException::invalidData(['form_id is required']);
        }

        $dto->id = $this->nextId++;
        $dto->created_at = date('Y-m-d H:i:s');

        $this->submissions[$dto->id] = $dto;

        return $dto;
    }

    public function findSubmissionById(int $id): ?FormSubmissionDto
    {
        return $this->submissions[$id] ?? null;
    }

    public function searchSubmissions(array $criteria): array
    {
        $results = array_values($this->submissions);

        if (isset($criteria['form_id']) && $criteria['form_id'] !== '') {
            $results = array_filter($results, fn($s) => $s->form_id == $criteria['form_id']);
        }
        if (isset($criteria['status']) && $criteria['status'] !== '') {
            $results = array_filter($results, fn($s) => $s->status === $criteria['status']);
        }
        if (isset($criteria['submitter_id']) && $criteria['submitter_id'] !== '') {
            $results = array_filter($results, fn($s) => $s->submitter_id == $criteria['submitter_id']);
        }

        usort($results, fn($a, $b) => strcmp($b->created_at, $a->created_at));

        return array_values($results);
    }

    public function updateSubmission(int $id, array $data): FormSubmissionDto
    {
        $existing = $this->findSubmissionById($id);
        if ($existing === null) {
            throw FormBuilderException::notFound('Submission', $id);
        }

        $dto = FormSubmissionDto::fromArray(array_merge($existing->toArray(), $data));
        $dto->id = $id;

        $this->submissions[$id] = $dto;
        return $dto;
    }

    public function deleteSubmission(int $id): void
    {
        if (!isset($this->submissions[$id])) {
            throw FormBuilderException::notFound('Submission', $id);
        }

        // Delete associated values
        foreach ($this->submissionValues as $valueId => $value) {
            if ($value->submission_id === $id) {
                unset($this->submissionValues[$valueId]);
            }
        }

        unset($this->submissions[$id]);
    }

    public function addSubmissionValue(int $submissionId, int $fieldId, string $value, ?string $valueJson = null): FormSubmissionValueDto
    {
        $submission = $this->findSubmissionById($submissionId);
        if ($submission === null) {
            throw FormBuilderException::notFound('Submission', $submissionId);
        }

        $dto = new FormSubmissionValueDto([
            'submission_id' => $submissionId,
            'field_id' => $fieldId,
            'value' => $value,
            'value_json' => $valueJson,
        ]);

        $dto->id = $this->nextValueId++;
        $dto->created_at = date('Y-m-d H:i:s');

        $this->submissionValues[$dto->id] = $dto;

        return $dto;
    }

    public function getSubmissionValues(int $submissionId): array
    {
        return array_values(array_filter($this->submissionValues, function ($v) use ($submissionId) {
            return $v->submission_id === $submissionId;
        }));
    }

    public function markSubmissionProcessed(int $submissionId): void
    {
        $submission = $this->findSubmissionById($submissionId);
        if ($submission === null) {
            throw FormBuilderException::notFound('Submission', $submissionId);
        }

        $submission->status = 'processed';
        $submission->processed_at = date('Y-m-d H:i:s');

        $this->submissions[$submissionId] = $submission;
    }
}
