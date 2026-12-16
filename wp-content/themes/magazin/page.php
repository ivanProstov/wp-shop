<?php
/**
 * Обычные страницы, включая корзину и оформление заказа WooCommerce.
 */
get_header();
?>
<main id="main">
  <div class="container page-head">
    <?php
    while (have_posts()) {
        the_post();
        the_content();
    }
    ?>
  </div>
</main>
<?php
get_footer();
