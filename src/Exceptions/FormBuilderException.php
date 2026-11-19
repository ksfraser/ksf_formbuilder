<?php
declare(strict_types=1);

namespace ksfraser\FormBuilder\Exceptions;

/**
 * FormBuilderException — base exception for the Form Builder module.
 *
 * @BABOK Related: FR-FB-001-001, FR-FB-001-002, FR-FB-001-003, FR-FB-001-004
 * @since 1.0.0
 */
class FormBuilderException extends \Exception
{
    public static function invalidData(array $messages): self
    {
        return new self('Invalid data: ' . implode('; ', $messages), 400);
    }

    public static function notFound(string $entity, $id): self
    {
        return new self(sprintf('%s not found: %s', $entity, $id), 404);
    }

    public static function creationFailed(string $reason): self
    {
        return new self('Creation failed: ' . $reason, 500);
    }

    public static function updateFailed(string $reason): self
    {
        return new self('Update failed: ' . $reason, 500);
    }

    public static function deleteFailed(string $reason): self
    {
        return new self('Delete failed: ' . $reason, 500);
    }

    public static function actionFailed(string $actionType, string $reason): self
    {
        return new self(sprintf('Action %s failed: %s', $actionType, $reason), 500);
    }

    public static function inactiveForm(string $formName): self
    {
        return new self(sprintf('Form "%s" is not active', $formName), 403);
    }

    public static function fieldNotFound(string $fieldName): self
    {
        return new self(sprintf('Field "%s" not found', $fieldName), 400);
    }

    public static function requiredFieldMissing(string $fieldName): self
    {
        return new self(sprintf('Required field "%s" is missing', $fieldName), 400);
    }

    public static function invalidFieldType(string $fieldType): self
    {
        return new self(sprintf('Invalid field type: %s', $fieldType), 400);
    }

    public static function sourceModuleNotActive(string $module): self
    {
        return new self(sprintf('Source module "%s" is not active', $module), 400);
    }
}
