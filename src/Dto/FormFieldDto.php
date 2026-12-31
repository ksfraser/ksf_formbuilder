<?php
declare(strict_types=1);

namespace ksfraser\FormBuilder\Dto;

/**
 * FormFieldDto — immutable value object for a form field definition.
 *
 * Fields can be:
 *   - Standard fields (text, email, number, select, radio, checkbox, textarea, date)
 *   - Module-linked fields that reference a field from an active module
 *     (e.g., a debtor field that references ksf_FA_Customer.debtors_master.name)
 *
 * Each field has a custom label and descriptive/instructive text that is shown
 * to the form filler.
 *
 * @BABOK Related: FR-FB-001-002
 * @since 1.0.0
 */
class FormFieldDto implements \JsonSerializable
{
    public ?int $id = null;
    public int $form_id = 0;
    public string $field_name = '';
    public string $label = '';
    public ?string $description = null;
    public string $field_type = 'text'; // text, email, number, select, radio, checkbox, textarea, date, module_link
    public ?string $source_module = null;      // e.g., 'ksf_FA_Customer', 'ksf_FA_SupportTickets'
    public ?string $source_field = null;       // e.g., 'debtors_master.name', '0_crm_contacts.name'
    public bool $is_required = false;
    public int $sort_order = 0;
    public ?string $options_json = null;       // JSON for select/radio/checkbox options
    public ?string $default_value = null;
    public ?string $placeholder = null;
    public ?string $created_at = null;

    /**
     * @param array $data {
     *     @var int|null id
     *     @var int form_id
     *     @var string field_name
     *     @var string label
     *     @var string|null description
     *     @var string field_type
     *     @var string|null source_module
     *     @var string|null source_field
     *     @var bool is_required
     *     @var int sort_order
     *     @var string|null options_json
     *     @var string|null default_value
     *     @var string|null placeholder
     *     @var string|null created_at
     * }
     */
    public function __construct(array $data = [])
    {
        $this->id             = $data['id'] ?? null;
        $this->form_id        = (int)($data['form_id'] ?? 0);
        $this->field_name     = $data['field_name'] ?? '';
        $this->label          = $data['label'] ?? '';
        $this->description    = $data['description'] ?? null;
        $this->field_type     = $data['field_type'] ?? 'text';
        $this->source_module  = $data['source_module'] ?? null;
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
            'id'             => $this->id,
            'form_id'        => $this->form_id,
            'field_name'     => $this->field_name,
            'label'          => $this->label,
            'description'    => $this->description,
            'field_type'     => $this->field_type,
            'source_module'  => $this->source_module,
            'source_field'   => $this->source_field,
            'is_required'    => $this->is_required,
            'sort_order'     => $this->sort_order,
            'options_json'   => $this->options_json,
            'default_value'  => $this->default_value,
            'placeholder'    => $this->placeholder,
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

    /**
     * @return array|null
     */
    public function getOptions(): ?array
    {
        if ($this->options_json === null) {
            return null;
        }
        $decoded = json_decode($this->options_json, true);
        return is_array($decoded) ? $decoded : null;
    }
}
