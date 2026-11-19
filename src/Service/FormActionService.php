<?php
declare(strict_types=1);

namespace ksfraser\FormBuilder\Service;

use ksfraser\FormBuilder\Dto\FormActionDto;
use ksfraser\FormBuilder\Exceptions\FormBuilderException;

/**
 * FormActionService — in-memory implementation.
 *
 * @BABOK Related: FR-FB-001-004
 * @since 1.0.0
 */
class FormActionService implements FormActionServiceInterface
{
    /** @var FormActionDto[] */
    private array $actions = [];
    private int $nextId = 1;

    public function createAction(array $data): FormActionDto
    {
        $dto = FormActionDto::fromArray($data);

        if (!in_array($dto->action_type, FormActionDto::validTypes(), true)) {
            throw FormBuilderException::invalidFieldType($dto->action_type);
        }

        $dto->id = $this->nextId++;
        $dto->created_at = date('Y-m-d H:i:s');

        $this->actions[$dto->id] = $dto;

        return $dto;
    }

    public function findActionById(int $id): ?FormActionDto
    {
        return $this->actions[$id] ?? null;
    }

    public function searchActions(array $criteria): array
    {
        $results = array_values($this->actions);

        if (isset($criteria['form_id']) && $criteria['form_id'] !== '') {
            $results = array_filter($results, fn($a) => $a->form_id == $criteria['form_id']);
        }
        if (isset($criteria['action_type']) && $criteria['action_type'] !== '') {
            $results = array_filter($results, fn($a) => $a->action_type === $criteria['action_type']);
        }
        if (isset($criteria['is_active']) && $criteria['is_active'] !== '') {
            $results = array_filter($results, fn($a) => (int)$a->is_active === (int)$criteria['is_active']);
        }

        usort($results, fn($a, $b) => $a->sort_order <=> $b->sort_order);

        return array_values($results);
    }

    public function getActionsForForm(int $formId): array
    {
        return $this->searchActions(['form_id' => $formId]);
    }

    public function updateAction(int $id, array $data): FormActionDto
    {
        $existing = $this->findActionById($id);
        if ($existing === null) {
            throw FormBuilderException::notFound('Action', $id);
        }

        $dto = FormActionDto::fromArray(array_merge($existing->toArray(), $data));
        $dto->id = $id;

        if (!in_array($dto->action_type, FormActionDto::validTypes(), true)) {
            throw FormBuilderException::invalidFieldType($dto->action_type);
        }

        $this->actions[$id] = $dto;
        return $dto;
    }

    public function deleteAction(int $id): void
    {
        if (!isset($this->actions[$id])) {
            throw FormBuilderException::notFound('Action', $id);
        }
        unset($this->actions[$id]);
    }

    public function validateActionType(string $actionType): bool
    {
        return in_array($actionType, FormActionDto::validTypes(), true);
    }
}
