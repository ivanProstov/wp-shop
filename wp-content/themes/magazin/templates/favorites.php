<?php
/**
 * Избранное. Список читает pages/favorites.js из localStorage.
 */
get_header();
?>
<main id="main">
  <div class="container page-head">
    <div id="fav-breadcrumbs"></div>
    <h1 class="page-title">Избранное <small id="fav-count" class="page-title__count"></small></h1>
  </div>
  <div class="container" id="fav-root"></div>
</main>
<?php
get_footer();
