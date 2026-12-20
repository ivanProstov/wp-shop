<?php
/**
 * Шапка. Разметка совпадает с layout.js статичной вёрстки.
 */
$search_q = magazin_view() === 'search' ? magazin_search_query() : '';
$view = magazin_view();
$cart_count = (function_exists('WC') && WC()->cart) ? (int) WC()->cart->get_cart_contents_count() : 0;
$nav_tree = magazin_nav_menu_tree();
[$nav_main, $nav_rest] = magazin_nav_partition($nav_tree);
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo('charset'); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php wp_head(); ?>
</head>
<body <?php body_class(); ?> data-page="<?php echo esc_attr($view !== '' ? $view : 'page'); ?>">
<?php wp_body_open(); ?>
<a class="skip-link" href="#main">Перейти к содержимому</a>
<header class="site-header" id="top" data-header>
  <div class="container header__row">
    <?php magazin_the_logo(); ?>
    <?php if ($nav_main) : ?>
    <nav class="nav nav--main" aria-label="Основное меню">
      <?php magazin_render_desktop_nav($nav_main); ?>
    </nav>
    <?php endif; ?>
    <form class="search" role="search" action="<?php echo esc_url(magazin_url('search')); ?>" method="get">
      <?php echo magazin_icon('search', 18); ?>
      <input type="search" name="q" value="<?php echo esc_attr($search_q); ?>" placeholder="Поиск по товарам и брендам" aria-label="Поиск по товарам и брендам" autocomplete="off">
    </form>
    <div class="header__actions">
      <?php if (get_option('woocommerce_enable_myaccount_registration') === 'yes' && function_exists('wc_get_page_permalink')) : ?>
        <a class="icon-btn" href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>" aria-label="Личный кабинет"<?php echo magazin_aria_current(function_exists('is_account_page') && is_account_page()); ?>><?php echo magazin_icon('user'); ?></a>
      <?php endif; ?>
      <a class="icon-btn" href="<?php echo esc_url(magazin_url('favorites')); ?>" aria-label="Избранное"<?php echo magazin_aria_current($view === 'favorites'); ?>><?php echo magazin_icon('heart'); ?><span class="count" data-count="fav" hidden>0</span></a>
      <a class="icon-btn" href="<?php echo esc_url(magazin_cart_url()); ?>" aria-label="Корзина"<?php echo magazin_aria_current($view === 'cart'); ?>><?php echo magazin_icon('cart'); ?><span class="count" data-count="cart"<?php echo $cart_count > 0 ? '' : ' hidden'; ?>><?php echo (int) $cart_count; ?></span></a>
      <button type="button" class="icon-btn burger" data-burger aria-label="Меню" aria-expanded="false" aria-controls="site-nav"><?php echo magazin_icon('burger', 22); ?></button>
    </div>
    <?php if ($nav_rest) : ?>
    <nav class="nav nav--rest" aria-label="Основная навигация">
      <?php magazin_render_desktop_nav($nav_rest); ?>
    </nav>
    <?php endif; ?>
  </div>
  <div class="nav__panel" id="site-nav">
    <ul class="nav__tree">
      <?php magazin_render_mobile_nav($nav_tree); ?>
    </ul>
  </div>
</header>
