<?php
declare(strict_types=1);

namespace ksfraser\FormBuilder\Service;

use ksfraser\FormBuilder\Dto\FormDto;
use ksfraser\FormBuilder\Dto\FormFieldDto;
use ksfraser\FormBuilder\Exceptions\FormBuilderException;

/**
 * FormService — in-memory implementation of FormServiceInterface.
 *
 * Pure business logic: form CRUD, slug uniqueness, status management.
 * No database, no framework calls.
 *
 * @BABOK Related: FR-FB-001-001
 * @since 1.0.0
 */
class FormService implements FormServiceInterface
{
    /** @var FormDto[] */
    private array $forms = [];
    private int $nextId = 1;

    public function createForm(array $data): FormDto
    {
        $dto = FormDto::fromArray($data);

        if ($dto->name === '') {
            throw FormBuilderException::invalidData(['name is required']);
        }

        if ($dto->slug === '') {
            $dto->slug = $this->slugify($dto->name);
        }

        // Slug uniqueness
        foreach ($this->forms as $existing) {
            if ($existing->slug === $dto->slug && $existing->id !== $dto->id) {
                throw FormBuilderException::invalidData(['slug already exists: ' . $dto->slug]);
            }
        }

        $dto->id = $this->nextId++;
        $dto->created_at = date('Y-m-d H:i:s');
        $dto->updated_at = $dto->created_at;

        $this->forms[$dto->id] = $dto;

        return $dto;
    }

    public function findFormById(int $id): ?FormDto
    {
        return $this->forms[$id] ?? null;
    }

    public function findFormBySlug(string $slug): ?FormDto
    {
        foreach ($this->forms as $form) {
            if ($form->slug === $slug) {
                return $form;
            }
        }
        return null;
    }

    public function searchForms(array $criteria): array
    {
        $results = array_values($this->forms);

        if (isset($criteria['status']) && $criteria['status'] !== '') {
            $results = array_filter($results, fn($f) => $f->status === $criteria['status']);
        }
        if (isset($criteria['is_public']) && $criteria['is_public'] !== '') {
            $results = array_filter($results, fn($f) => (int)$f->is_public === (int)$criteria['is_public']);
        }
        if (isset($criteria['query']) && $criteria['query'] !== '') {
            $q = strtolower($criteria['query']);
            $results = array_filter($results, function ($f) use ($q) {
                return strpos(strtolower($f->name), $q) !== false
                    || strpos(strtolower($f->slug), $q) !== false;
            });
        }

        return array_values($results);
    }

    public function updateForm(int $id, array $data): FormDto
    {
        $existing = $this->findFormById($id);
        if ($existing === null) {
            throw FormBuilderException::notFound('Form', $id);
        }

        $dto = FormDto::fromArray(array_merge($existing->toArray(), $data));
        $dto->id = $id;
        $dto->updated_at = date('Y-m-d H:i:s');

        if ($dto->slug === '') {
            $dto->slug = $this->slugify($dto->name);
        }

        foreach ($this->forms as $existing) {
            if ($existing->id !== $id && $existing->slug === $dto->slug) {
                throw FormBuilderException::invalidData(['slug already exists: ' . $dto->slug]);
            }
        }

        $this->forms[$id] = $dto;
        return $dto;
    }

    public function deleteForm(int $id): void
    {
        if (!isset($this->forms[$id])) {
            throw FormBuilderException::notFound('Form', $id);
        }
        unset($this->forms[$id]);
    }

    public function getActiveForms(): array
    {
        return array_values(array_filter($this->forms, function ($f) {
            return $f->status === 'active' && $f->is_public;
        }));
    }

    /**
     * Get standard form field templates.
     *
     * Returns an array of FormFieldDto templates for common fields:
     * name, email, phone, company, subject, message. Field DTOs have no
     * form_id set — they are templates to be persisted via
     * FormFieldService::createField() with the target form's id.
     *
     * @return FormFieldDto[]
     * @since 1.0.1
     */
    public function getStandardFields(): array
    {
        return [
            'name' => new FormFieldDto([
                'field_name' => 'name',
                'label' => 'Full Name',
                'field_type' => 'text',
                'is_required' => false,
                'placeholder' => 'Your name',
                'sort_order' => 0,
            ]),
            'email' => new FormFieldDto([
                'field_name' => 'email',
                'label' => 'Email',
                'field_type' => 'email',
                'is_required' => true,
                'placeholder' => null,
                'sort_order' => 1,
            ]),
            'phone' => new FormFieldDto([
                'field_name' => 'phone',
                'label' => 'Phone',
                'field_type' => 'tel',
                'is_required' => false,
                'placeholder' => null,
                'sort_order' => 2,
            ]),
            'company' => new FormFieldDto([
                'field_name' => 'company',
                'label' => 'Company',
                'field_type' => 'text',
                'is_required' => false,
                'placeholder' => null,
                'sort_order' => 3,
            ]),
            'subject' => new FormFieldDto([
                'field_name' => 'subject',
                'label' => 'Subject',
                'field_type' => 'text',
                'is_required' => false,
                'placeholder' => null,
                'sort_order' => 4,
            ]),
            'message' => new FormFieldDto([
                'field_name' => 'message',
                'label' => 'Message',
                'field_type' => 'textarea',
                'is_required' => false,
                'placeholder' => null,
                'sort_order' => 5,
            ]),
        ];
    }

    /**
     * Create a contact form with standard fields.
     *
     * Returns form data + field data arrays ready to be persisted via
     * FormService::createForm() and FormFieldService::createField().
     *
     * Fields: name, email (required), phone, subject, message.
     *
     * @param string $id Form slug/id
     * @param string $name Form display name
     * @return array ['form' => array, 'fields' => array]
     * @since 1.0.1
     */
    public function createContactForm(string $id, string $name): array
    {
        $formData = [
            'name' => $name,
            'type' => 'contact',
            'status' => 'draft',
        ];
        $fields = $this->getStandardFields();
        unset($fields['company']);
        usort($fields, fn($a, $b) => $a->sort_order <=> $b->sort_order);
        $fieldData = [];
        foreach ($fields as $field) {
            $fieldData[] = $field->toArray();
        }
        return ['form' => $formData, 'fields' => $fieldData];
    }

    /**
     * Create a lead form with standard fields plus a company_size dropdown.
     *
     * Returns form data + field data arrays ready to be persisted via
     * FormService::createForm() and FormFieldService::createField().
     *
     * Fields: name, email (required), phone, company, subject, message,
     * company_size (select).
     *
     * @param string $id Form slug/id
     * @param string $name Form display name
     * @return array ['form' => array, 'fields' => array]
     * @since 1.0.1
     */
    public function createLeadForm(string $id, string $name): array
    {
        $formData = [
            'name' => $name,
            'type' => 'lead',
            'status' => 'draft',
        ];
        $fields = $this->getStandardFields();
        $fields[] = new FormFieldDto([
            'field_name' => 'company_size',
            'label' => 'Company Size',
            'field_type' => 'select',
            'is_required' => false,
            'options_json' => json_encode([
                ['value' => '1-10', 'label' => '1-10 employees'],
                ['value' => '11-50', 'label' => '11-50 employees'],
                ['value' => '51-200', 'label' => '51-200 employees'],
                ['value' => '200+', 'label' => '200+ employees'],
            ]),
            'sort_order' => 6,
        ]);
        usort($fields, fn($a, $b) => $a->sort_order <=> $b->sort_order);
        $fieldData = [];
        foreach ($fields as $field) {
            $fieldData[] = $field->toArray();
        }
        return ['form' => $formData, 'fields' => $fieldData];
    }

    private function slugify(string $name): string
    {
        $slug = strtolower(trim($name));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');
        return $slug === '' ? 'form' : $slug;
    }
}
