<?php
/**
 * Корзина. Строки и итог считает pages/cart.js из localStorage.
 * Доставка: бесплатно от 300 BYN, иначе 15 BYN.
 */
get_header();
?>
<main id="main">
  <div class="container page-head">
    <div id="cart-breadcrumbs"></div>
    <h1 class="page-title">Корзина <small id="cart-count" class="page-title__count"></small></h1>
  </div>
  <div class="container" id="cart-root"></div>
</main>
<?php
get_footer();
