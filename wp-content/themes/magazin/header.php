<?php
/**
 * Шапка. Разметка совпадает с layout.js статичной вёрстки.
 */
$search_q = magazin_view() === 'search' ? magazin_search_query() : '';
$view = magazin_view();
$cart_count = (function_exists('WC') && WC()->cart) ? (int) WC()->cart->get_cart_contents_count() : 0;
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
    <a class="logo" href="<?php echo esc_url(magazin_url('home')); ?>" aria-label="Магазин — на главную">
      <span class="logo__mark" aria-hidden="true"></span><span class="logo__text">Магазин</span>
    </a>
    <nav class="nav" aria-label="Основная навигация">
      <div class="nav__desktop">
        <?php
        wp_nav_menu([
            'theme_location' => 'primary',
            'container' => false,
            'fallback_cb' => false,
            'items_wrap' => '%3$s',
            'depth' => 1,
            'walker' => new class extends Walker_Nav_Menu {
                public function start_el(&$output, $data_object, $depth = 0, $args = null, $current_object_id = 0) {
                    $classes = empty($data_object->classes) ? [] : (array) $data_object->classes;
                    $is_current = in_array('current-menu-item', $classes, true)
                        || in_array('current-menu-ancestor', $classes, true)
                        || in_array('current_page_item', $classes, true);
                    $output .= '<a class="nav__link" href="' . esc_url($data_object->url) . '"' . ($is_current ? ' aria-current="page"' : '') . '>';
                    $output .= esc_html($data_object->title);
                    $output .= '</a>';
                }
            },
        ]);
        ?>
      </div>
    </nav>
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
  </div>
  <div class="nav__panel" id="site-nav">
    <ul class="nav__tree">
      <?php magazin_render_nav_categories(magazin_wc_categories_tree(), sanitize_key((string) get_query_var('shop_cat'))); ?>
      <?php
      $menu_locations = get_nav_menu_locations();
      $menu_items = !empty($menu_locations['primary']) ? wp_get_nav_menu_items($menu_locations['primary']) : [];
      $extra_seen = [];
      foreach ($menu_items ?: [] as $item) {
          if ($item->object === 'product_cat' || isset($extra_seen[$item->url])) {
              continue;
          }
          $extra_seen[$item->url] = true;
          $path = (string) wp_parse_url($item->url, PHP_URL_PATH);
          $current_path = (string) wp_parse_url(home_url(isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '/'), PHP_URL_PATH);
          $is_current = untrailingslashit($path) === untrailingslashit($current_path);
          echo '<li class="nav__item"><div class="nav__row"><a class="nav__link" href="' . esc_url($item->url) . '"' . ($is_current ? ' aria-current="page"' : '') . '>' . esc_html($item->title) . '</a></div></li>';
      }
      ?>
    </ul>
  </div>
</header>
