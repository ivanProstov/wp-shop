<?php
/**
 * Запасной шаблон. Главная открывается через front-page.php.
 */
get_header();
?>
<main id="main">
  <div class="container page-head">
    <h1 class="page-title">Магазин</h1>
    <div class="hero__actions">
      <a class="btn btn--accent" href="<?php echo esc_url(magazin_url('catalog')); ?>">В каталог</a>
      <a class="btn btn--ghost" href="<?php echo esc_url(magazin_url('search')); ?>">Поиск</a>
    </div>
  </div>
</main>
<?php
get_footer();
