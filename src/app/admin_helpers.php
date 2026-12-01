<?php
/**
 * Ajutoare pentru sabloanele din administrare (campuri de formular, etichete de status).
 * Toate functiile escapeaza valorile primite.
 */
declare(strict_types=1);

use Fumuri\Services\Orders;

/** Atribute HTML dintr-un array asociativ. */
function attrs(array $a): string
{
    $out = '';
    foreach ($a as $k => $v) {
        if ($v === false || $v === null) {
            continue;
        }
        $out .= $v === true ? ' ' . e($k) : ' ' . e($k) . '="' . e($v) . '"';
    }
    return $out;
}

/**
 * Camp text / numar / email / data. $opt: type, hint, required, placeholder, attrs[], suffix
 */
function f_input(string $name, string $label, mixed $value = '', array $opt = []): string
{
    $id = $opt['id'] ?? 'f-' . preg_replace('/[^a-z0-9]+/i', '-', $name);
    $type = $opt['type'] ?? 'text';
    $a = ($opt['attrs'] ?? []) + ['required' => !empty($opt['required']), 'placeholder' => $opt['placeholder'] ?? null];
    $h = '<div class="field' . (!empty($opt['class']) ? ' ' . e($opt['class']) : '') . '"><label for="' . e($id) . '">' . e($label) . (!empty($opt['required']) ? ' <span class="req">*</span>' : '') . '</label>';
    $input = '<input type="' . e($type) . '" id="' . e($id) . '" name="' . e($name) . '" value="' . e($value) . '"' . attrs($a) . '>';
    $h .= !empty($opt['suffix']) ? '<div class="input-suffix">' . $input . '<span>' . e($opt['suffix']) . '</span></div>' : $input;
    if (!empty($opt['hint'])) {
        $h .= '<p class="hint">' . e($opt['hint']) . '</p>';
    }
    return $h . '</div>';
}

function f_textarea(string $name, string $label, mixed $value = '', array $opt = []): string
{
    $id = 'f-' . preg_replace('/[^a-z0-9]+/i', '-', $name);
    $a = ($opt['attrs'] ?? []) + ['rows' => $opt['rows'] ?? 4, 'required' => !empty($opt['required'])];
    $h = '<div class="field' . (!empty($opt['class']) ? ' ' . e($opt['class']) : '') . '"><label for="' . e($id) . '">' . e($label) . '</label>'
        . '<textarea id="' . e($id) . '" name="' . e($name) . '"' . attrs($a) . '>' . e($value) . '</textarea>';
    if (!empty($opt['hint'])) {
        $h .= '<p class="hint">' . e($opt['hint']) . '</p>';
    }
    return $h . '</div>';
}

/** @param array<string|int,string> $options valoare => eticheta */
function f_select(string $name, string $label, array $options, mixed $value = '', array $opt = []): string
{
    $id = 'f-' . preg_replace('/[^a-z0-9]+/i', '-', $name);
    $h = '<div class="field' . (!empty($opt['class']) ? ' ' . e($opt['class']) : '') . '"><label for="' . e($id) . '">' . e($label) . '</label><select id="' . e($id) . '" name="' . e($name) . '"' . attrs($opt['attrs'] ?? []) . '>';
    foreach ($options as $v => $l) {
        $h .= '<option value="' . e($v) . '"' . ((string)$v === (string)$value ? ' selected' : '') . '>' . e($l) . '</option>';
    }
    $h .= '</select>';
    if (!empty($opt['hint'])) {
        $h .= '<p class="hint">' . e($opt['hint']) . '</p>';
    }
    return $h . '</div>';
}

/** Bifa (trimite 1 cand este bifata; campul ascuns asigura valoarea 0). */
function f_check(string $name, string $label, mixed $checked = false, ?string $hint = null, ?string $id = null): string
{
    $id ??= 'f-' . preg_replace('/[^a-z0-9]+/i', '-', $name);
    return '<div class="field field--check"><input type="hidden" name="' . e($name) . '" value="0">'
        . '<label class="check" for="' . e($id) . '"><input type="checkbox" id="' . e($id) . '" name="' . e($name) . '" value="1"' . ($checked ? ' checked' : '') . '> <span>' . e($label)
        . ($hint ? '<small>' . e($hint) . '</small>' : '') . '</span></label></div>';
}

/** Valoare pentru input datetime-local. */
function dt_local(?string $sql): string
{
    return $sql ? date('Y-m-d\TH:i', strtotime($sql)) : '';
}

/** Suma in lei pentru campuri de formular (fara "lei"): 17500 -> "175", 4150 -> "41,50". */
function lei(int|string|null $cents): string
{
    if ($cents === null || $cents === '') {
        return '';
    }
    return money((int)$cents, false);
}

function status_badge(string $status): string
{
    return '<span class="badge badge--' . e($status) . '">' . e(Orders::STATUSES[$status] ?? $status) . '</span>';
}

function pay_badge(string $status): string
{
    return '<span class="badge badge--pay-' . e($status) . '">' . e(Orders::PAYMENT_STATUSES[$status] ?? $status) . '</span>';
}

function yesno(mixed $v, string $yes = 'Activ', string $no = 'Inactiv'): string
{
    return $v ? '<span class="badge badge--on">' . e($yes) . '</span>' : '<span class="badge badge--off">' . e($no) . '</span>';
}

/** Formular cu un singur buton (actiuni POST in tabele: stergere, comutare). */
function post_button(string $action, string $label, array $opt = []): string
{
    $confirm = isset($opt['confirm']) ? ' data-confirm="' . e($opt['confirm']) . '"' : '';
    $class = $opt['class'] ?? 'btn btn--sm';
    $hidden = '';
    foreach (($opt['fields'] ?? []) as $k => $v) {
        $hidden .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    }
    return '<form method="post" action="' . e($action) . '" class="inline"' . $confirm . '>' . csrf_field() . $hidden
        . '<button type="submit" class="' . e($class) . '">' . e($label) . '</button></form>';
}

/** Data si ora scurte pentru tabele: 23.12.2026 14:05 */
function dmy(?string $sql, bool $time = true): string
{
    if (!$sql) {
        return '—';
    }
    return date($time ? 'd.m.Y H:i' : 'd.m.Y', strtotime($sql));
}
