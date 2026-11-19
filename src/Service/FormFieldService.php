<?php
declare(strict_types=1);

namespace ksfraser\FormBuilder\Service;

use ksfraser\FormBuilder\Dto\FormFieldDto;
use ksfraser\FormBuilder\Exceptions\FormBuilderException;

/**
 * FormFieldService — in-memory implementation of FormFieldServiceInterface.
 *
 * Pure business logic: field CRUD, field-reference validation.
 *
 * @BABOK Related: FR-FB-001-002
 * @since 1.0.0
 */
class FormFieldService implements FormFieldServiceInterface
{
    /** @var FormFieldDto[] */
    private array $fields = [];
    private int $nextId = 1;

    public function createField(array $data): FormFieldDto
    {
        $dto = FormFieldDto::fromArray($data);

        if ($dto->field_name === '') {
            throw FormBuilderException::invalidData(['field_name is required']);
        }
        if ($dto->label === '') {
            throw FormBuilderException::invalidData(['label is required']);
        }
        if (!in_array($dto->field_type, ['text', 'email', 'number', 'select', 'radio', 'checkbox', 'textarea', 'date', 'module_link'], true)) {
            throw FormBuilderException::invalidFieldType($dto->field_type);
        }

        // Source module/field validation for module_link fields
        if ($dto->field_type === 'module_link') {
            if ($dto->source_module === null || $dto->source_field === null) {
                throw FormBuilderException::invalidData([
                    'module_link fields require source_module and source_field',
                ]);
            }
        }

        $dto->id = $this->nextId++;
        $dto->created_at = date('Y-m-d H:i:s');

        $this->fields[$dto->id] = $dto;

        return $dto;
    }

    public function findFieldById(int $id): ?FormFieldDto
    {
        return $this->fields[$id] ?? null;
    }

    public function searchFields(array $criteria): array
    {
        $results = array_values($this->fields);

        if (isset($criteria['form_id']) && $criteria['form_id'] !== '') {
            $results = array_filter($results, fn($f) => $f->form_id == $criteria['form_id']);
        }
        if (isset($criteria['field_type']) && $criteria['field_type'] !== '') {
            $results = array_filter($results, fn($f) => $f->field_type === $criteria['field_type']);
        }
        if (isset($criteria['source_module']) && $criteria['source_module'] !== '') {
            $results = array_filter($results, fn($f) => $f->source_module === $criteria['source_module']);
        }
        if (isset($criteria['is_required']) && $criteria['is_required'] !== '') {
            $results = array_filter($results, fn($f) => (int)$f->is_required === (int)$criteria['is_required']);
        }

        usort($results, fn($a, $b) => $a->sort_order <=> $b->sort_order);

        return array_values($results);
    }

    public function getFieldsForForm(int $formId): array
    {
        return $this->searchFields(['form_id' => $formId]);
    }

    public function updateField(int $id, array $data): FormFieldDto
    {
        $existing = $this->findFieldById($id);
        if ($existing === null) {
            throw FormBuilderException::notFound('Field', $id);
        }

        $dto = FormFieldDto::fromArray(array_merge($existing->toArray(), $data));
        $dto->id = $id;

        if ($dto->field_name === '') {
            throw FormBuilderException::invalidData(['field_name is required']);
        }
        if ($dto->label === '') {
            throw FormBuilderException::invalidData(['label is required']);
        }

        $this->fields[$id] = $dto;
        return $dto;
    }

    public function deleteField(int $id): void
    {
        if (!isset($this->fields[$id])) {
            throw FormBuilderException::notFound('Field', $id);
        }
        unset($this->fields[$id]);
    }

    public function validateFieldReferences(array $fieldIds): array
    {
        $errors = [];
        foreach ($fieldIds as $fieldId) {
            if (!isset($this->fields[$fieldId])) {
                $errors[$fieldId] = 'Field not found';
            }
        }
        return $errors;
    }
}
