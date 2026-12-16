<?php
/**
 * Каталог и категория. Фильтры, сортировка и сетка — pages/category.js.
 */
get_header();
?>
<main id="main">
  <div class="container page-head">
    <div id="cat-breadcrumbs"></div>
    <div class="page-head__row">
      <h1 class="page-title"><span id="cat-title">Каталог</span> <small id="cat-count" class="page-title__count"></small></h1>
      <div class="toolbar">
        <button type="button" class="btn btn--ghost btn--sm filters-toggle" id="filters-open">Фильтры<span class="filters-toggle__n" id="filters-n" hidden></span></button>
        <label class="select">
          <span class="visually-hidden">Сортировка</span>
          <select id="sort">
            <option value="popular">По популярности</option>
            <option value="price-asc">Сначала дешёвые</option>
            <option value="price-desc">Сначала дорогие</option>
            <option value="discount">По размеру скидки</option>
            <option value="rating">По рейтингу</option>
            <option value="new">Сначала новинки</option>
          </select>
        </label>
      </div>
    </div>
    <div class="chips" id="chips" aria-label="Выбранные фильтры"></div>
  </div>
  <div class="container catalog">
    <div class="filters-backdrop" id="filters-backdrop"></div>
    <aside class="filters" id="filters" aria-label="Фильтры"></aside>
    <section class="catalog__main" id="catalog-main" aria-live="polite"></section>
  </div>
</main>
<?php
get_footer();
