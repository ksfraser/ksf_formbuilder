<?php
declare(strict_types=1);

namespace ksfraser\FormBuilder\Service;

use ksfraser\FormBuilder\Dto\FormActionParamDto;
use ksfraser\FormBuilder\Exceptions\FormBuilderException;

/**
 * FormActionParamServiceInterface — contract for action parameter CRUD.
 *
 * Parameters map form fields to target module fields when executing actions.
 *
 * @BABOK Related: FR-FB-001-004
 * @since 1.0.0
 */
interface FormActionParamServiceInterface
{
    public function createParam(array $data): FormActionParamDto;
    public function findParamById(int $id): ?FormActionParamDto;
    public function searchParams(array $criteria): array;
    public function getParamsForAction(int $actionId): array;
    public function updateParam(int $id, array $data): FormActionParamDto;
    public function deleteParam(int $id): void;
}
