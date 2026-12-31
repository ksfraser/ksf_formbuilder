<?php
declare(strict_types=1);

namespace ksfraser\FormBuilder\Dto;

/**
 * FormDto — immutable value object for a form definition.
 *
 * @BABOK Related: FR-FB-001-001
 * @since 1.0.0
 */
class FormDto implements \JsonSerializable
{
    public ?int $id = null;
    public string $name = '';
    public string $slug = '';
    public string $title = '';
    public ?string $description = null;
    public string $type = 'text';
    public string $status = 'draft';
    public bool $is_public = true;
    public ?string $source_type = null;
    public ?string $source_field = null;
    public bool $is_required = false;
    public int $sort_order = 0;
    public ?string $options_json = null;
    public ?string $default_value = null;
    public ?string $placeholder = null;
    public ?string $created_at = null;

    /**
     * @param array $data
     */
    public function __construct(array $data = [])
    {
        $this->id             = $data['id'] ?? null;
        $this->name           = $data['name'] ?? '';
        $this->slug           = $data['slug'] ?? '';
        $this->title          = $data['title'] ?? '';
        $this->description    = $data['description'] ?? null;
        $this->type           = $data['type'] ?? 'text';
        $this->status         = $data['status'] ?? 'draft';
        $this->is_public      = (bool)($data['is_public'] ?? true);
        $this->source_type    = $data['source_type'] ?? null;
        $this->source_field   = $data['source_field'] ?? null;
        $this->is_required    = (bool)($data['is_required'] ?? false);
        $this->sort_order     = (int)($data['sort_order'] ?? 0);
        $this->options_json   = $data['options_json'] ?? null;
        $this->default_value  = $data['default_value'] ?? null;
        $this->placeholder    = $data['placeholder'] ?? null;
        $this->created_at     = $data['created_at'] ?? null;
    }

    public function jsonSerialize(): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'slug'        => $this->slug,
            'title'       => $this->title,
            'description' => $this->description,
            'type'        => $this->type,
            'status'      => $this->status,
            'is_public'   => $this->is_public,
            'source_type' => $this->source_type,
            'source_field' => $this->source_field,
            'is_required' => $this->is_required,
            'sort_order'  => $this->sort_order,
            'options_json' => $this->options_json,
            'default_value' => $this->default_value,
            'placeholder' => $this->placeholder,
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
}
