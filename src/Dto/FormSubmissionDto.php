<?php
declare(strict_types=1);

namespace ksfraser\FormBuilder\Dto;

/**
 * FormSubmissionDto — immutable value object for a form submission.
 *
 * Represents a single submission of a form. Stores the submitter information
 * and references to all field values.
 *
 * @BABOK Related: FR-FB-001-003
 * @since 1.0.0
 */
class FormSubmissionDto implements \JsonSerializable
{
    public ?int $id = null;
    public int $form_id = 0;
    public ?int $submitter_id = null;       // FA user id, if logged in
    public ?string $submitter_type = null;  // 'user', 'guest', 'lead', 'customer'
    public ?string $submitter_name = null;
    public ?string $submitter_email = null;
    public string $ip_address = '';
    public ?string $user_agent = null;
    public string $status = 'submitted'; // submitted, processed, error
    public ?string $processed_at = null;
    public ?string $created_at = null;

    /**
     * @param array $data {
     *     @var int|null id
     *     @var int form_id
     *     @var int|null submitter_id
     *     @var string|null submitter_type
     *     @var string|null submitter_name
     *     @var string|null submitter_email
     *     @var string ip_address
     *     @var string|null user_agent
     *     @var string status
     *     @var string|null processed_at
     *     @var string|null created_at
     * }
     */
    public function __construct(array $data = [])
    {
        $this->id             = $data['id'] ?? null;
        $this->form_id        = (int)($data['form_id'] ?? 0);
        $this->submitter_id   = $data['submitter_id'] ?? null;
        $this->submitter_type = $data['submitter_type'] ?? null;
        $this->submitter_name = $data['submitter_name'] ?? null;
        $this->submitter_email= $data['submitter_email'] ?? null;
        $this->ip_address     = $data['ip_address'] ?? '';
        $this->user_agent     = $data['user_agent'] ?? null;
        $this->status         = $data['status'] ?? 'submitted';
        $this->processed_at   = $data['processed_at'] ?? null;
        $this->created_at     = $data['created_at'] ?? null;
    }

    public function jsonSerialize(): array
    {
        return [
            'id'             => $this->id,
            'form_id'        => $this->form_id,
            'submitter_id'   => $this->submitter_id,
            'submitter_type' => $this->submitter_type,
            'submitter_name' => $this->submitter_name,
            'submitter_email'=> $this->submitter_email,
            'ip_address'     => $this->ip_address,
            'user_agent'     => $this->user_agent,
            'status'         => $this->status,
            'processed_at'   => $this->processed_at,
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
