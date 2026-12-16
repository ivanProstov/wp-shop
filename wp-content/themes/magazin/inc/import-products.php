<?php
/**
 * Одноразовый импорт каталога в WooCommerce.
 * Запуск: wp eval-file wp-content/themes/magazin/inc/import-products.php
 *
 * Источник: assets/catalog.json (снимок data.js на момент переноса).
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('WooCommerce')) {
    fwrite(STDERR, "WooCommerce не активен\n");
    exit(1);
}

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

add_filter('intermediate_image_sizes_advanced', '__return_empty_array');
add_filter('big_image_size_threshold', '__return_false');

update_option('woocommerce_currency', 'BYN');
update_option('woocommerce_currency_pos', 'right_space');
update_option('woocommerce_price_thousand_sep', "\u{00A0}");
update_option('woocommerce_price_decimal_sep', ',');
update_option('woocommerce_price_num_decimals', 2);
update_option('woocommerce_default_country', 'BY');
update_option('woocommerce_store_address', 'localhost');
update_option('woocommerce_store_address_2', '');
update_option('woocommerce_store_city', 'localhost');
update_option('woocommerce_store_postcode', '');
update_option('woocommerce_coming_soon', 'no');
update_option('woocommerce_store_pages_only', 'no');
update_option('woocommerce_onboarding_profile', [
    'completed' => true,
    'skipped' => true,
]);
update_option('woocommerce_task_list_hidden', 'yes');
update_option('woocommerce_allow_tracking', 'no');

if (class_exists('WC_Install')) {
    WC_Install::create_pages();
}

$json_path = get_theme_file_path('assets/catalog.json');
$raw = file_get_contents($json_path);
$data = json_decode($raw, true);
if (!is_array($data) || empty($data['PRODUCTS'])) {
    fwrite(STDERR, "Не прочитан catalog.json\n");
    exit(1);
}

/**
 * Глобальный атрибут WooCommerce и таксономия pa_{slug} в этом же запросе.
 */
function magazin_import_attribute(string $label, string $slug): string {
    $tax = 'pa_' . $slug;
    $id = wc_attribute_taxonomy_id_by_name($slug);
    if (!$id) {
        $created = wc_create_attribute([
            'name' => $label,
            'slug' => $slug,
            'type' => 'select',
            'order_by' => 'menu_order',
            'has_archives' => false,
        ]);
        if (is_wp_error($created)) {
            fwrite(STDERR, $created->get_error_message() . "\n");
            exit(1);
        }
    }
    delete_transient('wc_attribute_taxonomies');
    if (!taxonomy_exists($tax)) {
        register_taxonomy($tax, ['product'], [
            'hierarchical' => false,
            'label' => $label,
            'public' => false,
            'show_ui' => true,
            'query_var' => true,
            'rewrite' => false,
        ]);
    }
    return $tax;
}

function magazin_import_term(string $tax, string $name, string $slug): int {
    $existing = term_exists($slug, $tax);
    if ($existing) {
        return (int) (is_array($existing) ? $existing['term_id'] : $existing);
    }
    $created = wp_insert_term($name, $tax, ['slug' => $slug]);
    if (is_wp_error($created)) {
        $again = term_exists($slug, $tax);
        if ($again) {
            return (int) (is_array($again) ? $again['term_id'] : $again);
        }
        fwrite(STDERR, $created->get_error_message() . "\n");
        exit(1);
    }
    return (int) $created['term_id'];
}

function magazin_import_image(string $relative, int $parent): int {
    $existing = get_posts([
        'post_type' => 'attachment',
        'post_status' => 'inherit',
        'posts_per_page' => 1,
        'fields' => 'ids',
        'meta_key' => '_magazin_source',
        'meta_value' => $relative,
    ]);
    if ($existing) {
        return (int) $existing[0];
    }
    $path = get_theme_file_path('assets/img/products/' . $relative);
    if (!is_readable($path)) {
        fwrite(STDERR, "Нет файла {$relative}\n");
        return 0;
    }
    $tmp = wp_tempnam(basename($path));
    if (!$tmp || !copy($path, $tmp)) {
        fwrite(STDERR, "Не скопирован {$relative}\n");
        return 0;
    }
    $id = media_handle_sideload([
        'name' => basename($path),
        'tmp_name' => $tmp,
    ], $parent);
    if (is_wp_error($id)) {
        @unlink($tmp);
        fwrite(STDERR, $relative . ': ' . $id->get_error_message() . "\n");
        return 0;
    }
    update_post_meta((int) $id, '_magazin_source', $relative);
    return (int) $id;
}

$brand_tax = magazin_import_attribute('Бренд', 'brand');
$size_tax = magazin_import_attribute('Размер', 'size');

$cat_ids = [];
foreach ($data['CATEGORIES'] as $cat) {
    $term_id = magazin_import_term('product_cat', $cat['name'], $cat['id']);
    $cat_ids[$cat['id']] = $term_id;
}

$created = 0;
$skipped = 0;
$images = 0;

foreach ($data['PRODUCTS'] as $item) {
    $slug = $item['id'];
    $found = get_posts([
        'name' => $slug,
        'post_type' => 'product',
        'post_status' => 'any',
        'posts_per_page' => 1,
        'fields' => 'ids',
    ]);
    if ($found) {
        $skipped++;
        echo "skip {$slug}\n";
        continue;
    }

    $has_sizes = !empty($item['sizes']);
    $product = $has_sizes ? new WC_Product_Variable() : new WC_Product_Simple();
    $product->set_name($item['name']);
    $product->set_slug($slug);
    $product->set_status('publish');
    $product->set_catalog_visibility('visible');
    $product->set_short_description($item['short']);
    $product->set_description($item['desc']);
    $product->set_sku($slug);
    $product->set_manage_stock(false);
    $product->set_stock_status('instock');
    $product->set_category_ids([$cat_ids[$item['cat']]]);

    $regular = isset($item['oldPrice']) && $item['oldPrice'] ? (string) $item['oldPrice'] : (string) $item['price'];
    $sale = isset($item['oldPrice']) && $item['oldPrice'] ? (string) $item['price'] : '';
    if (!$has_sizes) {
        $product->set_regular_price($regular);
        if ($sale !== '') {
            $product->set_sale_price($sale);
        }
    }

    $brand_id = magazin_import_term($brand_tax, $item['brand'], sanitize_title($item['brand']));
    $brand_attr = new WC_Product_Attribute();
    $brand_attr->set_id((int) wc_attribute_taxonomy_id_by_name('brand'));
    $brand_attr->set_name($brand_tax);
    $brand_attr->set_options([$brand_id]);
    $brand_attr->set_position(0);
    $brand_attr->set_visible(true);
    $brand_attr->set_variation(false);

    $attributes = [$brand_attr];
    $size_term_ids = [];
    if ($has_sizes) {
        foreach ($item['sizes'] as $size) {
            $size_term_ids[] = magazin_import_term($size_tax, (string) $size, (string) $size);
        }
        $size_attr = new WC_Product_Attribute();
        $size_attr->set_id((int) wc_attribute_taxonomy_id_by_name('size'));
        $size_attr->set_name($size_tax);
        $size_attr->set_options($size_term_ids);
        $size_attr->set_position(1);
        $size_attr->set_visible(true);
        $size_attr->set_variation(true);
        $attributes[] = $size_attr;
    }
    $product->set_attributes($attributes);
    $product_id = $product->save();

    $image_ids = [];
    foreach ([0, 1, 2] as $view) {
        $rel = $item['cat'] . '/' . $slug . '-' . $view . '.webp';
        $attachment = magazin_import_image($rel, $product_id);
        if ($attachment) {
            $image_ids[] = $attachment;
            $images++;
        }
    }
    if ($image_ids) {
        $product = wc_get_product($product_id);
        $product->set_image_id($image_ids[0]);
        $product->set_gallery_image_ids(array_slice($image_ids, 1));
        $product->save();
    }

    if ($has_sizes) {
        foreach ($item['sizes'] as $size) {
            $variation = new WC_Product_Variation();
            $variation->set_parent_id($product_id);
            $variation->set_attributes(['pa_size' => (string) $size]);
            $variation->set_status('publish');
            $variation->set_regular_price($regular);
            if ($sale !== '') {
                $variation->set_sale_price($sale);
            }
            $variation->set_manage_stock(false);
            $variation->set_stock_status('instock');
            $variation->save();
        }
        WC_Product_Variable::sync($product_id);
    }

    update_post_meta($product_id, '_magazin_rating', (string) $item['rating']);
    update_post_meta($product_id, '_magazin_reviews', (string) $item['reviews']);
    update_post_meta($product_id, '_magazin_badge', $item['badge'] ? (string) $item['badge'] : '');
    update_post_meta($product_id, '_magazin_specs', wp_json_encode($item['specs'], JSON_UNESCAPED_UNICODE));
    update_post_meta($product_id, '_magazin_import', '1');

    $created++;
    echo "created {$slug}\n";
}

echo "created={$created} skipped={$skipped} images={$images} categories=" . count($cat_ids) . "\n";
