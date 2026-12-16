<?php
/**
 * Страница товара: основной контент формируется PHP для доступности и SEO.
 * JavaScript добавляет только интерактивность галереи и выбора размера.
 */
$product = function_exists('is_product') && is_product() ? wc_get_product(get_queried_object_id()) : false;
get_header();
?>
<main id="main">
  <div class="container product-page" id="product-root">
    <?php if (!$product) : ?>
      <div class="empty-state">
        <h1 class="page-title">Товар не найден</h1>
        <p>Возможно, ссылка устарела. Выберите товар в каталоге.</p>
        <a class="btn btn--accent" href="<?php echo esc_url(magazin_url('catalog')); ?>">В каталог</a>
      </div>
    <?php else :
      $product_id = $product->get_id();
      $product_slug = $product->get_slug();
      $grouped_children = [];
      if ($product->is_type('grouped')) {
          foreach ($product->get_children() as $child_id) {
              $child = wc_get_product($child_id);
              if ($child && $child->is_purchasable() && $child->is_in_stock()) $grouped_children[] = $child;
          }
      }
      $terms = get_the_terms($product_id, 'product_cat');
      $category = ($terms && !is_wp_error($terms)) ? reset($terms) : null;
      $category_id = $category ? $category->slug : '';
      $category_name = $category ? $category->name : 'Каталог';
      $brand_terms = get_the_terms($product_id, 'pa_brand');
      $brand = ($brand_terms && !is_wp_error($brand_terms)) ? reset($brand_terms)->name : '';
      $variation_attributes = $product->is_type('variable') ? $product->get_variation_attributes() : [];
      $available_variations = $product->is_type('variable') ? $product->get_available_variations() : [];
      $stock_quantity = $product->managing_stock() ? $product->get_stock_quantity() : null;
      $images = array_values(array_filter(array_merge([$product->get_image_id()], $product->get_gallery_image_ids())));
      $rating = (float) $product->get_average_rating();
      $review_count = (int) $product->get_review_count();
      $badge = (string) get_post_meta($product_id, '_magazin_badge', true);
      $price = (float) $product->get_price();
      if ($product->is_type('grouped')) {
          $group_prices = array_map(static function ($child) { return (float) $child->get_price(); }, $grouped_children);
          $price = $group_prices ? min($group_prices) : 0.0;
      }
      $regular_price = (float) $product->get_regular_price();
      $discount = $regular_price > $price && $regular_price > 0 ? (int) round((1 - $price / $regular_price) * 100) : 0;
      $image_ids = array_slice($images, 0, 3);
      if (!$image_ids) $image_ids = [0];
      $canonical_url = get_permalink($product_id);
      $rating_stars = str_repeat('★', max(0, min(5, (int) round($rating)))) . str_repeat('☆', max(0, 5 - (int) round($rating)));
      ?>
      <nav class="breadcrumbs" aria-label="Хлебные крошки">
        <a href="<?php echo esc_url(home_url('/')); ?>">Главная</a><span aria-hidden="true">/</span>
        <a href="<?php echo esc_url(magazin_url('catalog')); ?>">Каталог</a>
        <?php if ($category_id) : ?><span aria-hidden="true">/</span><a href="<?php echo esc_url(magazin_url('catalog', $category_id)); ?>"><?php echo esc_html($category_name); ?></a><?php endif; ?>
        <span aria-hidden="true">/</span><span aria-current="page"><?php echo esc_html($product->get_name()); ?></span>
      </nav>
      <article class="product" itemscope itemtype="https://schema.org/Product">
        <meta itemprop="name" content="<?php echo esc_attr($product->get_name()); ?>">
        <meta itemprop="sku" content="<?php echo esc_attr($product->get_sku() ?: $product_slug); ?>">
        <?php if ($brand) : ?><meta itemprop="brand" content="<?php echo esc_attr($brand); ?>"><?php endif; ?>
        <div class="gallery">
          <div class="gallery__main">
            <?php if ($badge) : ?><span class="card__badges"><span class="badge badge--sale"><?php echo esc_html($badge); ?></span></span><?php endif; ?>
            <?php echo wp_get_attachment_image($image_ids[0], 'large', false, ['id' => 'g-main', 'itemprop' => 'image', 'alt' => $product->get_name()]); ?>
          </div>
          <div class="gallery__thumbs" role="tablist" aria-label="Фотографии товара">
            <?php foreach ($image_ids as $index => $image_id) : ?>
              <button type="button" class="thumb<?php echo $index === 0 ? ' is-active' : ''; ?>" data-image-src="<?php echo esc_url(wp_get_attachment_image_url($image_id, 'large') ?: ''); ?>" role="tab" aria-selected="<?php echo $index === 0 ? 'true' : 'false'; ?>" aria-label="Фото <?php echo (int) ($index + 1); ?>">
                <?php echo wp_get_attachment_image($image_id, 'woocommerce_thumbnail', false, ['alt' => '']); ?>
              </button>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="info">
          <?php if ($brand) : ?><a class="info__brand" href="<?php echo esc_url(magazin_url('search') . '?q=' . rawurlencode($brand)); ?>"><?php echo esc_html($brand); ?></a><?php endif; ?>
          <h1 class="info__title" itemprop="name"><?php echo esc_html($product->get_name()); ?></h1>
          <?php if ($review_count > 0) : ?><a class="rating rating--lg" href="#reviews" aria-label="Рейтинг <?php echo esc_attr($rating); ?> из 5, отзывов: <?php echo (int) $review_count; ?>"><span><?php echo esc_html($rating_stars); ?></span><b><?php echo esc_html(number_format_i18n($rating, 1)); ?></b><span class="rating__count"><?php echo (int) $review_count; ?> <?php echo esc_html(magazin_russian_plural($review_count, 'отзыв', 'отзыва', 'отзывов')); ?></span></a><?php elseif ($product->get_reviews_allowed()) : ?><a class="rating rating--lg" href="#reviews">Оставить первый отзыв</a><?php endif; ?>
          <div class="info__price price price--lg" itemprop="offers" itemscope itemtype="https://schema.org/Offer">
            <meta itemprop="priceCurrency" content="<?php echo esc_attr(get_woocommerce_currency()); ?>"><meta itemprop="price" content="<?php echo esc_attr(wc_format_decimal($price)); ?>"><link itemprop="availability" href="https://schema.org/<?php echo $product->is_in_stock() ? 'InStock' : 'OutOfStock'; ?>">
            <?php if ($product->is_type('variable')) : ?><span data-variation-price><?php echo wp_kses_post($product->get_price_html()); ?></span><?php else : ?><?php if ($product->is_type('grouped')) : ?><span class="grouped-price-prefix">От</span><?php endif; ?><?php if ($regular_price > $price) : ?><del><?php echo wp_kses_post(wc_price($regular_price)); ?></del><?php endif; ?><?php echo wp_kses_post(wc_price($price)); ?><?php if ($discount) : ?><span class="badge badge--sale">−<?php echo (int) $discount; ?>%</span><?php endif; ?><?php endif; ?>
          </div>
          <?php if ($product->get_short_description()) : ?><p class="info__short" itemprop="description"><?php echo wp_kses_post(wpautop($product->get_short_description())); ?></p><?php endif; ?>
          <?php if (!$product->is_type('variable') && $product->managing_stock() && $stock_quantity !== null && $product->is_in_stock()) : ?><p class="product-stock">В наличии: <strong><?php echo esc_html((string) $stock_quantity); ?> шт.</strong></p><?php endif; ?>
          <?php if ($product->is_type('variable')) : ?>
            <form class="variable_form" action="<?php echo esc_url(get_permalink($product_id)); ?>" method="post" data-variations="<?php echo esc_attr(wp_json_encode($available_variations)); ?>" data-default-price="<?php echo esc_attr($product->get_price_html()); ?>">
              <?php foreach ($variation_attributes as $attribute_name => $options) :
                $field_name = wc_variation_attribute_name($attribute_name);
                $field_id = sanitize_title($field_name);
                $requested_value = isset($_GET[$field_name]) && is_string($_GET[$field_name])
                    ? sanitize_text_field(wp_unslash($_GET[$field_name]))
                    : '';
                ?>
                <div class="opt">
                  <label class="opt__label" for="<?php echo esc_attr($field_id); ?>"><?php echo esc_html(wc_attribute_label($attribute_name, $product)); ?></label>
                  <span class="variable_form__select-wrap">
                    <select class="variable_form__select" id="<?php echo esc_attr($field_id); ?>" name="<?php echo esc_attr($field_name); ?>" required>
                      <option value="">Выберите значение</option>
                      <?php foreach ($options as $option) :
                        $option_value = (string) $option;
                        $option_label = $option_value;
                        if (taxonomy_exists($attribute_name)) {
                            $term = get_term_by('slug', $option_value, $attribute_name);
                            if ($term && !is_wp_error($term)) $option_label = $term->name;
                        }
                        ?>
                        <option value="<?php echo esc_attr($option_value); ?>" <?php selected($requested_value, $option_value); ?>><?php echo esc_html($option_label); ?></option>
                      <?php endforeach; ?>
                    </select>
                  </span>
                </div>
              <?php endforeach; ?>
              <p class="product-stock" data-variation-stock aria-live="polite">Выберите вариант, чтобы увидеть остаток.</p>
              <input type="hidden" name="add-to-cart" value="<?php echo (int) $product_id; ?>">
              <input type="hidden" name="product_id" value="<?php echo (int) $product_id; ?>">
              <input type="hidden" name="variation_id" value="0" data-variation-id>
              <input type="hidden" name="quantity" value="1">
              <p class="variable_form__message" data-variation-message aria-live="polite">Выберите характеристики товара.</p>
              <div class="info__buy">
                <button type="submit" class="btn btn--accent btn--lg" id="buy" disabled>В корзину</button>
                <button type="button" class="btn btn--ghost btn--lg btn--fav" data-toggle-fav="<?php echo esc_attr($product_slug); ?>" aria-pressed="false"><span class="js-fav-text">В избранное</span></button>
              </div>
            </form>
<?php endif; ?>
          <?php if ($product->is_type('grouped')) : ?>
            <form class="grouped_form" action="<?php echo esc_url(get_permalink($product_id)); ?>" method="post">
              <?php if ($grouped_children) : ?><p class="grouped-products__intro">Выберите нужные товары и количество. В корзину попадут только позиции с количеством больше нуля.</p><div class="grouped-products">
                <?php foreach ($grouped_children as $child) : $child_id = $child->get_id(); $max_qty = $child->get_max_purchase_quantity(); ?>
                  <article class="grouped-product">
                    <a class="grouped-product__image" href="<?php echo esc_url(get_permalink($child_id)); ?>" tabindex="-1" aria-hidden="true"><?php echo $child->get_image('woocommerce_thumbnail', ['loading' => 'lazy']); ?></a>
                    <div class="grouped-product__details">
                      <a class="grouped-product__name" href="<?php echo esc_url(get_permalink($child_id)); ?>"><?php echo esc_html($child->get_name()); ?></a>
                      <?php if ($child->get_short_description()) : ?><p><?php echo esc_html(wp_strip_all_tags($child->get_short_description())); ?></p><?php endif; ?>
                      <div class="grouped-product__price"><?php echo wp_kses_post($child->get_price_html()); ?></div>
                      <span class="grouped-product__stock">В наличии</span>
                    </div>
                    <div class="grouped-product__quantity">
                      <label for="quantity-<?php echo (int) $child_id; ?>">Количество</label>
                      <input id="quantity-<?php echo (int) $child_id; ?>" type="number" name="quantity[<?php echo (int) $child_id; ?>]" value="0" min="0" step="1"<?php echo $max_qty > 0 ? ' max="' . (int) $max_qty . '"' : ''; ?> inputmode="numeric">
                    </div>
                  </article>
                <?php endforeach; ?>
              </div><div class="grouped-products__actions"><input type="hidden" name="add-to-cart" value="<?php echo (int) $product_id; ?>"><button type="submit" class="btn btn--accent btn--lg" id="buy">Добавить выбранные в корзину</button><button type="button" class="btn btn--ghost btn--lg btn--fav" data-toggle-fav="<?php echo esc_attr($product_slug); ?>" aria-pressed="false"><span class="js-fav-text">В избранное</span></button><span>Количество можно изменить в корзине</span></div><p class="grouped-products__error" data-grouped-error role="alert" hidden>Выбери количество хотя бы у одного товара.</p>
              <?php else : ?><p>В этой группе пока нет доступных товаров.</p><?php endif; ?>
            </form>
          <?php elseif (!$product->is_type('variable')) : ?>
            <div class="info__buy">
              <?php if ($product->is_type('external')) : ?><a class="btn btn--accent btn--lg" id="buy" href="<?php echo esc_url($product->get_product_url()); ?>" target="_blank" rel="nofollow sponsored noopener"><?php echo esc_html($product->get_button_text() ?: 'Перейти к товару'); ?></a>
              <?php else : ?><button type="button" class="btn btn--accent btn--lg" id="buy" data-add-cart="<?php echo esc_attr($product_slug); ?>" data-wc-id="<?php echo (int) $product_id; ?>">В корзину</button><?php endif; ?>
              <button type="button" class="btn btn--ghost btn--lg btn--fav" data-toggle-fav="<?php echo esc_attr($product_slug); ?>" aria-pressed="false"><span class="js-fav-text">В избранное</span></button>
            </div>
          <?php endif; ?>
          <ul class="info__perks"><li>Бесплатная доставка от 300 BYN</li><li>14 дней на возврат</li><li>Гарантия производителя</li></ul>
          <?php if ($product->get_description()) : ?><section class="info__block"><h2>Описание</h2><div itemprop="description"><?php echo wp_kses_post(apply_filters('the_content', $product->get_description())); ?></div></section><?php endif; ?>
          <?php $product_attributes = $product->get_attributes(); ?>
          <?php if ($brand || $category_id || $product_attributes) : ?><section class="info__block"><h2>Характеристики</h2><dl class="specs">
            <?php if ($brand) : ?><div><dt>Бренд</dt><dd><?php echo esc_html($brand); ?></dd></div><?php endif; ?>
            <?php if ($category_id) : ?><div><dt>Категория</dt><dd><?php echo esc_html($category_name); ?></dd></div><?php endif; ?>
            <?php foreach ($product_attributes as $attribute) :
              $attribute_name = $attribute->get_name();
              // Бренд и размер уже показаны отдельно в карточке товара.
              if (in_array($attribute_name, ['pa_brand', 'pa_size'], true)) continue;
              $attribute_values = $attribute->is_taxonomy()
                  ? wc_get_product_terms($product_id, $attribute_name, ['fields' => 'names'])
                  : $attribute->get_options();
              if (is_wp_error($attribute_values) || !$attribute_values) continue;
              ?>
              <div><dt><?php echo esc_html(wc_attribute_label($attribute_name, $product)); ?></dt><dd><?php echo esc_html(implode(', ', array_map('strval', $attribute_values))); ?></dd></div>
            <?php endforeach; ?>
          </dl></section><?php endif; ?>
        </div>
      </article>
      <?php if ($review_count > 0 || $product->get_reviews_allowed()) : ?>
        <dialog class="modal modal--reviews product-reviews" id="reviews" aria-labelledby="product-reviews-title">
          <div class="product-reviews__head">
            <div><p class="product-reviews__eyebrow">Опыт покупателей</p><h2 id="product-reviews-title">Отзывы о товаре</h2></div>
            <?php if ($review_count > 0) : ?><div class="product-reviews__summary"><span class="stars" role="img" aria-label="Рейтинг <?php echo esc_attr($rating); ?> из 5"><?php echo esc_html($rating_stars); ?></span><strong><?php echo esc_html(number_format_i18n($rating, 1)); ?></strong><span><?php echo (int) $review_count; ?> <?php echo esc_html(magazin_russian_plural($review_count, 'отзыв', 'отзыва', 'отзывов')); ?></span></div><?php endif; ?>
            <button type="button" class="product-reviews__close" data-reviews-close aria-label="Закрыть отзывы">×</button>
          </div>
          <?php comments_template(); ?>
        </dialog>
      <?php endif; ?>
      <?php
      $related = $category_id ? wc_get_products(['status' => 'publish', 'limit' => 4, 'category' => [$category_id], 'exclude' => [$product_id], 'return' => 'objects']) : [];
      if ($related) : ?>
        <section class="section section--tight">
          <div class="section__head"><h2 class="section__title">Похожие товары</h2><a class="link-more" href="<?php echo esc_url(magazin_url('catalog', $category_id)); ?>">Все: <?php echo esc_html($category_name); ?> →</a></div>
          <div class="grid">
            <?php foreach ($related as $related_product) :
              $related_id = $related_product->get_id();
              $related_slug = $related_product->get_slug();
              $related_badge = (string) get_post_meta($related_id, '_magazin_badge', true);
              $related_price = (float) $related_product->get_price();
              $related_regular = (float) $related_product->get_regular_price();
              $related_rating = (float) $related_product->get_average_rating();
              $related_reviews = (int) $related_product->get_review_count();
              $related_brand_terms = get_the_terms($related_id, 'pa_brand');
              $related_brand = ($related_brand_terms && !is_wp_error($related_brand_terms)) ? reset($related_brand_terms)->name : '';
              ?>
              <article class="card reveal" data-id="<?php echo esc_attr($related_slug); ?>">
                <a class="card__media" href="<?php echo esc_url(get_permalink($related_id)); ?>" aria-label="<?php echo esc_attr($related_product->get_name()); ?>">
                  <span class="card__badges"><?php if ($related_badge) : ?><span class="badge badge--<?php echo esc_attr($related_badge === 'Хит' ? 'hit' : 'new'); ?>"><?php echo esc_html($related_badge); ?></span><?php endif; ?><?php if ($related_regular > $related_price && $related_regular > 0) : ?><span class="badge badge--sale">−<?php echo (int) round((1 - $related_price / $related_regular) * 100); ?>%</span><?php endif; ?></span>
                  <?php echo $related_product->get_image('woocommerce_thumbnail', ['loading' => 'lazy', 'decoding' => 'async']); ?>
                </a>
                <button type="button" class="fav-btn" data-toggle-fav="<?php echo esc_attr($related_slug); ?>" aria-pressed="false" aria-label="В избранное"><?php echo magazin_icon('heart'); ?></button>
                <div class="card__body">
                  <a class="card__title" href="<?php echo esc_url(get_permalink($related_id)); ?>"><?php echo esc_html($related_product->get_name()); ?></a>
                  <p class="card__sub"><?php echo esc_html(wp_strip_all_tags($related_product->get_short_description())); ?></p>
                  <?php if ($related_rating > 0) : ?><div class="rating"><span class="stars" aria-label="Рейтинг <?php echo esc_attr($related_rating); ?> из 5"><?php echo esc_html(str_repeat('★', max(0, min(5, (int) round($related_rating)))) . str_repeat('☆', max(0, 5 - (int) round($related_rating)))); ?></span><span class="rating__count"><?php echo (int) $related_reviews; ?> отзывов</span></div><?php endif; ?>
                  <div class="card__buy"><div class="price"><span class="price__now"><?php echo wp_kses_post(wc_price($related_price)); ?></span><?php if ($related_regular > $related_price) : ?><s class="price__old"><?php echo wp_kses_post(wc_price($related_regular)); ?></s><?php endif; ?></div>
                    <?php if ($related_product->is_type('external')) : ?><a class="btn btn--accent btn--sm" href="<?php echo esc_url($related_product->get_product_url()); ?>" target="_blank" rel="nofollow sponsored noopener"><?php echo esc_html($related_product->get_button_text() ?: 'Перейти к товару'); ?></a><?php elseif ($related_product->is_type('grouped')) : ?><a class="btn btn--accent btn--sm" href="<?php echo esc_url(get_permalink($related_id)); ?>">Выбрать товары</a><?php elseif ($related_product->is_type('variable')) : ?><a class="btn btn--accent btn--sm" href="<?php echo esc_url(get_permalink($related_id)); ?>">Выбрать вариант</a><?php else : ?><button type="button" class="btn btn--accent btn--sm" data-add-cart="<?php echo esc_attr($related_slug); ?>">В корзину</button><?php endif; ?>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>
      <?php
      // Текущий товар включён в клиентскую конфигурацию для AJAX корзины.
      ?>
    <?php endif; ?>
  </div>
</main>
<?php get_footer(); ?>
