<?php
/**
 * Каталог витрины из товаров WooCommerce.
 */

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
    $terms = taxonomy_exists('product_cat') ? get_terms(['taxonomy' => 'product_cat', 'hide_empty' => true]) : [];
    foreach ($terms as $term) {
        if (!($term instanceof WP_Term) || $term->slug === 'uncategorized') continue;

        $thumb_id  = (int) get_term_meta($term->term_id, 'thumbnail_id', true);
        $thumb_url = $thumb_id ? wp_get_attachment_url($thumb_id) : '';

        $out[] = [
            'id'        => $term->slug,
            'name'      => $term->name,
            'title'     => $term->name,
            'sizeLabel' => 'Размер',
            'blurb'     => '',
            'image'     => $thumb_url ?: '',
            'showOnHome'   => get_term_meta($term->term_id, 'show_on_home', true) === '1',
        ];
    }
    return $out;
}

function magazin_wc_products(): array {
    if (!function_exists('wc_get_products')) {
        return [];
    }
    $products = wc_get_products([
        'status'  => 'publish',
        'limit'   => -1,
        'type'    => ['simple', 'variable', 'external', 'grouped'],
        'orderby' => 'date',
        'order'   => 'ASC',
        'return'  => 'objects',
    ]);
    $out = [];
    foreach ($products as $product) {
        $terms = wp_get_post_terms($product->get_id(), 'product_cat');
        $cats  = (!is_wp_error($terms) && $terms) ? wp_list_pluck($terms, 'slug') : [];
        $cats  = array_values(array_filter($cats, static fn($s) => $s !== 'uncategorized'));
        $cat   = $cats[0] ?? '';

        $brands = taxonomy_exists('pa_brand') ? wp_get_post_terms($product->get_id(), 'pa_brand') : [];
        $brand  = (!is_wp_error($brands) && $brands) ? $brands[0]->name : '';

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
                if (!$variation || $variation->get_status() !== 'publish') continue;
                $attrs = $variation->get_attributes();
                $size = $attrs['pa_size'] ?? '';
                if ($size === '') continue;
                $sizes[] = (int) $size;
                $variations[(string) (int) $size] = $variation->get_id();
            }
            sort($sizes);
        }

        if ($product->is_type('variable')) {
            $price   = (float) $product->get_variation_price('min', false);
            $regular = (float) $product->get_variation_regular_price('min', false);
        } elseif ($product->is_type('grouped')) {
            $child_prices = [];
            foreach ($product->get_children() as $child_id) {
                $child = wc_get_product($child_id);
                if ($child && $child->is_purchasable()) $child_prices[] = (float) $child->get_price();
            }
            $price   = $child_prices ? min($child_prices) : 0.0;
            $regular = $price;
        } else {
            $price   = (float) $product->get_price();
            $regular = (float) $product->get_regular_price();
        }
        $old = ($regular > $price && $regular > 0) ? $regular : null;

        $images = [];
        foreach (array_merge([$product->get_image_id()], $product->get_gallery_image_ids()) as $attachment_id) {
            if (!$attachment_id) continue;
            $url = wp_get_attachment_url($attachment_id);
            if ($url) $images[] = $url;
        }

        $badge = (string) get_post_meta($product->get_id(), '_magazin_badge', true);

        $out[] = [
            'id'           => $product->get_slug(),
            'wcId'         => $product->get_id(),
            'url'          => get_permalink($product->get_id()),
            'external'     => $product->is_type('external'),
            'grouped'      => $product->is_type('grouped'),
            'variable'     => $product->is_type('variable'),
            'externalUrl'  => $product->is_type('external') ? $product->get_product_url() : '',
            'buttonText'   => $product->is_type('external') ? $product->get_button_text() : '',
            'cat'          => $cat,
            'cats'         => $cats,
            'brand'        => $brand,
            'attributes'   => $attributes,
            'name'         => $product->get_name(),
            'short'        => wp_strip_all_tags($product->get_short_description()),
            'price'        => $price,
            'oldPrice'     => $old,
            'rating'       => (float) $product->get_average_rating(),
            'reviews'      => (int) $product->get_review_count(),
            'badge'        => $badge !== '' ? $badge : null,
            'sizes'        => $sizes,
            'variations'   => $variations ? $variations : new stdClass(),
            'desc'         => wp_strip_all_tags($product->get_description()),
            'images'       => $images,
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
    $rating = (float) $product->get_average_rating();
    $reviews = (int) $product->get_review_count();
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

function magazin_wc_categories_tree(): array {
    if (!taxonomy_exists('product_cat')) {
        return [];
    }

    $terms = get_terms([
        'taxonomy'   => 'product_cat',
        'hide_empty' => false,
        'orderby'    => 'name',
        'order'      => 'ASC',
        'exclude'    => [(int) get_option('default_product_cat')],
    ]);

    if (is_wp_error($terms) || empty($terms)) {
        return [];
    }

    $nodes = [];
    foreach ($terms as $term) {
        if (!($term instanceof WP_Term)) continue;
        $nodes[$term->term_id] = [
            'id'        => $term->slug,
            'term_id'   => $term->term_id,
            'name'      => $term->name,
            'title'     => $term->name,
            'sizeLabel' => get_term_meta($term->term_id, 'size_label', true) ?: null,
            'blurb'     => $term->description,
            'parent_id' => (int) $term->parent,
            'children'  => [],
        ];
    }

    $tree = [];
    foreach ($nodes as &$node) {
        if ($node['parent_id'] && isset($nodes[$node['parent_id']])) {
            $nodes[$node['parent_id']]['children'][] = &$node;
        } else {
            $tree[] = &$node;
        }
    }
    unset($node);

    $setDepth = function (array &$items, int $depth = 0) use (&$setDepth): void {
        foreach ($items as &$item) {
            $item['depth'] = $depth;
            if (!empty($item['children'])) {
                $setDepth($item['children'], $depth + 1);
            }
        }
    };
    $setDepth($tree);

    return $tree;
}

function magazin_render_categories_tree(array $tree, array $all_items, string $cat_id, array $cat_branch): void {
    foreach ($tree as $cat) {
        $branch = $cat_branch[$cat['id']] ?? [$cat['id']];
        $count = count(array_filter($all_items, static function ($item) use ($branch) {
            $cats = $item['cats'] ?? [$item['cat']];
            return (bool) array_intersect($cats, $branch);
        }));

        $term = get_term_by('slug', $cat['id'], 'product_cat');
        $url  = ($term instanceof WP_Term) ? get_term_link($term) : '';
        if (is_wp_error($url) || !$url) {
            $url = magazin_url('catalog', $cat['id']);
        }

        $children = $cat['children'] ?? [];
        $has_children = $children !== [];
        $is_open = $has_children && $cat_id !== '' && in_array($cat_id, $branch, true);
        $sub_id = 'cat-sub-' . $cat['id'];
        ?>
        <li class="filters__cat-item<?php echo $has_children ? ' has-children' : ''; ?><?php echo $is_open ? ' is-open' : ''; ?>" data-depth="<?php echo (int) ($cat['depth'] ?? 0); ?>">
          <div class="filters__cat-row">
            <a class="filters__cat<?php echo $cat_id === $cat['id'] ? ' is-active' : ''; ?>"
               href="<?php echo esc_url($url); ?>">
              <span><?php echo esc_html($cat['name']); ?> <span class="filters__cat-n">(<?php echo (int) $count; ?>)</span></span>
            </a>
            <?php if ($has_children) : ?>
              <button type="button" class="filters__cat-toggle" aria-expanded="<?php echo $is_open ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr($sub_id); ?>" aria-label="<?php echo $is_open ? 'Скрыть подкатегории' : 'Показать подкатегории'; ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
              </button>
            <?php endif; ?>
          </div>
          <?php if ($has_children) : ?>
            <ul class="filters__subcats" id="<?php echo esc_attr($sub_id); ?>"<?php echo $is_open ? '' : ' hidden'; ?>>
              <?php magazin_render_categories_tree($children, $all_items, $cat_id, $cat_branch); ?>
            </ul>
          <?php endif; ?>
        </li>
        <?php
    }
}