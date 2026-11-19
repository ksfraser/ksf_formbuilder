<?php
declare(strict_types=1);

namespace ksfraser\FormBuilder\Service;

use ksfraser\FormBuilder\Dto\FormActionDto;
use ksfraser\FormBuilder\Exceptions\FormBuilderException;

/**
 * FormActionServiceInterface — contract for form action CRUD.
 *
 * Actions define what happens after a form is submitted (create lead,
 * debtor, invoice, meeting, ticket, etc.).
 *
 * @BABOK Related: FR-FB-001-004
 * @since 1.0.0
 */
interface FormActionServiceInterface
{
    public function createAction(array $data): FormActionDto;
    public function findActionById(int $id): ?FormActionDto;
    public function searchActions(array $criteria): array;
    public function getActionsForForm(int $formId): array;
    public function updateAction(int $id, array $data): FormActionDto;
    public function deleteAction(int $id): void;
    public function validateActionType(string $actionType): bool;
}
