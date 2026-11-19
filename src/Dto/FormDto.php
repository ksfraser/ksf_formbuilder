<?php
declare(strict_types=1);

namespace ksfraser\FormBuilder\Dto;

/**
 * FormDto — immutable value object for a form definition.
 *
 * A form is a dynamic data entry form that can contain fields from any active
 * module. On submission, the form processor stores the submission data and
 * optionally triggers post-submission actions (create lead, debtor, invoice,
 * meeting, ticket, etc.).
 *
 * @BABOK Related: FR-FB-001-001
 * @since 1.0.0
 */
class FormDto implements \JsonSerializable
{
    public ?int $id = null;
    public string $name = '';
    public string $slug = '';
    public ?string $description = null;
    public string $status = 'draft'; // draft, active, archived
    public bool $is_public = false;
    public ?string $submit_button_label = null;
    public ?string $submit_message = null;
    public ?string $redirect_url = null;
    public ?int $created_by = null;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    /**
     * @param array $data {
     *     @var int|null id
     *     @var string name
     *     @var string slug
     *     @var string|null description
     *     @var string status
     *     @var bool is_public
     *     @var string|null submit_button_label
     *     @var string|null submit_message
     *     @var string|null redirect_url
     *     @var int|null created_by
     *     @var string|null created_at
     *     @var string|null updated_at
     * }
     */
    public function __construct(array $data = [])
    {
        $this->id                = $data['id'] ?? null;
        $this->name              = $data['name'] ?? '';
        $this->slug              = $data['slug'] ?? '';
        $this->description       = $data['description'] ?? null;
        $this->status            = $data['status'] ?? 'draft';
        $this->is_public         = (bool)($data['is_public'] ?? false);
        $this->submit_button_label = $data['submit_button_label'] ?? null;
        $this->submit_message    = $data['submit_message'] ?? null;
        $this->redirect_url      = $data['redirect_url'] ?? null;
        $this->created_by        = $data['created_by'] ?? null;
        $this->created_at        = $data['created_at'] ?? null;
        $this->updated_at        = $data['updated_at'] ?? null;
    }

    public function jsonSerialize(): array
    {
        return [
            'id'                 => $this->id,
            'name'               => $this->name,
            'slug'               => $this->slug,
            'description'        => $this->description,
            'status'             => $this->status,
            'is_public'          => $this->is_public,
            'submit_button_label'=> $this->submit_button_label,
            'submit_message'     => $this->submit_message,
            'redirect_url'       => $this->redirect_url,
            'created_by'         => $this->created_by,
            'created_at'         => $this->created_at,
            'updated_at'         => $this->updated_at,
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
