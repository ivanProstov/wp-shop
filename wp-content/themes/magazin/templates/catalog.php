<?php
/** Каталог: товары и заголовки отдаются сервером; JS отвечает за фильтры. */
$cat_id = sanitize_key((string) get_query_var('shop_cat'));
$category_meta = magazin_category_meta();
$cat = $category_meta[$cat_id] ?? null;
$items = magazin_wc_products();
$items = array_values(array_filter($items, static function ($item) use ($cat_id) {
    return $cat_id === '' || $item['cat'] === $cat_id;
}));
$page = max(1, absint($_GET['page'] ?? 1));
$page_size = 21;
$total = count($items);
usort($items, static function ($a, $b) { return $b['reviews'] <=> $a['reviews']; });
$page_items = array_slice($items, ($page - 1) * $page_size, $page_size);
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
    <aside class="filters" id="filters" aria-label="Фильтры"></aside>
    <section class="catalog__main" id="catalog-main" aria-live="polite">
      <?php if ($page_items) : ?><div class="grid"><?php foreach ($page_items as $item) : $product = wc_get_product($item['wcId']); if ($product) magazin_product_card($product); endforeach; ?></div><?php else : ?><div class="empty"><h2 class="empty__title">Товаров пока нет</h2><p class="empty__text">В этой категории пока нет опубликованных товаров.</p></div><?php endif; ?>
    </section>
  </div>
</main>
<?php get_footer(); ?>
