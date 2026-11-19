<?php
declare(strict_types=1);

namespace ksfraser\FormBuilder\Dto;

/**
 * FormActionParamDto — immutable value object for action parameters.
 *
 * Maps a form field to a target module field when executing an action.
 * For example, map form field 'email' to lead field 'email', or form field
 * 'consultation_date' to meeting field 'start_date'.
 *
 * @BABOK Related: FR-FB-001-004
 * @since 1.0.0
 */
class FormActionParamDto implements \JsonSerializable
{
    public ?int $id = null;
    public int $action_id = 0;
    public string $target_field = '';       // Target module field (e.g., 'email', 'start_date', 'subject')
    public string $source_field = '';       // Source form field name
    public string $transformation = 'none'; // none, uppercase, lowercase, date_format, concat
    public ?string $default_value = null;   // Fallback if source field is empty
    public ?string $created_at = null;

    /**
     * @param array $data {
     *     @var int|null id
     *     @var int action_id
     *     @var string target_field
     *     @var string source_field
     *     @var string transformation
     *     @var string|null default_value
     *     @var string|null created_at
     * }
     */
    public function __construct(array $data = [])
    {
        $this->id             = $data['id'] ?? null;
        $this->action_id      = (int)($data['action_id'] ?? 0);
        $this->target_field   = $data['target_field'] ?? '';
        $this->source_field   = $data['source_field'] ?? '';
        $this->transformation = $data['transformation'] ?? 'none';
        $this->default_value  = $data['default_value'] ?? null;
        $this->created_at     = $data['created_at'] ?? null;
    }

    public function jsonSerialize(): array
    {
        return [
            'id'             => $this->id,
            'action_id'      => $this->action_id,
            'target_field'   => $this->target_field,
            'source_field'   => $this->source_field,
            'transformation' => $this->transformation,
            'default_value'  => $this->default_value,
            'created_at'     => $this->created_at,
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
}
