<?php
declare(strict_types=1);

namespace ksfraser\FormBuilder\Service;

use ksfraser\FormBuilder\Dto\FormDto;
use ksfraser\FormBuilder\Dto\FormFieldDto;
use ksfraser\HTML\HtmlHelper;

/**
 * FormRenderer — generates static HTML forms from form definitions.
 *
 * Produces a self-contained HTML form that can be placed on an external
 * (non-FA) website. The form posts to a configured endpoint URL which
 * should be the FA form submission endpoint (e.g.,
 * https://fa.example.com/modules/ksf_FA_FormBuilder/submit.php).
 *
 * The generated form includes:
 *   - A CSRF token field (for endpoint validation)
 *   - All configured fields with appropriate HTML input types
 *   - Required field markers
 *   - Labels, descriptions, placeholders, and options
 *
 * @BABOK Related: FR-FB-001-005
 * @since 1.0.0
 */
class FormRenderer
{
    /** @var string Endpoint URL the form submits to */
    private string $endpointUrl;

    /** @param string $endpointUrl FA form submission endpoint URL */
    public function __construct(string $endpointUrl)
    {
        $this->endpointUrl = $endpointUrl;
    }

    /**
     * Render a complete static HTML form.
     *
     * @param FormDto $form Form definition
     * @param FormFieldDto[] $fields Form fields sorted by sort_order
     * @param string $csrfToken CSRF token for submission validation
     * @return string Complete HTML document containing the form
     * @since 1.0.0
     */
    public function renderForm(FormDto $form, array $fields, string $csrfToken): string
    {
        $fieldsHtml = '';
        foreach ($fields as $field) {
            $fieldsHtml .= $this->renderField($field);
        }

        $title = HtmlHelper::escape($form->title);
        $description = $form->description !== null
            ? '<p class="form-description">' . HtmlHelper::escape($form->description) . '</p>'
            : '';
        $csrfField = HtmlHelper::csrfField($csrfToken);

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$title}</title>
    <style>
        body {{ font-family: Arial, sans-serif; max-width: 600px; margin: 2rem auto; padding: 0 1rem; }}
        .form-container {{ background: #f9f9f9; padding: 2rem; border-radius: 8px; border: 1px solid #ddd; }}
        .form-group {{ margin-bottom: 1rem; }}
        label {{ display: block; margin-bottom: 0.5rem; font-weight: bold; }}
        input[type="text"], input[type="email"], input[type="number"], input[type="date"], select, textarea {{
            width: 100%; padding: 0.5rem; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box;
        }}
        textarea {{ min-height: 100px; }}
        input[type="checkbox"], input[type="radio"] {{ width: auto; margin-right: 0.5rem; }}
        .required::after {{ content: " *"; color: #d00; }}
        .form-description {{ margin-bottom: 1rem; color: #555; }}
        button[type="submit"] {{ background: #007cba; color: white; padding: 0.75rem 1.5rem; border: none; border-radius: 4px; cursor: pointer; }}
        button[type="submit"]:hover {{ background: #005a87; }}
        .success {{ color: green; margin-top: 1rem; }}
        .error {{ color: red; margin-top: 1rem; }}
    </style>
</head>
<body>
    <div class="form-container">
        <h1>{$title}</h1>
        {$description}
        <form method="POST" action="{$this->endpointUrl}">
            {$csrfField}
            <input type="hidden" name="form_id" value="{$form->id}">
            {$fieldsHtml}
            <button type="submit">{$title}</button>
        </form>
    </div>
</body>
</html>
HTML;
    }

    /**
     * Render a single form field as HTML.
     *
     * @param FormFieldDto $field
     * @return string HTML for the field
     * @since 1.0.0
     */
    private function renderField(FormFieldDto $field): string
    {
        $labelHtml = HtmlHelper::label(
            $field->field_name,
            HtmlHelper::escape($field->label) . ($field->is_required ? ' <span class="required">*</span>' : ''),
            []
        );

        $descHtml = '';
        if ($field->description !== null) {
            $descHtml = '<small class="field-description">' . HtmlHelper::escape($field->description) . '</small>';
        }

        $inputHtml = $this->renderInput($field);

        return '<div class="form-group">' . $labelHtml . $inputHtml . $descHtml . '</div>';
    }

    /**
     * Render the appropriate input element for a field type.
     *
     * @param FormFieldDto $field
     * @return string
     */
    private function renderInput(FormFieldDto $field): string
    {
        $attrs = [
            'id' => $field->field_name,
            'placeholder' => $field->placeholder ?? null,
        ];

        if ($field->is_required) {
            $attrs['required'] = true;
        }

        switch ($field->field_type) {
            case 'email':
                return HtmlHelper::input('email', $field->field_name, $field->default_value, $attrs);
            case 'number':
                return HtmlHelper::input('number', $field->field_name, $field->default_value, $attrs);
            case 'date':
                return HtmlHelper::input('date', $field->field_name, $field->default_value, $attrs);
            case 'textarea':
                return HtmlHelper::textarea($field->field_name, $field->default_value, $attrs);
            case 'select':
            case 'radio':
                $options = $field->getOptions() ?? [];
                return HtmlHelper::select($field->field_name, $options, $field->default_value, $attrs);
            case 'checkbox':
                return HtmlHelper::input('checkbox', $field->field_name, '1', $attrs);
            case 'text':
            default:
                return HtmlHelper::input('text', $field->field_name, $field->default_value, $attrs);
        }
    }
}
