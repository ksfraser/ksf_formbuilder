<?php
declare(strict_types=1);

namespace ksfraser\FormBuilder\Service;

use ksfraser\FormBuilder\Dto\FormDto;
use ksfraser\FormBuilder\Exceptions\FormBuilderException;

/**
 * FormServiceInterface — contract for form CRUD.
 *
 * Framework-agnostic business logic. No platform dependencies.
 *
 * @BABOK Related: FR-FB-001-001
 * @since 1.0.0
 */
interface FormServiceInterface
{
    public function createForm(array $data): FormDto;
    public function findFormById(int $id): ?FormDto;
    public function findFormBySlug(string $slug): ?FormDto;
    public function searchForms(array $criteria): array;
    public function updateForm(int $id, array $data): FormDto;
    public function deleteForm(int $id): void;
    public function getActiveForms(): array;
}
