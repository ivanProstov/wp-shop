<?php
/** Каталог: товары и заголовки отдаются сервером; JS отвечает за фильтры. */
$cat_id = sanitize_key((string) get_query_var('shop_cat'));
$all_categories = magazin_wc_categories();
$all_categories_tree = magazin_wc_categories_tree();

$cat = null;
foreach ($all_categories as $candidate) {
    if ($candidate['id'] === $cat_id) { $cat = $candidate; break; }
}
$all_items = magazin_wc_products();

// Разрешаем товары выбранной категории и всех её потомков
$allowed_slugs = [];
if ($cat_id !== '') {
    $cat_term = get_term_by('slug', $cat_id, 'product_cat');
    if ($cat_term instanceof WP_Term) {
        $allowed_slugs[] = $cat_term->slug;
        foreach (get_term_children($cat_term->term_id, 'product_cat') as $child_id) {
            $child = get_term($child_id, 'product_cat');
            if ($child instanceof WP_Term) {
                $allowed_slugs[] = $child->slug;
            }
        }
    }
}

$items = array_values(array_filter($all_items, static function ($item) use ($cat_id, $allowed_slugs) {
    if ($cat_id === '') {
        return true;
    }
    if (!$allowed_slugs) {
        return false;
    }
    $cats = $item['cats'] ?? [$item['cat']];
    return (bool) array_intersect($cats, $allowed_slugs);
}));

$prices = array_column($items, 'price');
$price_min = $prices ? (int) floor(min($prices) / 10) * 10 : 0;
$price_max = $prices ? (int) ceil(max($prices) / 10) * 10 : 0;

$brands = [];
$sizes = [];
$extra_attributes = [];
foreach ($items as $item) {
    if ($item['brand'] !== '') $brands[$item['brand']] = ($brands[$item['brand']] ?? 0) + 1;
    foreach ($item['sizes'] as $size) $sizes[(string) $size] = true;
    foreach (($item['attributes'] ?? []) as $label => $values) {
        foreach ($values as $value) $extra_attributes[$label][$value] = ($extra_attributes[$label][$value] ?? 0) + 1;
    }
}

uksort($brands, 'strnatcasecmp');
$sizes = array_keys($sizes);
sort($sizes, SORT_NUMERIC);

$page = max(1, absint($_GET['page'] ?? 1));
$page_size = 21;
$total = count($items);
usort($items, static function ($a, $b) { return $b['reviews'] <=> $a['reviews']; });
$pages = max(1, (int) ceil($total / $page_size));
if ($page > $pages) {
    $page = $pages;
}
$page_items = array_slice($items, ($page - 1) * $page_size, $page_size);
$catalog_base = magazin_url('catalog', $cat_id);
$catalog_page_url = static function (int $n) use ($catalog_base): string {
    return $n > 1 ? add_query_arg('page', $n, $catalog_base) : $catalog_base;
};

// Карта: slug категории => [она сама + все потомки] — для счётчиков
$cat_branch = [];
foreach ($all_categories as $c) {
    $t = get_term_by('slug', $c['id'], 'product_cat');
    if (!($t instanceof WP_Term)) {
        $cat_branch[$c['id']] = [$c['id']];
        continue;
    }
    $slugs = [$t->slug];
    foreach (get_term_children($t->term_id, 'product_cat') as $child_id) {
        $child = get_term($child_id, 'product_cat');
        if ($child instanceof WP_Term) {
            $slugs[] = $child->slug;
        }
    }
    $cat_branch[$c['id']] = array_values(array_unique($slugs));
}

get_header();
?>
<main id="main">
  <div class="container page-head">
    <nav class="breadcrumbs" id="cat-breadcrumbs" aria-label="Хлебные крошки"><ol>
      <li><a href="<?php echo esc_url(home_url('/')); ?>">Главная</a></li>
      <?php if ($cat) : ?><li><a href="<?php echo esc_url(magazin_url('catalog')); ?>">Каталог</a></li><li aria-current="page"><?php echo esc_html($cat['name']); ?></li><?php else : ?><li aria-current="page">Каталог</li><?php endif; ?>
    </ol></nav>
    <div class="page-head__row">
      <h1 class="page-title"><span id="cat-title"><?php echo esc_html($cat ? $cat['title'] : 'Все товары'); ?></span> <small id="cat-count" class="page-title__count"><?php echo esc_html($total . ' ' . magazin_russian_plural($total, 'товар', 'товара', 'товаров')); ?></small></h1>
      <div class="toolbar">
        <button type="button" class="btn btn--ghost btn--sm filters-toggle" id="filters-open">Фильтры<span class="filters-toggle__n" id="filters-n" hidden>0</span></button>
        <label class="select"><span class="visually-hidden">Сортировка</span><select id="sort"><option value="popular">По популярности</option><option value="price-asc">Сначала дешёвые</option><option value="price-desc">Сначала дорогие</option><option value="discount">По размеру скидки</option><option value="rating">По рейтингу</option><option value="new">Сначала новинки</option></select></label>
      </div>
    </div>
    <div class="chips" id="chips" aria-label="Выбранные фильтры"></div>
  </div>
  <div class="container catalog">
    <div class="filters-backdrop" id="filters-backdrop"></div>
    <aside class="filters" id="filters" aria-label="Фильтры">
      <div class="filters__head"><strong>Фильтры</strong><button type="button" class="icon-btn" id="filters-close" aria-label="Закрыть фильтры"><?php echo magazin_icon('close'); ?></button></div>
      <section class="filters__block">
        <h2 class="filters__title">Категории</h2>
        <ul class="filters__cats">
          <li>
            <div class="filters__cat-row">
              <a class="filters__cat<?php echo $cat_id === '' ? ' is-active' : ''; ?>" href="<?php echo esc_url(magazin_url('catalog')); ?>"><span>Все товары <span class="filters__cat-n">(<?php echo count($all_items); ?>)</span></span></a>
            </div>
          </li>
          <?php magazin_render_categories_tree($all_categories_tree, $all_items, $cat_id, $cat_branch); ?>
        </ul>
      </section>
      <section class="filters__block"><h2 class="filters__title">Цена, BYN</h2><div class="price-inputs">
        <label><span class="visually-hidden">Цена от</span><input type="number" inputmode="numeric" id="p-min" min="<?php echo $price_min; ?>" max="<?php echo $price_max; ?>" placeholder="от <?php echo $price_min; ?>"></label>
        <label><span class="visually-hidden">Цена до</span><input type="number" inputmode="numeric" id="p-max" min="<?php echo $price_min; ?>" max="<?php echo $price_max; ?>" placeholder="до <?php echo $price_max; ?>"></label>
      </div><div class="range" id="range" style="--a:0;--b:100"><span class="range__track"></span><span class="range__fill"></span>
        <input type="range" id="r-min" min="<?php echo $price_min; ?>" max="<?php echo $price_max; ?>" step="1" value="<?php echo $price_min; ?>" aria-label="Минимальная цена">
        <input type="range" id="r-max" min="<?php echo $price_min; ?>" max="<?php echo $price_max; ?>" step="1" value="<?php echo $price_max; ?>" aria-label="Максимальная цена">
      </div></section>
      <?php if ($brands) : ?><section class="filters__block"><h2 class="filters__title">Бренд</h2><div class="checks">
        <?php foreach ($brands as $brand => $brand_count) : ?><label class="check"><input type="checkbox" value="<?php echo esc_attr($brand); ?>" data-brand><span class="check__box"></span><span class="check__label"><?php echo esc_html($brand); ?></span><b><?php echo (int) $brand_count; ?></b></label><?php endforeach; ?>
      </div></section><?php endif; ?>
      <?php foreach ($extra_attributes as $attribute_label => $values) : ksort($values, SORT_NATURAL | SORT_FLAG_CASE); ?>
        <section class="filters__block"><h2 class="filters__title"><?php echo esc_html($attribute_label); ?></h2><div class="checks">
          <?php foreach ($values as $value => $value_count) : ?><label class="check"><input type="checkbox" value="<?php echo esc_attr($value); ?>" data-attribute="<?php echo esc_attr($attribute_label); ?>"><span class="check__box"></span><span class="check__label"><?php echo esc_html($value); ?></span><b><?php echo (int) $value_count; ?></b></label><?php endforeach; ?>
        </div></section>
      <?php endforeach; ?>
      <?php if ($cat && $cat['sizeLabel'] && $sizes) : ?><section class="filters__block"><h2 class="filters__title"><?php echo esc_html($cat['sizeLabel']); ?></h2><div class="sizes"><?php foreach ($sizes as $size) : ?><button type="button" class="size-btn" data-size="<?php echo esc_attr($size); ?>" aria-pressed="false"><?php echo esc_html($size); ?></button><?php endforeach; ?></div></section><?php endif; ?>
      <div class="filters__foot"><button type="button" class="btn btn--ghost btn--sm" id="filters-reset">Сбросить</button><button type="button" class="btn btn--accent btn--sm" id="filters-apply">Показать</button></div>
    </aside>
    <section class="catalog__main" id="catalog-main" aria-live="polite">
      <?php if ($page_items) : ?><div class="grid"><?php foreach ($page_items as $item) : $product = wc_get_product($item['wcId']); if ($product) magazin_product_card($product); endforeach; ?></div><?php else : ?><div class="empty"><h2 class="empty__title">Товаров пока нет</h2><p class="empty__text">В этой категории пока нет опубликованных товаров.</p></div><?php endif; ?>
      <?php if ($pages > 1) : ?>
        <nav class="pager" aria-label="Страницы">
          <?php if ($page > 1) : ?><a class="pager__btn" href="<?php echo esc_url($catalog_page_url($page - 1)); ?>">Назад</a><?php else : ?><span class="pager__btn" aria-disabled="true">Назад</span><?php endif; ?>
          <?php for ($i = 1; $i <= $pages; $i++) : ?>
            <?php if ($i === $page) : ?><span class="pager__btn is-current" aria-current="page"><?php echo (int) $i; ?></span><?php else : ?><a class="pager__btn" href="<?php echo esc_url($catalog_page_url($i)); ?>"><?php echo (int) $i; ?></a><?php endif; ?>
          <?php endfor; ?>
          <?php if ($page < $pages) : ?><a class="pager__btn" href="<?php echo esc_url($catalog_page_url($page + 1)); ?>">Дальше</a><?php else : ?><span class="pager__btn" aria-disabled="true">Дальше</span><?php endif; ?>
        </nav>
      <?php endif; ?>
    </section>
  </div>
</main>
<?php get_footer(); ?>
