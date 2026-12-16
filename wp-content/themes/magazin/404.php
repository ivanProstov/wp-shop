<?php
get_header();
?>
<main id="main">
  <div class="container page-head">
    <div class="empty">
      <h1 class="empty__title">Страница не найдена</h1>
      <p class="empty__text">Такой страницы нет. Откройте каталог или вернитесь на главную.</p>
      <div class="empty__actions">
        <a class="btn btn--accent" href="<?php echo esc_url(magazin_url('catalog')); ?>">В каталог</a>
        <a class="btn btn--ghost" href="<?php echo esc_url(magazin_url('home')); ?>">На главную</a>
      </div>
    </div>
  </div>
</main>
<?php
get_footer();
