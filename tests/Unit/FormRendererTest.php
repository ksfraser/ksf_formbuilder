<?php
declare(strict_types=1);

namespace Tests\Unit;

use ksfraser\FormBuilder\Dto\FormDto;
use ksfraser\FormBuilder\Dto\FormFieldDto;
use ksfraser\FormBuilder\Service\FormRenderer;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-FB-001-005-001
 * @since 1.0.0
 */
class FormRendererTest extends TestCase
{
    private FormRenderer $renderer;

    protected function setUp(): void
    {
        $this->renderer = new FormRenderer('https://example.com/modules/ksf_FA_FormBuilder/submit.php');
    }

    public function testRenderFormReturnsCompleteHtml(): void
    {
        $form = new FormDto([
            'id'          => 1,
            'name'        => 'Contact Form',
            'title'       => 'Contact Us',
            'description' => 'Please fill out this form',
            'status'      => 'active',
        ]);

        $fields = [
            new FormFieldDto([
                'form_id'    => 1,
                'field_name' => 'name',
                'label'      => 'Your Name',
                'field_type' => 'text',
                'is_required'=> true,
                'sort_order' => 1,
            ]),
            new FormFieldDto([
                'form_id'    => 1,
                'field_name' => 'email',
                'label'      => 'Email',
                'field_type' => 'email',
                'is_required'=> true,
                'sort_order' => 2,
            ]),
        ];

        $html = $this->renderer->renderForm($form, $fields, 'test-csrf-token');

        $this->assertStringContainsString('<html', $html);
        $this->assertStringContainsString('Contact Us', $html);
        $this->assertStringContainsString('Please fill out this form', $html);
        $this->assertStringContainsString('name="name"', $html);
        $this->assertStringContainsString('name="email"', $html);
        $this->assertStringContainsString('type="email"', $html);
        $this->assertStringContainsString('csrf_token', $html);
        $this->assertStringContainsString('form_id', $html);
        $this->assertStringContainsString('https://example.com/modules/ksf_FA_FormBuilder/submit.php', $html);
        $this->assertStringContainsString('method="POST"', $html);
    }

    public function testRenderFormIncludesCsrfField(): void
    {
        $form = new FormDto(['id' => 1, 'title' => 'Test']);
        $html = $this->renderer->renderForm($form, [], 'my-csrf-123');

        $this->assertStringContainsString('name="csrf_token"', $html);
        $this->assertStringContainsString('value="my-csrf-123"', $html);
    }

    public function testRenderFormIncludesFormId(): void
    {
        $form = new FormDto(['id' => 42, 'title' => 'Test']);
        $html = $this->renderer->renderForm($form, [], 'token');

        $this->assertStringContainsString('name="form_id"', $html);
        $this->assertStringContainsString('value="42"', $html);
    }

    public function testRenderSelectField(): void
    {
        $form = new FormDto(['id' => 1, 'title' => 'Test']);
        $fields = [
            new FormFieldDto([
                'form_id'     => 1,
                'field_name'  => 'color',
                'label'       => 'Color',
                'field_type'  => 'select',
                'options_json'=> json_encode(['red' => 'Red', 'blue' => 'Blue']),
                'default_value'=> 'blue',
                'sort_order'  => 1,
            ]),
        ];

        $html = $this->renderer->renderForm($form, $fields, 'token');

        $this->assertStringContainsString('name="color"', $html);
        $this->assertStringContainsString('selected', $html);
    }

    public function testRenderCheckboxField(): void
    {
        $form = new FormDto(['id' => 1, 'title' => 'Test']);
        $fields = [
            new FormFieldDto([
                'form_id'     => 1,
                'field_name'  => 'agree',
                'label'       => 'I agree',
                'field_type'  => 'checkbox',
                'sort_order'  => 1,
            ]),
        ];

        $html = $this->renderer->renderForm($form, $fields, 'token');

        $this->assertStringContainsString('type="checkbox"', $html);
        $this->assertStringContainsString('name="agree"', $html);
    }

    public function testRenderTextareaField(): void
    {
        $form = new FormDto(['id' => 1, 'title' => 'Test']);
        $fields = [
            new FormFieldDto([
                'form_id'     => 1,
                'field_name'  => 'message',
                'label'       => 'Message',
                'field_type'  => 'textarea',
                'sort_order'  => 1,
            ]),
        ];

        $html = $this->renderer->renderForm($form, $fields, 'token');

        $this->assertStringContainsString('<textarea', $html);
        $this->assertStringContainsString('name="message"', $html);
    }

    public function testRenderRequiredFieldMarker(): void
    {
        $form = new FormDto(['id' => 1, 'title' => 'Test']);
        $fields = [
            new FormFieldDto([
                'form_id'     => 1,
                'field_name'  => 'name',
                'label'       => 'Name',
                'field_type'  => 'text',
                'is_required' => true,
                'sort_order'  => 1,
            ]),
        ];

        $html = $this->renderer->renderForm($form, $fields, 'token');

        $this->assertStringContainsString('<span class="required">*</span>', $html);
    }

    public function testRenderFormEscapesTitle(): void
    {
        $form = new FormDto(['id' => 1, 'title' => '<script>alert("xss")</script>']);
        $html = $this->renderer->renderForm($form, [], 'token');

        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    public function testRenderNumberField(): void
    {
        $form = new FormDto(['id' => 1, 'title' => 'Test']);
        $fields = [
            new FormFieldDto([
                'form_id'     => 1,
                'field_name'  => 'age',
                'label'       => 'Age',
                'field_type'  => 'number',
                'sort_order'  => 1,
            ]),
        ];

        $html = $this->renderer->renderForm($form, $fields, 'token');

        $this->assertStringContainsString('type="number"', $html);
        $this->assertStringContainsString('name="age"', $html);
    }

    public function testRenderDateField(): void
    {
        $form = new FormDto(['id' => 1, 'title' => 'Test']);
        $fields = [
            new FormFieldDto([
                'form_id'     => 1,
                'field_name'  => 'dob',
                'label'       => 'Date of Birth',
                'field_type'  => 'date',
                'sort_order'  => 1,
            ]),
        ];

        $html = $this->renderer->renderForm($form, $fields, 'token');

        $this->assertStringContainsString('type="date"', $html);
        $this->assertStringContainsString('name="dob"', $html);
    }
}
