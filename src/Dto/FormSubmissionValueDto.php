<?php
declare(strict_types=1);

namespace ksfraser\FormBuilder\Dto;

/**
 * FormSubmissionValueDto — immutable value object for a single field value
 * within a form submission.
 *
 * @BABOK Related: FR-FB-001-003
 * @since 1.0.0
 */
class FormSubmissionValueDto implements \JsonSerializable
{
    public ?int $id = null;
    public int $submission_id = 0;
    public int $field_id = 0;
    public ?string $value = null;
    public ?string $value_json = null;   // JSON for multi-value fields (checkboxes, etc.)
    public ?string $created_at = null;

    /**
     * @param array $data {
     *     @var int|null id
     *     @var int submission_id
     *     @var int field_id
     *     @var string|null value
     *     @var string|null value_json
     *     @var string|null created_at
     * }
     */
    public function __construct(array $data = [])
    {
        $this->id           = $data['id'] ?? null;
        $this->submission_id= (int)($data['submission_id'] ?? 0);
        $this->field_id     = (int)($data['field_id'] ?? 0);
        $this->value        = $data['value'] ?? null;
        $this->value_json   = $data['value_json'] ?? null;
        $this->created_at   = $data['created_at'] ?? null;
    }

    public function jsonSerialize(): array
    {
        return [
            'id'           => $this->id,
            'submission_id'=> $this->submission_id,
            'field_id'     => $this->field_id,
            'value'        => $this->value,
            'value_json'   => $this->value_json,
            'created_at'   => $this->created_at,
        ];
    }

    public function toArray(): array
    {
        return $this->jsonSerialize();
    }

    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    /**
     * @return array|null
     */
    public function getValueArray(): ?array
    {
        if ($this->value_json === null) {
            return null;
        }
        $decoded = json_decode($this->value_json, true);
        return is_array($decoded) ? $decoded : null;
    }
}
