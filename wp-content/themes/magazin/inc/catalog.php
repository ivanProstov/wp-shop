<?php
/**
 * Каталог витрины из товаров WooCommerce.
 * Форма объектов совпадает с прежним data.js, чтобы фильтры и карточки не переписывать.
 */

function magazin_category_meta(): array {
    return [
        'watches' => ['name' => 'Часы', 'title' => 'Часы и смарт-часы', 'sizeLabel' => 'Диаметр корпуса, мм', 'blurb' => 'Умные и классические'],
        'sneakers' => ['name' => 'Кроссовки', 'title' => 'Кроссовки', 'sizeLabel' => 'Размер', 'blurb' => 'Для города и бега'],
        'headphones' => ['name' => 'Наушники', 'title' => 'Наушники', 'sizeLabel' => null, 'blurb' => 'Накладные и TWS'],
        'backpacks' => ['name' => 'Рюкзаки', 'title' => 'Рюкзаки', 'sizeLabel' => null, 'blurb' => 'Город, офис, поездки'],
    ];
}

function magazin_wc_categories(): array {
    $out = [];
    foreach (magazin_category_meta() as $id => $row) {
        $name = $row['name'];
        if (taxonomy_exists('product_cat')) {
            $term = get_term_by('slug', $id, 'product_cat');
            if ($term && !is_wp_error($term)) {
                $name = $term->name;
            }
        }
        $out[] = [
            'id' => $id,
            'name' => $name,
            'title' => $row['title'],
            'sizeLabel' => $row['sizeLabel'],
            'blurb' => $row['blurb'],
        ];
    }
    return $out;
}

function magazin_wc_products(): array {
    if (!function_exists('wc_get_products')) {
        return [];
    }
    $products = wc_get_products([
        'status' => 'publish',
        'limit' => -1,
        'type' => ['simple', 'variable'],
        'orderby' => 'date',
        'order' => 'ASC',
        'return' => 'objects',
    ]);
    $out = [];
    foreach ($products as $product) {
        $terms = wp_get_post_terms($product->get_id(), 'product_cat');
        $cat = (!is_wp_error($terms) && $terms) ? $terms[0]->slug : '';
        if ($cat === 'uncategorized') {
            $cat = '';
        }
        $brands = taxonomy_exists('pa_brand') ? wp_get_post_terms($product->get_id(), 'pa_brand') : [];
        $brand = (!is_wp_error($brands) && $brands) ? $brands[0]->name : '';

        $sizes = [];
        $variations = [];
        if ($product->is_type('variable')) {
            foreach ($product->get_children() as $variation_id) {
                $variation = wc_get_product($variation_id);
                if (!$variation || $variation->get_status() !== 'publish') {
                    continue;
                }
                $attrs = $variation->get_attributes();
                $size = $attrs['pa_size'] ?? '';
                if ($size === '') {
                    continue;
                }
                $sizes[] = (int) $size;
                $variations[(string) (int) $size] = $variation->get_id();
            }
            sort($sizes);
        }

        if ($product->is_type('variable')) {
            $price = (float) $product->get_variation_price('min', false);
            $regular = (float) $product->get_variation_regular_price('min', false);
        } else {
            $price = (float) $product->get_price();
            $regular = (float) $product->get_regular_price();
        }
        $old = ($regular > $price && $regular > 0) ? $regular : null;

        $images = [];
        foreach (array_merge([$product->get_image_id()], $product->get_gallery_image_ids()) as $attachment_id) {
            if (!$attachment_id) {
                continue;
            }
            $url = wp_get_attachment_url($attachment_id);
            if ($url) {
                $images[] = $url;
            }
        }

        $specs = json_decode((string) get_post_meta($product->get_id(), '_magazin_specs', true), true);
        $badge = (string) get_post_meta($product->get_id(), '_magazin_badge', true);

        $out[] = [
            'id' => $product->get_slug(),
            'wcId' => $product->get_id(),
            'url' => get_permalink($product->get_id()),
            'cat' => $cat,
            'brand' => $brand,
            'name' => $product->get_name(),
            'short' => wp_strip_all_tags($product->get_short_description()),
            'price' => $price,
            'oldPrice' => $old,
            'rating' => (float) get_post_meta($product->get_id(), '_magazin_rating', true),
            'reviews' => (int) get_post_meta($product->get_id(), '_magazin_reviews', true),
            'badge' => $badge !== '' ? $badge : null,
            'sizes' => $sizes,
            'variations' => $variations ? $variations : new stdClass(),
            'desc' => wp_strip_all_tags($product->get_description()),
            'specs' => is_array($specs) ? $specs : [],
            'images' => $images,
        ];
    }
    return $out;
}
