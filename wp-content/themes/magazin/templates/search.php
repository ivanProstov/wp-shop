<?php
/** Серверный поиск WooCommerce с пагинацией. */
$q = magazin_search_query();
$page = max(1, absint($_GET['sp'] ?? 1));
$per_page = 20;
$query = [
    'status' => 'publish',
    'limit' => $per_page,
    'page' => $page,
    'paginate' => true,
    'return' => 'objects',
    'orderby' => $q !== '' ? 'relevance' : 'date',
    'order' => 'DESC',
];
if ($q !== '') $query['s'] = $q;
$search_result = wc_get_products($query);
$results = is_object($search_result) && isset($search_result->products) ? $search_result->products : [];
$total = is_object($search_result) && isset($search_result->total) ? (int) $search_result->total : count($results);
$max_pages = is_object($search_result) && isset($search_result->max_num_pages) ? (int) $search_result->max_num_pages : 1;
get_header();
?>
<main id="main">
  <div class="container page-head">
    <nav class="breadcrumbs" id="search-breadcrumbs" aria-label="Хлебные крошки"><ol><li><a href="<?php echo esc_url(home_url('/')); ?>">Главная</a></li><li aria-current="page">Поиск</li></ol></nav>
    <h1 class="page-title">Поиск <small id="search-count" class="page-title__count"><?php echo $q !== '' ? esc_html('найдено: ' . $total) : esc_html('все товары: ' . $total); ?></small></h1>
    <form class="search search--page" id="search-form" role="search" action="<?php echo esc_url(magazin_url('search')); ?>" method="get">
      <span id="search-icon"><?php echo magazin_icon('search', 18); ?></span>
      <input type="search" id="search-input" name="q" value="<?php echo esc_attr($q); ?>" placeholder="Название, бренд или категория" aria-label="Поиск по каталогу" autocomplete="off">
      <button type="button" class="search__clear" id="search-clear" aria-label="Очистить"<?php echo $q === '' ? ' hidden' : ''; ?>>×</button>
    </form>
    <p class="search-hints" id="search-hints">Часто ищут: <?php foreach (['Runa', 'Sonora', 'наушники', 'рюкзак', 'Velto'] as $hint) : ?><a href="<?php echo esc_url(add_query_arg('q', $hint, magazin_url('search'))); ?>" data-hint="<?php echo esc_attr($hint); ?>"><?php echo esc_html($hint); ?></a><?php endforeach; ?></p>
  </div>
  <div class="container" id="search-root">
    <?php if ($results) : ?>
      <p class="results-line"><?php if ($q !== '') : ?>По запросу <b>«<?php echo esc_html($q); ?>»</b> найдено <?php echo (int) $total; ?> <?php echo esc_html(magazin_russian_plural($total, 'товар', 'товара', 'товаров')); ?><?php else : ?>Введите запрос, чтобы сузить список. Пока показаны все товары.<?php endif; ?></p>
      <div class="grid"><?php foreach ($results as $product) : magazin_product_card($product); endforeach; ?></div>
      <?php if ($max_pages > 1) : ?><nav class="pager" aria-label="Страницы поиска">
        <?php for ($n = 1; $n <= $max_pages; $n++) : $page_url = add_query_arg(array_filter(['q' => $q, 'sp' => $n > 1 ? $n : null]), magazin_url('search')); ?>
          <a class="pager__btn<?php echo $n === $page ? ' is-current' : ''; ?>" href="<?php echo esc_url($page_url); ?>"<?php echo $n === $page ? ' aria-current="page"' : ''; ?>><?php echo (int) $n; ?></a>
        <?php endfor; ?>
      </nav><?php endif; ?>
    <?php else : ?>
      <div class="empty"><h2 class="empty__title"><?php echo $q !== '' ? 'Ничего не найдено' : 'Каталог пока пуст'; ?></h2><p class="empty__text"><?php echo $q !== '' ? 'По запросу «' . esc_html($q) . '» товаров нет. Проверьте написание или выберите категорию.' : 'Опубликованные товары появятся здесь.'; ?></p><div class="empty__links"><?php foreach (magazin_wc_categories() as $category) : ?><a class="chip-link" href="<?php echo esc_url(magazin_url('catalog', $category['id'])); ?>"><?php echo esc_html($category['name']); ?></a><?php endforeach; ?></div><?php if ($q !== '') : ?><a class="btn btn--ghost" href="<?php echo esc_url(magazin_url('search')); ?>">Сбросить поиск</a><?php endif; ?></div>
    <?php endif; ?>
  </div>
</main>
<?php get_footer(); ?>
