<?php
/**
 * Каталог витрины из товаров WooCommerce.
 */

// Поле «Показывать на главной» в форме добавления категории
add_action('product_cat_add_form_fields', function () {
    ?>
    <div class="form-field">
        <label for="show_on_home">
            <input type="checkbox" name="show_on_home" id="show_on_home" value="1">
            Показывать на главной
        </label>
        <p>Категория появится в блоке категорий на главной странице.</p>
    </div>
    <?php
});

// Поле в форме редактирования категории
add_action('product_cat_edit_form_fields', function ($term) {
    $checked = get_term_meta($term->term_id, 'show_on_home', true) === '1';
    ?>
    <tr class="form-field">
        <th scope="row"><label for="show_on_home">Показывать на главной</label></th>
        <td>
            <label>
                <input type="checkbox" name="show_on_home" id="show_on_home" value="1" <?php checked($checked); ?>>
                Да, показывать в блоке категорий на главной
            </label>
        </td>
    </tr>
    <?php
});

// Сохранение при создании
add_action('created_product_cat', function ($term_id) {
    if (!isset($_POST['show_on_home'])) {
        delete_term_meta($term_id, 'show_on_home');
        return;
    }
    update_term_meta($term_id, 'show_on_home', '1');
});

// Сохранение при редактировании
add_action('edited_product_cat', function ($term_id) {
    if (!isset($_POST['show_on_home'])) {
        delete_term_meta($term_id, 'show_on_home');
        return;
    }
    update_term_meta($term_id, 'show_on_home', '1');
});

// Выпадающий список «Бейдж» в блоке «Общие» карточки товара
add_action('woocommerce_process_product_meta', function ($post_id) {
    if (!isset($_POST['_magazin_badge'])) return;
    $value = wc_clean(wp_unslash($_POST['_magazin_badge']));
    if (in_array($value, ['', 'hit', 'new'], true)) {
        update_post_meta($post_id, '_magazin_badge', $value);
    }
});

$render_badge = function () {
    woocommerce_wp_select([
        'id'          => '_magazin_badge',
        'label'       => 'Бейдж',
        'description' => 'Хит / Новинка',
        'desc_tip'    => true,
        'options'     => ['' => '— нет —', 'hit' => 'Хит', 'new' => 'Новинка'],
    ]);
};
add_action('woocommerce_product_options_general_product_data', $render_badge);
add_action('woocommerce_product_options_advanced', $render_badge);