<?php
declare(strict_types=1);

namespace ksfraser\FormBuilder\Service;

use ksfraser\FormBuilder\Dto\FormActionParamDto;
use ksfraser\FormBuilder\Exceptions\FormBuilderException;

/**
 * FormActionParamService — in-memory implementation.
 *
 * @BABOK Related: FR-FB-001-004
 * @since 1.0.0
 */
class FormActionParamService implements FormActionParamServiceInterface
{
    /** @var FormActionParamDto[] */
    private array $params = [];
    private int $nextId = 1;

    public function createParam(array $data): FormActionParamDto
    {
        $dto = FormActionParamDto::fromArray($data);

        if ($dto->target_field === '') {
            throw FormBuilderException::invalidData(['target_field is required']);
        }
        if ($dto->source_field === '') {
            throw FormBuilderException::invalidData(['source_field is required']);
        }

        $dto->id = $this->nextId++;
        $dto->created_at = date('Y-m-d H:i:s');

        $this->params[$dto->id] = $dto;

        return $dto;
    }

    public function findParamById(int $id): ?FormActionParamDto
    {
        return $this->params[$id] ?? null;
    }

    public function searchParams(array $criteria): array
    {
        $results = array_values($this->params);

        if (isset($criteria['action_id']) && $criteria['action_id'] !== '') {
            $results = array_filter($results, fn($p) => $p->action_id == $criteria['action_id']);
        }
        if (isset($criteria['target_field']) && $criteria['target_field'] !== '') {
            $results = array_filter($results, fn($p) => $p->target_field === $criteria['target_field']);
        }

        return array_values($results);
    }

    public function getParamsForAction(int $actionId): array
    {
        return $this->searchParams(['action_id' => $actionId]);
    }

    public function updateParam(int $id, array $data): FormActionParamDto
    {
        $existing = $this->findParamById($id);
        if ($existing === null) {
            throw FormBuilderException::notFound('Param', $id);
        }

        $dto = FormActionParamDto::fromArray(array_merge($existing->toArray(), $data));
        $dto->id = $id;

        if ($dto->target_field === '') {
            throw FormBuilderException::invalidData(['target_field is required']);
        }
        if ($dto->source_field === '') {
            throw FormBuilderException::invalidData(['source_field is required']);
        }

        $this->params[$id] = $dto;
        return $dto;
    }

    public function deleteParam(int $id): void
    {
        if (!isset($this->params[$id])) {
            throw FormBuilderException::notFound('Param', $id);
        }
        unset($this->params[$id]);
    }
}
