<?php

namespace App\Helpers;

use Illuminate\Support\HtmlString;

/**
 * Minimal drop-in replacement for the (abandoned) laravelcollective/html
 * `Form` facade. Implements only the helpers still used by the Blade views:
 *   - Form::open()
 *   - Form::select()
 *
 * Registered as the `Form` alias in config/app.php so existing
 * `{{ Form::open(...) }}` / `{!! Form::select(...) !!}` calls keep working
 * under Laravel 12 / PHP 8.x without pulling the unmaintained package back in.
 */
class FormHelper
{
    /**
     * Open a form tag, with CSRF token and HTTP method spoofing.
     *
     * Supported options: method, route ([name, ...params] or name), url,
     * action, files (bool), plus any extra HTML attributes (id, class, ...).
     */
    public static function open(array $options = []): HtmlString
    {
        $method = strtoupper($options['method'] ?? 'POST');
        unset($options['method']);

        // Resolve the action URL.
        $action = '';
        if (isset($options['route'])) {
            $route = $options['route'];
            if (is_array($route)) {
                $name = array_shift($route);
                $action = route($name, $route);
            } else {
                $action = route($route);
            }
            unset($options['route']);
        } elseif (isset($options['url'])) {
            $action = url($options['url']);
            unset($options['url']);
        } elseif (isset($options['action'])) {
            $action = $options['action'];
            unset($options['action']);
        }

        // Method spoofing: real form method is GET or POST.
        $append = '';
        $formMethod = $method;
        if (in_array($method, ['PUT', 'PATCH', 'DELETE'], true)) {
            $formMethod = 'POST';
            $append .= '<input type="hidden" name="_method" value="' . e($method) . '">';
        }
        if ($formMethod !== 'GET') {
            $append .= '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
        }

        // File uploads.
        if (! empty($options['files'])) {
            $options['enctype'] = 'multipart/form-data';
        }
        unset($options['files']);

        $attrs = 'method="' . e($formMethod) . '" action="' . e($action) . '" accept-charset="UTF-8"';
        foreach ($options as $key => $value) {
            if ($value === null || $value === false) {
                continue;
            }
            $attrs .= ' ' . $key . '="' . e($value) . '"';
        }

        return new HtmlString('<form ' . $attrs . '>' . $append);
    }

    /**
     * Close a form tag.
     */
    public static function close(): HtmlString
    {
        return new HtmlString('</form>');
    }

    /**
     * Build a <select> element.
     *
     * @param  string  $name
     * @param  iterable  $list      value => label pairs
     * @param  mixed  $selected     currently selected value(s)
     * @param  array  $attributes   HTML attributes for the <select>
     */
    public static function select($name, $list = [], $selected = null, array $attributes = []): HtmlString
    {
        $selectedValues = is_array($selected) ? $selected : [$selected];
        $selectedValues = array_map(static fn ($v) => (string) $v, $selectedValues);

        $attrs = 'name="' . e($name) . '"';
        foreach ($attributes as $key => $value) {
            if ($value === null || $value === false) {
                continue;
            }
            $attrs .= ' ' . $key . '="' . e($value) . '"';
        }

        $html = '<select ' . $attrs . '>';
        foreach ($list as $value => $label) {
            // Support nested option groups (value => array of options).
            if (is_array($label)) {
                $html .= '<optgroup label="' . e($value) . '">';
                foreach ($label as $optValue => $optLabel) {
                    $html .= self::option($optValue, $optLabel, $selectedValues);
                }
                $html .= '</optgroup>';
                continue;
            }
            $html .= self::option($value, $label, $selectedValues);
        }
        $html .= '</select>';

        return new HtmlString($html);
    }

    /**
     * Render a single <option> element.
     */
    protected static function option($value, $label, array $selectedValues): string
    {
        $isSelected = in_array((string) $value, $selectedValues, true) ? ' selected' : '';

        return '<option value="' . e($value) . '"' . $isSelected . '>' . e($label) . '</option>';
    }
}
