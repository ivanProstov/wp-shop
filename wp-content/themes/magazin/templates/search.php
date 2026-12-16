<?php
/**
 * Поиск. Живая фильтрация — pages/search.js, без запроса к базе.
 */
get_header();
$q = magazin_search_query();
?>
<main id="main">
  <div class="container page-head">
    <div id="search-breadcrumbs"></div>
    <h1 class="page-title">Поиск <small id="search-count" class="page-title__count"></small></h1>
    <form class="search search--page" id="search-form" role="search" action="<?php echo esc_url(magazin_url('search')); ?>" method="get">
      <span id="search-icon"></span>
      <input type="search" id="search-input" name="q" value="<?php echo esc_attr($q); ?>" placeholder="Название, бренд или категория" aria-label="Поиск по каталогу" autocomplete="off">
      <button type="button" class="search__clear" id="search-clear" aria-label="Очистить" hidden>×</button>
    </form>
    <p class="search-hints" id="search-hints"></p>
  </div>
  <div class="container" id="search-root"></div>
</main>
<?php
get_footer();
