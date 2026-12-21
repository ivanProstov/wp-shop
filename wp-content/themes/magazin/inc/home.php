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

// Сохранение при редактировании 1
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

const MAGAZIN_HOME_BENEFIT_ICONS = ['truck', 'shield', 'refresh', 'wallet'];

function magazin_home_defaults(): array {
    return [
        'hero_eyebrow' => 'Новая коллекция 2026',
        'hero_title' => 'Техника и экипировка,',
        'hero_accent' => 'которую хочется носить',
        'hero_text' => 'Кроссовки, часы, наушники и рюкзаки проверенных брендов. Быстрая доставка по Беларуси, 14 дней на возврат и гарантия на каждый товар.',
        'hero_primary_label' => 'Смотреть каталог',
        'hero_primary_url' => magazin_url('catalog'),
        'hero_secondary_label' => 'Хиты продаж',
        'hero_secondary_url' => '#hits',
        'stats' => [
            ['value' => '24', 'label' => 'товара в каталоге'],
            ['value' => 'от 99 BYN', 'label' => 'цены без наценок'],
            ['value' => '14 дней', 'label' => 'на возврат'],
        ],
        'hero_products' => [0, 0, 0],
        'categories_title' => 'Категории',
        'categories_link' => 'Весь каталог →',
        'hits_title' => 'Хиты продаж',
        'hits_link' => 'Смотреть все →',
        'hits_url' => add_query_arg('sort', 'popular', magazin_url('catalog')),
        'hits_products' => [],
        'promo_eyebrow' => 'Распродажа',
        'promo_title' => 'Скидки до −20% на избранные модели',
        'promo_text' => 'Успейте купить любимые кроссовки, часы и наушники по выгодной цене.',
        'promo_label' => 'Товары со скидкой',
        'promo_url' => add_query_arg('sort', 'discount', magazin_url('catalog')),
        'promo_image' => 0,
        'new_title' => 'Новинки',
        'new_link' => 'Смотреть все →',
        'new_url' => add_query_arg('sort', 'new', magazin_url('catalog')),
        'new_products' => [],
        'benefits' => [
            ['title' => 'Бесплатная доставка', 'text' => 'При заказе от 300 BYN по всей Беларуси'],
            ['title' => 'Гарантия до 12 месяцев', 'text' => 'Официальная гарантия на всю технику'],
            ['title' => '14 дней на возврат', 'text' => 'Вернём деньги, если товар не подошёл'],
            ['title' => 'Оплата при получении', 'text' => 'Картой или наличными курьеру'],
        ],
    ];
}

function magazin_home_settings(): array {
    $saved = get_option('magazin_home', []);
    if (!is_array($saved)) {
        $saved = [];
    }
    $settings = array_replace_recursive(magazin_home_defaults(), $saved);
    $settings['hero_products'] = array_pad(array_map('absint', (array) ($saved['hero_products'] ?? [])), 3, 0);
    $settings['hero_products'] = array_slice($settings['hero_products'], 0, 3);
    $settings['hits_products'] = array_values(array_filter(array_map('absint', (array) ($settings['hits_products'] ?? []))));
    $settings['new_products'] = array_values(array_filter(array_map('absint', (array) ($settings['new_products'] ?? []))));
    $settings['stats'] = array_slice(array_values((array) $settings['stats']), 0, 3);
    $settings['benefits'] = array_slice(array_values((array) $settings['benefits']), 0, 4);
    return $settings;
}

function magazin_home_product_choices(): array {
    if (!function_exists('wc_get_products')) {
        return [];
    }
    $choices = [];
    foreach (wc_get_products(['status' => 'publish', 'limit' => -1, 'orderby' => 'title', 'order' => 'ASC', 'return' => 'objects']) as $product) {
        $choices[$product->get_id()] = $product->get_name();
    }
    return $choices;
}

function magazin_home_products_by_ids(array $ids): array {
    $products = [];
    foreach ($ids as $id) {
        $product = function_exists('wc_get_product') ? wc_get_product((int) $id) : null;
        if ($product instanceof WC_Product && $product->get_status() === 'publish') {
            $products[] = $product;
        }
    }
    return $products;
}

function magazin_home_auto_products(string $kind): array {
    if (!function_exists('wc_get_products')) {
        return [];
    }
    $products = wc_get_products([
        'status' => 'publish',
        'limit' => -1,
        'orderby' => 'date',
        'order' => 'DESC',
        'return' => 'objects',
    ]);
    if ($kind === 'new') {
        $picked = [];
        foreach ($products as $product) {
            if (get_post_meta($product->get_id(), '_magazin_badge', true) === 'new') {
                $picked[] = $product;
            }
            if (count($picked) === 4) {
                break;
            }
        }
        return $picked;
    }

    $hits = [];
    $rated = [];
    foreach ($products as $product) {
        if (get_post_meta($product->get_id(), '_magazin_badge', true) === 'hit') {
            $hits[] = $product;
            continue;
        }
        if ((float) $product->get_average_rating() >= 4.7) {
            $rated[] = $product;
        }
    }
    return array_slice(array_merge($hits, $rated), 0, 8);
}

function magazin_home_section_products(array $ids, string $kind): array {
    $selected = magazin_home_products_by_ids($ids);
    return $selected !== [] ? array_slice($selected, 0, 12) : magazin_home_auto_products($kind);
}

function magazin_home_effective_hero_ids(array $settings): array {
    $ids = array_map('absint', $settings['hero_products'] ?? []);
    if (array_filter($ids)) {
        return array_pad(array_slice($ids, 0, 3), 3, 0);
    }
    $resolved = [];
    foreach (['runa-air', 'sonora-x2', 'kairon-chrono'] as $slug) {
        $post = get_page_by_path($slug, OBJECT, 'product');
        $resolved[] = $post instanceof WP_Post ? (int) $post->ID : 0;
    }
    return $resolved;
}

function magazin_home_hero_card(int $id, string $class): void {
    $product = $id && function_exists('wc_get_product') ? wc_get_product($id) : null;
    if (!($product instanceof WC_Product)) {
        return;
    }
    $fallbacks = [
        'runa-air' => 'sneakers/runa-air-0.webp',
        'sonora-x2' => 'headphones/sonora-x2-0.webp',
        'kairon-chrono' => 'watches/kairon-chrono-0.webp',
    ];
    $image = wp_get_attachment_image_url($product->get_image_id(), 'large');
    if (!$image && isset($fallbacks[$product->get_slug()])) {
        $image = magazin_img($fallbacks[$product->get_slug()]);
    }
    if (!$image) {
        return;
    }
    ?>
    <a class="hero-card <?php echo esc_attr($class); ?>" href="<?php echo esc_url(get_permalink($product->get_id())); ?>" tabindex="-1"><img src="<?php echo esc_url($image); ?>" alt="" width="800" height="600"></a>
    <?php
}

function magazin_home_sanitize(array $post): array {
    $text = static function ($value): string {
        return sanitize_text_field((string) $value);
    };
    $url = static function ($value): string {
        $value = trim((string) $value);
        if ($value === '' || $value[0] === '#') {
            return sanitize_text_field($value);
        }
        return esc_url_raw($value);
    };
    $stats = [];
    foreach (array_slice((array) ($post['stats'] ?? []), 0, 3) as $row) {
        $row = is_array($row) ? $row : [];
        $stats[] = ['value' => $text($row['value'] ?? ''), 'label' => $text($row['label'] ?? '')];
    }
    $benefits = [];
    foreach (array_slice((array) ($post['benefits'] ?? []), 0, 4) as $row) {
        $row = is_array($row) ? $row : [];
        $benefits[] = ['title' => $text($row['title'] ?? ''), 'text' => $text($row['text'] ?? '')];
    }
    $hero_products = [];
    for ($i = 0; $i < 3; $i++) {
        $hero_products[] = absint($post['hero_products'][$i] ?? 0);
    }
    $ids = static function ($key) use ($post): array {
        $raw = $post[$key] ?? [];
        if (!is_array($raw)) {
            $raw = [$raw];
        }
        return array_values(array_filter(array_map('absint', $raw)));
    };

    return [
        'hero_eyebrow' => $text($post['hero_eyebrow'] ?? ''),
        'hero_title' => $text($post['hero_title'] ?? ''),
        'hero_accent' => $text($post['hero_accent'] ?? ''),
        'hero_text' => sanitize_textarea_field((string) ($post['hero_text'] ?? '')),
        'hero_primary_label' => $text($post['hero_primary_label'] ?? ''),
        'hero_primary_url' => $url($post['hero_primary_url'] ?? ''),
        'hero_secondary_label' => $text($post['hero_secondary_label'] ?? ''),
        'hero_secondary_url' => $url($post['hero_secondary_url'] ?? ''),
        'stats' => $stats,
        'hero_products' => $hero_products,
        'categories_title' => $text($post['categories_title'] ?? ''),
        'categories_link' => $text($post['categories_link'] ?? ''),
        'hits_title' => $text($post['hits_title'] ?? ''),
        'hits_link' => $text($post['hits_link'] ?? ''),
        'hits_url' => $url($post['hits_url'] ?? ''),
        'hits_products' => $ids('hits_products'),
        'promo_eyebrow' => $text($post['promo_eyebrow'] ?? ''),
        'promo_title' => $text($post['promo_title'] ?? ''),
        'promo_text' => sanitize_textarea_field((string) ($post['promo_text'] ?? '')),
        'promo_label' => $text($post['promo_label'] ?? ''),
        'promo_url' => $url($post['promo_url'] ?? ''),
        'promo_image' => absint($post['promo_image'] ?? 0),
        'new_title' => $text($post['new_title'] ?? ''),
        'new_link' => $text($post['new_link'] ?? ''),
        'new_url' => $url($post['new_url'] ?? ''),
        'new_products' => $ids('new_products'),
        'benefits' => $benefits,
    ];
}

function magazin_home_register_admin(): void {
    add_theme_page('Главная страница', 'Главная', 'edit_theme_options', 'magazin-home', 'magazin_home_admin_page');
}
add_action('admin_menu', 'magazin_home_register_admin');

function magazin_home_save(): void {
    if (!isset($_POST['magazin_home_save'])) {
        return;
    }
    if (!current_user_can('edit_theme_options')) {
        return;
    }
    check_admin_referer('magazin_home');
    update_option('magazin_home', magazin_home_sanitize($_POST));
    wp_safe_redirect(add_query_arg('updated', '1', admin_url('themes.php?page=magazin-home')));
    exit;
}
add_action('admin_init', 'magazin_home_save');

function magazin_home_admin_assets(string $hook): void {
    if ($hook !== 'appearance_page_magazin-home') {
        return;
    }
    wp_enqueue_media();
}
add_action('admin_enqueue_scripts', 'magazin_home_admin_assets');

function magazin_home_admin_page(): void {
    if (!current_user_can('edit_theme_options')) {
        return;
    }
    $settings = magazin_home_settings();
    $choices = magazin_home_product_choices();
    $hero_ids = magazin_home_effective_hero_ids($settings);
    $hero_labels = ['Большое фото', 'Верхнее фото', 'Нижнее фото'];
    $promo_preview = $settings['promo_image'] ? wp_get_attachment_image((int) $settings['promo_image'], 'medium', false, ['style' => 'max-width:220px;height:auto;border-radius:12px']) : '';
    ?>
    <div class="wrap">
      <h1>Главная страница</h1>
      <?php if (isset($_GET['updated'])) : ?><div class="notice notice-success is-dismissible"><p>Главная страница сохранена.</p></div><?php endif; ?>
      <p>Тексты, ссылки, фото и подборки товаров. Какие категории попадут в блок «Категории», задаётся в карточке категории галочкой «Показывать на главной». Бейджи «Хит» и «Новинка» задаются в карточке товара и используются, если подборка ниже не выбрана вручную.</p>
      <form method="post">
        <?php wp_nonce_field('magazin_home'); ?>
        <h2>Первый экран</h2>
        <table class="form-table" role="presentation">
          <tr><th scope="row"><label for="hero_eyebrow">Надзаголовок</label></th><td><input class="regular-text" id="hero_eyebrow" name="hero_eyebrow" value="<?php echo esc_attr($settings['hero_eyebrow']); ?>"></td></tr>
          <tr><th scope="row"><label for="hero_title">Заголовок</label></th><td><input class="regular-text" id="hero_title" name="hero_title" value="<?php echo esc_attr($settings['hero_title']); ?>"></td></tr>
          <tr><th scope="row"><label for="hero_accent">Акцентная часть</label></th><td><input class="regular-text" id="hero_accent" name="hero_accent" value="<?php echo esc_attr($settings['hero_accent']); ?>"><p class="description">Выводится цветом акцента сразу после заголовка.</p></td></tr>
          <tr><th scope="row"><label for="hero_text">Текст</label></th><td><textarea class="large-text" rows="3" id="hero_text" name="hero_text"><?php echo esc_textarea($settings['hero_text']); ?></textarea></td></tr>
          <tr><th scope="row">Основная кнопка</th><td><input class="regular-text" name="hero_primary_label" value="<?php echo esc_attr($settings['hero_primary_label']); ?>" placeholder="Текст"> <input class="regular-text" name="hero_primary_url" value="<?php echo esc_attr($settings['hero_primary_url']); ?>" placeholder="Ссылка"></td></tr>
          <tr><th scope="row">Вторая кнопка</th><td><input class="regular-text" name="hero_secondary_label" value="<?php echo esc_attr($settings['hero_secondary_label']); ?>" placeholder="Текст"> <input class="regular-text" name="hero_secondary_url" value="<?php echo esc_attr($settings['hero_secondary_url']); ?>" placeholder="Ссылка"></td></tr>
          <?php foreach ($settings['stats'] as $index => $stat) : ?>
            <tr><th scope="row">Цифра <?php echo (int) $index + 1; ?></th><td><input class="regular-text" name="stats[<?php echo (int) $index; ?>][value]" value="<?php echo esc_attr($stat['value'] ?? ''); ?>" placeholder="24"> <input class="regular-text" name="stats[<?php echo (int) $index; ?>][label]" value="<?php echo esc_attr($stat['label'] ?? ''); ?>" placeholder="Подпись"></td></tr>
          <?php endforeach; ?>
          <?php foreach ($hero_labels as $index => $label) : ?>
            <tr><th scope="row"><label for="hero-product-<?php echo (int) $index; ?>"><?php echo esc_html($label); ?></label></th><td><select id="hero-product-<?php echo (int) $index; ?>" name="hero_products[<?php echo (int) $index; ?>]"><option value="0">— не показывать —</option><?php foreach ($choices as $id => $name) : ?><option value="<?php echo (int) $id; ?>" <?php selected((int) ($hero_ids[$index] ?? 0), (int) $id); ?>><?php echo esc_html($name); ?></option><?php endforeach; ?></select></td></tr>
          <?php endforeach; ?>
        </table>

        <h2>Категории</h2>
        <table class="form-table" role="presentation">
          <tr><th scope="row"><label for="categories_title">Заголовок</label></th><td><input class="regular-text" id="categories_title" name="categories_title" value="<?php echo esc_attr($settings['categories_title']); ?>"></td></tr>
          <tr><th scope="row"><label for="categories_link">Текст ссылки</label></th><td><input class="regular-text" id="categories_link" name="categories_link" value="<?php echo esc_attr($settings['categories_link']); ?>"></td></tr>
        </table>

        <h2>Хиты продаж</h2>
        <table class="form-table" role="presentation">
          <tr><th scope="row"><label for="hits_title">Заголовок</label></th><td><input class="regular-text" id="hits_title" name="hits_title" value="<?php echo esc_attr($settings['hits_title']); ?>"></td></tr>
          <tr><th scope="row">Ссылка</th><td><input class="regular-text" name="hits_link" value="<?php echo esc_attr($settings['hits_link']); ?>" placeholder="Текст"> <input class="regular-text" name="hits_url" value="<?php echo esc_attr($settings['hits_url']); ?>" placeholder="Ссылка"></td></tr>
          <tr><th scope="row"><label for="hits_products">Товары</label></th><td><select id="hits_products" name="hits_products[]" multiple size="8" style="min-width:320px"><?php foreach ($choices as $id => $name) : ?><option value="<?php echo (int) $id; ?>" <?php selected(in_array((int) $id, $settings['hits_products'], true)); ?>><?php echo esc_html($name); ?></option><?php endforeach; ?></select><p class="description">Если ничего не выбрано, показываются товары с бейджем «Хит», затем товары с рейтингом от 4.7. Удерживайте Cmd или Ctrl, чтобы выбрать несколько.</p></td></tr>
        </table>

        <h2>Промо-блок</h2>
        <table class="form-table" role="presentation">
          <tr><th scope="row"><label for="promo_eyebrow">Надзаголовок</label></th><td><input class="regular-text" id="promo_eyebrow" name="promo_eyebrow" value="<?php echo esc_attr($settings['promo_eyebrow']); ?>"></td></tr>
          <tr><th scope="row"><label for="promo_title">Заголовок</label></th><td><input class="regular-text" id="promo_title" name="promo_title" value="<?php echo esc_attr($settings['promo_title']); ?>"></td></tr>
          <tr><th scope="row"><label for="promo_text">Текст</label></th><td><textarea class="large-text" rows="3" id="promo_text" name="promo_text"><?php echo esc_textarea($settings['promo_text']); ?></textarea></td></tr>
          <tr><th scope="row">Кнопка</th><td><input class="regular-text" name="promo_label" value="<?php echo esc_attr($settings['promo_label']); ?>" placeholder="Текст"> <input class="regular-text" name="promo_url" value="<?php echo esc_attr($settings['promo_url']); ?>" placeholder="Ссылка"></td></tr>
          <tr><th scope="row">Изображение</th><td><input type="hidden" id="magazin-promo-image" name="promo_image" value="<?php echo (int) $settings['promo_image']; ?>"><div id="magazin-promo-preview"><?php echo $promo_preview; ?></div><p><button type="button" class="button" id="magazin-promo-pick">Выбрать изображение</button> <button type="button" class="button-link" id="magazin-promo-clear">Вернуть изображение по умолчанию</button></p></td></tr>
        </table>

        <h2>Новинки</h2>
        <table class="form-table" role="presentation">
          <tr><th scope="row"><label for="new_title">Заголовок</label></th><td><input class="regular-text" id="new_title" name="new_title" value="<?php echo esc_attr($settings['new_title']); ?>"></td></tr>
          <tr><th scope="row">Ссылка</th><td><input class="regular-text" name="new_link" value="<?php echo esc_attr($settings['new_link']); ?>" placeholder="Текст"> <input class="regular-text" name="new_url" value="<?php echo esc_attr($settings['new_url']); ?>" placeholder="Ссылка"></td></tr>
          <tr><th scope="row"><label for="new_products">Товары</label></th><td><select id="new_products" name="new_products[]" multiple size="8" style="min-width:320px"><?php foreach ($choices as $id => $name) : ?><option value="<?php echo (int) $id; ?>" <?php selected(in_array((int) $id, $settings['new_products'], true)); ?>><?php echo esc_html($name); ?></option><?php endforeach; ?></select><p class="description">Если ничего не выбрано, показываются товары с бейджем «Новинка».</p></td></tr>
        </table>

        <h2>Преимущества</h2>
        <table class="form-table" role="presentation">
          <?php foreach ($settings['benefits'] as $index => $benefit) : ?>
            <tr><th scope="row">Блок <?php echo (int) $index + 1; ?></th><td><input class="regular-text" name="benefits[<?php echo (int) $index; ?>][title]" value="<?php echo esc_attr($benefit['title'] ?? ''); ?>" placeholder="Заголовок"><br><input class="large-text" name="benefits[<?php echo (int) $index; ?>][text]" value="<?php echo esc_attr($benefit['text'] ?? ''); ?>" placeholder="Текст" style="margin-top:6px"></td></tr>
          <?php endforeach; ?>
        </table>
        <?php submit_button('Сохранить главную', 'primary', 'magazin_home_save'); ?>
      </form>
    </div>
    <script>
      jQuery(function ($) {
        var frame;
        $('#magazin-promo-pick').on('click', function (event) {
          event.preventDefault();
          if (frame) { frame.open(); return; }
          frame = wp.media({ title: 'Изображение промо', button: { text: 'Использовать' }, multiple: false });
          frame.on('select', function () {
            var file = frame.state().get('selection').first().toJSON();
            var url = file.sizes && file.sizes.medium ? file.sizes.medium.url : file.url;
            $('#magazin-promo-image').val(file.id);
            $('#magazin-promo-preview').html('<img src="' + url + '" alt="" style="max-width:220px;height:auto;border-radius:12px">');
          });
          frame.open();
        });
        $('#magazin-promo-clear').on('click', function (event) {
          event.preventDefault();
          $('#magazin-promo-image').val('0');
          $('#magazin-promo-preview').empty();
        });
      });
    </script>
    <?php
}