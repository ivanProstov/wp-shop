<?php
/** Поиск: результаты предварительно выводятся PHP и обновляются JS при вводе. */
$q = magazin_search_query();
$category_meta = magazin_category_meta();
$products = magazin_wc_products();
$normalize = static function (string $value): string {
    $value = function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
    $value = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value);
    return trim(preg_replace('/\s+/u', ' ', (string) $value));
};
$tokens = array_values(array_filter(explode(' ', $normalize($q))));
$tokens = array_map(static function ($token) {
    return function_exists('mb_strlen') && mb_strlen($token, 'UTF-8') >= 6
        ? mb_substr($token, 0, -2, 'UTF-8')
        : (strlen($token) >= 6 ? substr($token, 0, -2) : $token);
}, $tokens);
$results = array_values(array_filter($products, static function ($product) use ($tokens, $normalize, $category_meta) {
    if (!$tokens) return true;
    $haystack = $normalize(implode(' ', [$product['name'], $product['brand'], $product['short'], $product['cat'], $category_meta[$product['cat']]['name'] ?? '']));
    foreach ($tokens as $token) {
        if ($token !== '' && strpos($haystack, $token) === false) return false;
    }
    return true;
}));
get_header();
?>
<main id="main">
  <div class="container page-head">
    <nav class="breadcrumbs" id="search-breadcrumbs" aria-label="Хлебные крошки"><ol><li><a href="<?php echo esc_url(home_url('/')); ?>">Главная</a></li><li aria-current="page">Поиск</li></ol></nav>
    <h1 class="page-title">Поиск <small id="search-count" class="page-title__count"><?php echo $q !== '' ? esc_html('найдено: ' . count($results)) : esc_html('все товары: ' . count($results)); ?></small></h1>
    <form class="search search--page" id="search-form" role="search" action="<?php echo esc_url(magazin_url('search')); ?>" method="get">
      <span id="search-icon"><?php echo magazin_icon('search', 18); ?></span>
      <input type="search" id="search-input" name="q" value="<?php echo esc_attr($q); ?>" placeholder="Название, бренд или категория" aria-label="Поиск по каталогу" autocomplete="off">
      <button type="button" class="search__clear" id="search-clear" aria-label="Очистить"<?php echo $q === '' ? ' hidden' : ''; ?>>×</button>
    </form>
    <p class="search-hints" id="search-hints">Часто ищут: <?php foreach (['Runa', 'Sonora', 'наушники', 'рюкзак', 'Velto'] as $hint) : ?><a href="<?php echo esc_url(magazin_url('search') . '?q=' . rawurlencode($hint)); ?>" data-hint="<?php echo esc_attr($hint); ?>"><?php echo esc_html($hint); ?></a><?php endforeach; ?></p>
  </div>
  <div class="container" id="search-root">
    <?php if ($results) : ?>
      <p class="results-line"><?php if ($q !== '') : ?>По запросу <b>«<?php echo esc_html($q); ?>»</b> найдено <?php echo count($results); ?> <?php echo esc_html(magazin_russian_plural(count($results), 'товар', 'товара', 'товаров')); ?><?php else : ?>Введите запрос, чтобы сузить список. Пока показаны все товары.<?php endif; ?></p>
      <div class="grid"><?php foreach ($results as $item) : $product = wc_get_product($item['wcId']); if ($product) magazin_product_card($product); endforeach; ?></div>
    <?php else : ?>
      <div class="empty"><h2 class="empty__title">Ничего не найдено</h2><p class="empty__text">По запросу «<?php echo esc_html($q); ?>» товаров нет. Проверьте написание или выберите категорию.</p><div class="empty__links"><?php foreach (magazin_wc_categories() as $category) : ?><a class="chip-link" href="<?php echo esc_url(magazin_url('catalog', $category['id'])); ?>"><?php echo esc_html($category['name']); ?></a><?php endforeach; ?></div><button type="button" class="btn btn--ghost" id="search-reset">Сбросить поиск</button></div>
    <?php endif; ?>
  </div>
</main>
<?php get_footer(); ?>
