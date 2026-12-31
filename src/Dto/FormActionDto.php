<?php
declare(strict_types=1);

namespace ksfraser\FormBuilder\Dto;

/**
 * FormActionDto — immutable value object for a post-submission action.
 *
 * Actions define what happens when a form is submitted:
 *   - create_lead: Create a CRM lead from form data
 *   - create_debtor: Create a FA debtor/customer
 *   - create_branch: Create a FA branch for the debtor
 *   - create_contact: Create a CRM contact linked to debtor
 *   - create_invoice: Create a sales invoice (with line items from form)
 *   - create_meeting: Create a calendar meeting (consultation booking)
 *   - create_ticket: Create a support ticket
 *   - send_email: Send confirmation email
 *   - webhook: POST to external webhook
 *
 * @BABOK Related: FR-FB-001-004
 * @since 1.0.0
 */
class FormActionDto implements \JsonSerializable
{
    public ?int $id = null;
    public int $form_id = 0;
    public int $sort_order = 0;
    public string $action_type = ''; // create_lead, create_debtor, create_branch, create_contact, create_invoice, create_meeting, create_ticket, send_email, webhook
    public bool $is_active = true;
    public ?string $conditions_json = null;   // JSON conditions that must be met for action to run
    public ?string $created_at = null;

    /**
     * @param array $data {
     *     @var int|null id
     *     @var int form_id
     *     @var int sort_order
     *     @var string action_type
     *     @var bool is_active
     *     @var string|null conditions_json
     *     @var string|null created_at
     * }
     */
    public function __construct(array $data = [])
    {
        $this->id             = $data['id'] ?? null;
        $this->form_id        = (int)($data['form_id'] ?? 0);
        $this->sort_order     = (int)($data['sort_order'] ?? 0);
        $this->action_type    = $data['action_type'] ?? '';
        $this->is_active      = (bool)($data['is_active'] ?? true);
        $this->conditions_json= $data['conditions_json'] ?? null;
        $this->created_at     = $data['created_at'] ?? null;
    }

    public function jsonSerialize(): array
    {
        return [
            'id'             => $this->id,
            'form_id'        => $this->form_id,
            'sort_order'     => $this->sort_order,
            'action_type'    => $this->action_type,
            'is_active'      => $this->is_active,
            'conditions_json'=> $this->conditions_json,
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
    public function getConditions(): ?array
    {
        if ($this->conditions_json === null) {
            return null;
        }
        $decoded = json_decode($this->conditions_json, true);
        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @return string[]
     */
    public static function validTypes(): array
    {
        return [
            'create_lead',
            'create_debtor',
            'create_branch',
            'create_contact',
            'create_invoice',
            'create_meeting',
            'create_ticket',
            'send_email',
            'webhook',
        ];
    }
}
