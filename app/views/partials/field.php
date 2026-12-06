<?php
/**
 * Form field: label, control, hint and error wired together for screen readers.
 *
 * partial('field', [
 *   'name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => $old['email'] ?? '',
 *   'error' => $errors['email'] ?? null, 'hint' => '...', 'required' => true,
 *   'attrs' => ['autocomplete' => 'email'],          // extra attributes for the control
 *   'options' => ['value' => 'Label'],               // for type "select"
 * ]);
 */
$type = $type ?? 'text';
$id = $id ?? 'field-' . preg_replace('/[^a-z0-9_-]/i', '-', $name);
$error = $error ?? null;
$hint = $hint ?? null;
$required = $required ?? false;
$attrs = $attrs ?? [];
$value = $value ?? '';
$describedBy = trim(($hint ? $id . '-hint ' : '') . $id . '-error');
$attrString = '';
foreach ($attrs as $attr => $attrValue) {
    if ($attrValue === true) {
        $attrString .= ' ' . e($attr);
    } elseif ($attrValue !== false && $attrValue !== null) {
        $attrString .= ' ' . e($attr) . '="' . e($attrValue) . '"';
    }
}
$common = 'id="' . e($id) . '" name="' . e($name) . '" aria-describedby="' . e($describedBy) . '"'
    . ($error ? ' aria-invalid="true"' : '') . ($required ? ' required' : '') . $attrString;
?>
<div class="field <?= e($class ?? '') ?>">
    <label class="field__label" for="<?= e($id) ?>"><?= e($label) ?><?php if (!$required && empty($hideOptional)): ?> <span class="field__optional">(optional)</span><?php endif; ?></label>
    <?php if ($type === 'textarea'): ?>
        <textarea class="textarea" <?= $common ?>><?= e($value) ?></textarea>
    <?php elseif ($type === 'select'): ?>
        <select class="select" <?= $common ?>>
            <?php if (isset($placeholder)): ?><option value=""><?= e($placeholder) ?></option><?php endif; ?>
            <?php foreach ($options as $optionValue => $optionLabel): ?>
                <option value="<?= e($optionValue) ?>" <?= (string) $optionValue === (string) $value ? 'selected' : '' ?>><?= e($optionLabel) ?></option>
            <?php endforeach; ?>
        </select>
    <?php else: ?>
        <input class="input" type="<?= e($type) ?>" <?= $type !== 'password' && $type !== 'file' ? 'value="' . e($value) . '"' : '' ?> <?= $common ?>>
    <?php endif; ?>
    <?php if ($hint): ?><span class="field__hint" id="<?= e($id) ?>-hint"><?= e($hint) ?></span><?php endif; ?>
    <span class="field__error" id="<?= e($id) ?>-error" data-error-for="<?= e($name) ?>"><?php if ($error): ?><?= icon('alert', 'icon--sm') ?><?= e($error) ?><?php endif; ?></span>
</div>
