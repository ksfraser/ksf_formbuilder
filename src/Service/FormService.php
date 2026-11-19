<?php
declare(strict_types=1);

namespace ksfraser\FormBuilder\Service;

use ksfraser\FormBuilder\Dto\FormDto;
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

    private function slugify(string $name): string
    {
        $slug = strtolower(trim($name));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');
        return $slug === '' ? 'form' : $slug;
    }
}
