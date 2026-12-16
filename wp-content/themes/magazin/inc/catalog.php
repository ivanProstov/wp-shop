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

function magazin_russian_plural(int $number, string $one, string $few, string $many): string {
    $number = abs($number);
    $last_two = $number % 100;
    $last = $number % 10;
    if ($last_two >= 11 && $last_two <= 14) return $many;
    if ($last === 1) return $one;
    if ($last >= 2 && $last <= 4) return $few;
    return $many;
}

function magazin_wc_categories(): array {
    $out = [];
    $known = magazin_category_meta();
    $terms = taxonomy_exists('product_cat') ? get_terms(['taxonomy' => 'product_cat', 'hide_empty' => true]) : [];
    if (is_wp_error($terms) || !$terms) {
        foreach ($known as $id => $row) {
            $term = get_term_by('slug', $id, 'product_cat');
            if ($term && !is_wp_error($term)) $terms[] = $term;
        }
    }
    foreach ($terms as $term) {
        if (!($term instanceof WP_Term) || $term->slug === 'uncategorized') continue;
        $id = $term->slug;
        $row = $known[$id] ?? ['title' => $term->name, 'sizeLabel' => 'Размер', 'blurb' => ''];
        $out[] = [
            'id' => $id,
            'name' => $term->name,
            'title' => $row['title'] ?? $term->name,
            'sizeLabel' => $row['sizeLabel'],
            'blurb' => $row['blurb'] ?? '',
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
        'type' => ['simple', 'variable', 'external', 'grouped'],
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

        $attributes = [];
        foreach ($product->get_attributes() as $attribute) {
            $attribute_name = $attribute->get_name();
            if (in_array($attribute_name, ['pa_brand', 'pa_size'], true)) continue;
            $attribute_label = wc_attribute_label($attribute_name, $product);
            if ($attribute->is_taxonomy()) {
                $attribute_values = wc_get_product_terms($product->get_id(), $attribute_name, ['fields' => 'names']);
            } else {
                $attribute_values = $attribute->get_options();
            }
            if (!is_array($attribute_values) || !$attribute_values) continue;
            $attributes[$attribute_label] = array_values(array_filter(array_map('strval', $attribute_values), 'strlen'));
        }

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
        } elseif ($product->is_type('grouped')) {
            $child_prices = [];
            foreach ($product->get_children() as $child_id) {
                $child = wc_get_product($child_id);
                if ($child && $child->is_purchasable()) $child_prices[] = (float) $child->get_price();
            }
            $price = $child_prices ? min($child_prices) : 0.0;
            $regular = $price;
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

        $badge = (string) get_post_meta($product->get_id(), '_magazin_badge', true);

        $out[] = [
            'id' => $product->get_slug(),
            'wcId' => $product->get_id(),
            'url' => get_permalink($product->get_id()),
            'external' => $product->is_type('external'),
            'grouped' => $product->is_type('grouped'),
            'variable' => $product->is_type('variable'),
            'externalUrl' => $product->is_type('external') ? $product->get_product_url() : '',
            'buttonText' => $product->is_type('external') ? $product->get_button_text() : '',
            'cat' => $cat,
            'brand' => $brand,
            'attributes' => $attributes,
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
            'images' => $images,
        ];
    }
    return $out;
}

/** Серверная разметка карточки, используемая в каталоге и поиске. */
function magazin_product_card(WC_Product $product): void {
    $id = $product->get_id();
    $slug = $product->get_slug();
    $price = (float) $product->get_price();
    if ($product->is_type('grouped')) {
        $child_prices = [];
        foreach ($product->get_children() as $child_id) {
            $child = wc_get_product($child_id);
            if ($child && $child->is_purchasable()) $child_prices[] = (float) $child->get_price();
        }
        $price = $child_prices ? min($child_prices) : 0.0;
    }
    $regular = $product->is_type('variable')
        ? (float) $product->get_variation_regular_price('min', false)
        : (float) $product->get_regular_price();
    $rating = (float) get_post_meta($id, '_magazin_rating', true);
    $reviews = (int) get_post_meta($id, '_magazin_reviews', true);
    $badge = (string) get_post_meta($id, '_magazin_badge', true);
    ?>
    <article class="card reveal" data-id="<?php echo esc_attr($slug); ?>">
      <a class="card__media" href="<?php echo esc_url(get_permalink($id)); ?>" aria-label="<?php echo esc_attr($product->get_name()); ?>">
        <span class="card__badges">
          <?php if ($regular > $price && $regular > 0) : ?><span class="badge badge--sale">−<?php echo (int) round((1 - $price / $regular) * 100); ?>%</span><?php endif; ?>
          <?php if ($badge === 'hit') : ?><span class="badge badge--hit">Хит</span><?php elseif ($badge === 'new') : ?><span class="badge badge--new">Новинка</span><?php endif; ?>
        </span>
        <?php echo $product->get_image('woocommerce_thumbnail', ['loading' => 'lazy', 'decoding' => 'async']); ?>
      </a>
      <button type="button" class="fav-btn" data-toggle-fav="<?php echo esc_attr($slug); ?>" aria-pressed="false" aria-label="В избранное"><?php echo magazin_icon('heart'); ?></button>
      <div class="card__body">
        <a class="card__title" href="<?php echo esc_url(get_permalink($id)); ?>"><?php echo esc_html($product->get_name()); ?></a>
        <p class="card__sub"><?php echo esc_html(wp_strip_all_tags($product->get_short_description())); ?></p>
        <?php if ($rating > 0) : ?><div class="rating"><span class="stars" role="img" aria-label="Рейтинг <?php echo esc_attr($rating); ?> из 5"><?php echo esc_html(str_repeat('★', max(0, min(5, (int) round($rating)))) . str_repeat('☆', max(0, 5 - (int) round($rating)))); ?></span><span class="rating__count"><?php echo (int) $reviews; ?> <?php echo esc_html(magazin_russian_plural($reviews, 'отзыв', 'отзыва', 'отзывов')); ?></span></div><?php endif; ?>
        <div class="card__buy"><div class="price"><span class="price__now"><?php echo wp_kses_post(wc_price($price)); ?></span><?php if ($regular > $price) : ?><s class="price__old"><?php echo wp_kses_post(wc_price($regular)); ?></s><?php endif; ?></div>
          <?php if ($product->is_type('external')) : ?><a class="btn btn--accent btn--sm" href="<?php echo esc_url($product->get_product_url()); ?>" target="_blank" rel="nofollow sponsored noopener"><?php echo esc_html($product->get_button_text() ?: 'Перейти к товару'); ?></a>
          <?php elseif ($product->is_type('grouped')) : ?><a class="btn btn--accent btn--sm" href="<?php echo esc_url(get_permalink($id)); ?>">Выбрать товары</a>
          <?php elseif ($product->is_type('variable')) : ?><a class="btn btn--accent btn--sm" href="<?php echo esc_url(get_permalink($id)); ?>">Выбрать вариант</a>
          <?php else : ?><button type="button" class="btn btn--accent btn--sm" data-add-cart="<?php echo esc_attr($slug); ?>">В корзину</button><?php endif; ?>
        </div>
      </div>
    </article>
    <?php
}
