<?php

namespace Growfund\Supports;

defined( 'ABSPATH' ) || exit;

/**
 * Plain HTML form fields for the checkout pages.
 *
 * These are ordinary inputs and selects with no styling of their own: the site's theme draws them. Each
 * field is a label, the control and a place for its message. Growfund only adds layout classes.
 *
 * @since 1.2.0
 */
class CheckoutField
{
    /**
     * A one-line input.
     *
     * @param array $args name, label, value, id, type, placeholder, autocomplete, error, hint
     */
    public static function text(array $args)
    {
        $args = static::defaults($args);

        static::open($args);
        printf(
            '<input type="%1$s" class="growfund-input" name="%2$s" id="%3$s" value="%4$s"%5$s%6$s%7$s%8$s />',
            esc_attr($args['type'] ?: 'text'),
            esc_attr($args['name']),
            esc_attr($args['id']),
            esc_attr((string) $args['value']),
            $args['placeholder'] !== '' ? ' placeholder="' . esc_attr($args['placeholder']) . '"' : '',
            $args['autocomplete'] !== '' ? ' autocomplete="' . esc_attr($args['autocomplete']) . '"' : '',
            $args['inputmode'] !== '' ? ' inputmode="' . esc_attr($args['inputmode']) . '"' : '',
            static::aria($args) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
        );
        static::close($args);
    }

    /**
     * A drop-down list.
     *
     * @param array $args name, label, value, id, placeholder, autocomplete, error, options (value and label pairs), data
     */
    public static function select(array $args)
    {
        $args = static::defaults($args);

        static::open($args);

        $data = '';
        foreach ((array) $args['data'] as $key => $value) {
            $data .= ' data-' . esc_attr($key) . '="' . esc_attr((string) $value) . '"';
        }

        printf(
            '<select class="growfund-input" name="%1$s" id="%2$s"%3$s%4$s%5$s>',
            esc_attr($args['name']),
            esc_attr($args['id']),
            $args['autocomplete'] !== '' ? ' autocomplete="' . esc_attr($args['autocomplete']) . '"' : '',
            $data, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above.
            static::aria($args) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
        );

        if ($args['placeholder'] !== '') {
            printf('<option value="">%s</option>', esc_html($args['placeholder']));
        }

        foreach ((array) $args['options'] as $option) {
            $value = (string) ($option['value'] ?? '');

            if ($value === '') {
                continue;
            }

            printf(
                '<option value="%1$s"%2$s>%3$s</option>',
                esc_attr($value),
                selected((string) $args['value'], $value, false),
                esc_html($option['label'] ?? $value)
            );
        }

        echo '</select>';
        static::close($args);
    }

    /**
     * A multi-line input.
     *
     * @param array $args name, label, value, id, placeholder, error
     */
    public static function textarea(array $args)
    {
        $args = static::defaults($args);

        static::open($args);
        printf(
            '<textarea class="growfund-input" name="%1$s" id="%2$s" rows="3"%3$s%5$s>%4$s</textarea>',
            esc_attr($args['name']),
            esc_attr($args['id']),
            $args['placeholder'] !== '' ? ' placeholder="' . esc_attr($args['placeholder']) . '"' : '',
            esc_textarea((string) $args['value']),
            static::aria($args) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
        );
        static::close($args);
    }

    /**
     * A tick box. The label may hold links, so it is allowed the same HTML a post is.
     *
     * @param array $args name, label, id, checked, error, value
     */
    public static function checkbox(array $args)
    {
        $args = static::defaults($args);

        echo '<div class="growfund-field-check">';
        printf(
            '<label><input type="checkbox" class="growfund-input" name="%1$s" id="%2$s" value="%3$s"%4$s /> <span>%5$s</span></label>',
            esc_attr($args['name']),
            esc_attr($args['id']),
            esc_attr($args['value'] !== '' ? (string) $args['value'] : '1'),
            checked(!empty($args['checked']), true, false),
            wp_kses_post($args['label'])
        );

        if ($args['error'] !== '') {
            printf('<span class="growfund-form-error">%s</span>', esc_html($args['error']));
        }

        echo '</div>';
    }

    /**
     * @param array $args
     *
     * @return array
     */
    protected static function defaults(array $args)
    {
        $args = array_merge([
            'name'         => '',
            'label'        => '',
            'value'        => '',
            'id'           => '',
            'type'         => 'text',
            'placeholder'  => '',
            'autocomplete' => '',
            'inputmode'    => '',
            'error'        => '',
            'hint'         => '',
            'options'      => [],
            'data'         => [],
            'checked'      => false,
        ], $args);

        if ($args['id'] === '') {
            $args['id'] = 'growfund-co-' . trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($args['name'])), '-');
        }

        return $args;
    }

    /**
     * aria attributes for a control with a message: it is invalid, and the message describes it.
     */
    protected static function aria(array $args)
    {
        if ($args['error'] === '') {
            return '';
        }

        return ' aria-invalid="true" aria-describedby="' . esc_attr($args['id']) . '-error"';
    }

    protected static function open(array $args)
    {

        echo '<div class="growfund-field">';

        if ($args['label'] !== '') {
            printf('<label class="growfund-field-label" for="%1$s">%2$s</label>', esc_attr($args['id']), esc_html($args['label']));
        }
    }

    protected static function close(array $args)
    {
        if ($args['hint'] !== '') {
            printf('<span class="growfund-field-hint">%s</span>', esc_html($args['hint']));
        }

        if ($args['error'] !== '') {
            printf('<span class="growfund-form-error" id="%1$s-error" role="alert">%2$s</span>', esc_attr($args['id']), esc_html($args['error']));
        }

        echo '</div>';
    }
}
