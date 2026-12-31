<?php
declare(strict_types=1);

namespace ksfraser\FormBuilder\Service;

use ksfraser\FormBuilder\Dto\FormFieldDto;
use ksfraser\FormBuilder\Exceptions\FormBuilderException;

/**
 * FormFieldServiceInterface — contract for form field CRUD.
 *
 * Fields can be linked to active modules via source_module/source_field.
 *
 * @BABOK Related: FR-FB-001-002
 * @since 1.0.0
 */
interface FormFieldServiceInterface
{
    public function createField(array $data): FormFieldDto;
    public function findFieldById(int $id): ?FormFieldDto;
    public function searchFields(array $criteria): array;
    public function getFieldsForForm(int $formId): array;
    public function updateField(int $id, array $data): FormFieldDto;
    public function deleteField(int $id): void;
    public function validateFieldReferences(array $fieldIds): array;
}
