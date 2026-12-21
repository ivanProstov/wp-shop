<?php
/**
 * Маршруты, шапка данных для скриптов и подключение стилей.
 */

function magazin_categories(int $limit = 4): array {
    if (!taxonomy_exists('product_cat')) {
        return [];
    }

    $terms = get_terms([
        'taxonomy' => 'product_cat',
        'hide_empty' => true,
        'orderby' => 'name',
        'order' => 'ASC',
        'number' => max(1, $limit),
        'exclude' => [(int) get_option('default_product_cat')],
    ]);
    if (is_wp_error($terms) || !$terms) {
        return [];
    }

    $categories = [];
    foreach ($terms as $term) {
        if (!($term instanceof WP_Term) || $term->slug === 'uncategorized') {
            continue;
        }
        $url = get_term_link($term);
        $categories[] = [
            'id' => $term->slug,
            'name' => $term->name,
            'url' => is_wp_error($url) ? magazin_url('catalog', $term->slug) : $url,
        ];
    }

    return $categories;
}

function magazin_nav_menu_tree(): array {
    $locations = get_nav_menu_locations();
    if (empty($locations['primary'])) {
        return [];
    }
    $items = wp_get_nav_menu_items($locations['primary']);
    if (!is_array($items) || !$items) {
        return [];
    }

    $current_path = untrailingslashit((string) wp_parse_url(
        home_url(isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '/'),
        PHP_URL_PATH
    ));
    $nodes = [];
    foreach ($items as $item) {
        $url = (string) $item->url;
        $path = (string) wp_parse_url($url, PHP_URL_PATH);
        if ($path === '' && str_starts_with($url, '/')) {
            $path = $url;
        }
        $nodes[(int) $item->ID] = [
            'id' => (int) $item->ID,
            'title' => (string) $item->title,
            'url' => $url,
            'parent' => (int) $item->menu_item_parent,
            'current' => $path !== '' && untrailingslashit($path) === $current_path,
            'in_main' => get_post_meta((int) $item->ID, '_magazin_in_main', true) === '1',
            'children' => [],
        ];
    }

    $tree = [];
    foreach ($nodes as &$node) {
        if ($node['parent'] && isset($nodes[$node['parent']])) {
            $nodes[$node['parent']]['children'][] = &$node;
        } else {
            $tree[] = &$node;
        }
    }
    unset($node);

    return $tree;
}

/**
 * Пункты с галочкой «В основном меню» идут в строку между логотипом и поиском.
 * Вложенный отмеченный пункт забирается туда же, чтобы не дублироваться в подменю.
 *
 * @return array{0: array, 1: array}
 */
function magazin_nav_partition(array $tree): array {
    $main = [];
    $rest = [];
    foreach ($tree as $item) {
        $children = $item['children'] ?? [];
        if (!empty($item['in_main'])) {
            $main[] = $item;
            continue;
        }
        [$child_main, $child_rest] = magazin_nav_partition($children);
        $item['children'] = $child_rest;
        $rest[] = $item;
        foreach ($child_main as $promoted) {
            $main[] = $promoted;
        }
    }

    return [$main, $rest];
}

function magazin_nav_item_main_field(int $item_id): void {
    $on = get_post_meta($item_id, '_magazin_in_main', true) === '1';
    ?>
    <p class="field-magazin-main description description-wide">
      <label for="magazin-in-main-<?php echo (int) $item_id; ?>">
        <input type="checkbox" id="magazin-in-main-<?php echo (int) $item_id; ?>" name="magazin_in_main[<?php echo (int) $item_id; ?>]" value="1" <?php checked($on); ?>>
        Отображать в основном меню
      </label>
    </p>
    <?php
}
add_action('wp_nav_menu_item_custom_fields', 'magazin_nav_item_main_field');

function magazin_save_nav_item_main(int $menu_id, int $menu_item_db_id): void {
    if (!isset($_POST['menu-item-title'][$menu_item_db_id])) {
        return;
    }
    $on = !empty($_POST['magazin_in_main'][$menu_item_db_id]);
    update_post_meta($menu_item_db_id, '_magazin_in_main', $on ? '1' : '0');
}
add_action('wp_update_nav_menu_item', 'magazin_save_nav_item_main', 10, 2);

function magazin_render_desktop_nav_items(array $tree): void {
    foreach ($tree as $item) {
        $children = $item['children'] ?? [];
        $caret = $children
            ? '<svg class="nav__caret" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>'
            : '';
        echo '<li class="nav__drop">';
        echo '<a class="nav__link" href="' . esc_url($item['url']) . '"' . (!empty($item['current']) ? ' aria-current="page"' : '') . ($children ? ' aria-haspopup="true"' : '') . '>' . esc_html($item['title']) . $caret . '</a>';
        if ($children) {
            echo '<ul class="nav__menu">';
            magazin_render_desktop_nav_items($children);
            echo '</ul>';
        }
        echo '</li>';
    }
}

function magazin_site_name(): string {
    $name = trim((string) get_bloginfo('name'));
    return $name !== '' ? $name : 'Магазин';
}

function magazin_the_logo(bool $labelled = true): void {
    $name = magazin_site_name();
    $logo_id = (int) get_theme_mod('custom_logo');
    echo '<a class="logo" href="' . esc_url(magazin_url('home')) . '"';
    if ($labelled) {
        echo ' aria-label="' . esc_attr($name . ' — на главную') . '"';
    }
    echo '>';
    if ($logo_id > 0) {
        echo wp_get_attachment_image($logo_id, 'medium', false, [
            'class' => 'logo__img',
            'alt' => '',
        ]);
    } else {
        $letter = mb_strtoupper(mb_substr($name, 0, 1));
        echo '<span class="logo__mark" aria-hidden="true">' . esc_html($letter) . '</span>';
    }
    echo '<span class="logo__text">' . esc_html($name) . '</span></a>';
}

function magazin_render_desktop_nav(array $tree): void {
    echo '<ul class="nav__desktop">';
    magazin_render_desktop_nav_items($tree);
    echo '</ul>';
}

function magazin_render_mobile_nav(array $tree): bool {
    $found = false;
    foreach ($tree as $item) {
        $children = $item['children'] ?? [];
        $child_html = '';
        $child_current = false;
        if ($children) {
            ob_start();
            $child_current = magazin_render_mobile_nav($children);
            $child_html = (string) ob_get_clean();
        }
        $open = !empty($item['current']) || $child_current;
        if ($open) {
            $found = true;
        }
        $sub_id = 'nav-sub-' . (int) $item['id'];
        ?>
        <li class="nav__item<?php echo $children ? ' has-children' : ''; ?><?php echo $open ? ' is-open' : ''; ?>">
          <div class="nav__row">
            <a class="nav__link" href="<?php echo esc_url($item['url']); ?>"<?php echo !empty($item['current']) ? ' aria-current="page"' : ''; ?>><?php echo esc_html($item['title']); ?></a>
            <?php if ($children) : ?>
              <button type="button" class="nav__toggle" aria-expanded="<?php echo $open ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr($sub_id); ?>" aria-label="<?php echo $open ? 'Скрыть подпункты' : 'Показать подпункты'; ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
              </button>
            <?php endif; ?>
          </div>
          <?php if ($children) : ?>
            <ul class="nav__sub" id="<?php echo esc_attr($sub_id); ?>"<?php echo $open ? '' : ' hidden'; ?>><?php echo $child_html; ?></ul>
          <?php endif; ?>
        </li>
        <?php
    }

    return $found;
}

function magazin_view(): string {
    if (function_exists('is_product') && is_product()) {
        return 'product';
    }
    if (function_exists('is_cart') && is_cart()) {
        return 'cart';
    }
    if (function_exists('is_checkout') && is_checkout()) {
        return 'checkout';
    }
    $view = get_query_var('shop_view');
    if (is_string($view) && $view !== '') {
        return $view;
    }
    if (is_front_page()) {
        return 'index';
    }
    return '';
}

function magazin_cart_url(): string {
    return function_exists('wc_get_cart_url') ? wc_get_cart_url() : home_url('/cart/');
}

function magazin_checkout_url(): string {
    return function_exists('wc_get_checkout_url') ? wc_get_checkout_url() : home_url('/checkout/');
}

function magazin_current_product_slug(): string {
    if (function_exists('is_product') && is_product()) {
        $post = get_queried_object();
        if ($post instanceof WP_Post) {
            return $post->post_name;
        }
    }
    return sanitize_key((string) get_query_var('shop_product'));
}

function magazin_url(string $name, string $arg = ''): string {
    switch ($name) {
        case 'catalog':
            return $arg !== ''
                ? home_url('/catalog/' . rawurlencode($arg) . '/')
                : home_url('/catalog/');
        case 'product':
            return home_url('/product/' . rawurlencode($arg) . '/');
        case 'cart':
            return home_url('/cart/');
        case 'favorites':
            return home_url('/favorites/');
        case 'search':
            return home_url('/search/');
        case 'home':
        default:
            return home_url('/');
    }
}

function magazin_img(string $rel): string {
    return get_theme_file_uri('assets/img/products/' . ltrim($rel, '/'));
}

function magazin_search_query(): string {
    if (!isset($_GET['q'])) {
        return '';
    }
    return sanitize_text_field(wp_unslash($_GET['q']));
}

function magazin_aria_current(bool $on): string {
    return $on ? ' aria-current="page"' : '';
}

function magazin_description(): string {
    switch (magazin_view()) {
        case 'catalog':
            return 'Каталог товаров с фильтрами по цене, бренду и размеру.';
        case 'product':
            if (function_exists('is_product') && is_product()) {
                $product = wc_get_product(get_queried_object_id());
                if ($product) {
                    $description = $product->get_short_description() ?: $product->get_description();
                    $description = trim(preg_replace('/\\s+/', ' ', wp_strip_all_tags($description)));
                    if ($description !== '') {
                        return wp_trim_words($description, 26, '');
                    }
                }
            }
            return 'Карточка товара интернет-магазина.';
        case 'cart':
            return 'Ваша корзина: товары, количество и итоговая сумма.';
        case 'favorites':
            return 'Товары, которые вы добавили в избранное.';
        case 'search':
            return 'Поиск по товарам, категориям и брендам.';
        default:
            return 'Интернет-магазин: кроссовки, часы, наушники и рюкзаки с доставкой по Беларуси.';
    }
}

function magazin_front_config(): array {
    $view = magazin_view();
    // Страница поиска работает через серверную пагинацию и не должна
    // отправлять весь каталог в браузер.
    $products = $view === 'search' ? [] : magazin_wc_products();
    return [
        'urls' => [
            'home' => magazin_url('home'),
            'catalogAll' => magazin_url('catalog'),
            'catalog' => home_url('/catalog/%cat%/'),
            'product' => home_url('/product/%id%/'),
            'cart' => magazin_cart_url(),
            'checkout' => magazin_checkout_url(),
            'favorites' => magazin_url('favorites'),
            'search' => magazin_url('search'),
        ],
        'img' => trailingslashit(get_theme_file_uri('assets/img/products')),
        'cat' => sanitize_key((string) get_query_var('shop_cat')),
        'productId' => magazin_current_product_slug(),
        'categories' => magazin_wc_categories(),
        'products' => $products,
        'cartCount' => (function_exists('WC') && WC()->cart) ? WC()->cart->get_cart_contents_count() : 0,
        'wcAjax' => esc_url_raw(home_url('/?wc-ajax=')),
    ];
}

function magazin_register_rewrites(): void {
    add_rewrite_rule('^catalog/?$', 'index.php?shop_view=catalog', 'top');
    // add_rewrite_rule('^catalog/([^/]+)/?$', 'index.php?shop_view=catalog&shop_cat=$matches[1]', 'top');
    add_rewrite_rule(
    '^catalog/(?:.+/)?([^/]+)/?$',
    'index.php?shop_view=catalog&shop_cat=$matches[1]',
    'top'
    );
    // /product/ и /cart/ отдаёт WooCommerce, свои правила на них не вешаем.
    add_rewrite_rule('^favorites/?$', 'index.php?shop_view=favorites', 'top');
    add_rewrite_rule('^search/?$', 'index.php?shop_view=search', 'top');
}

function magazin_activate(): void {
    magazin_register_rewrites();
    if (get_option('permalink_structure') === '') {
        update_option('permalink_structure', '/%postname%/');
    }
    flush_rewrite_rules(false);
    update_option('magazin_rewrite_version', '3');
}

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('custom-logo', [
        'height' => 64,
        'width' => 240,
        'flex-height' => true,
        'flex-width' => true,
    ]);
    add_theme_support('woocommerce');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
    register_nav_menus([
        'primary' => 'Основное меню в шапке',
    ]);
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('wp_print_styles', 'print_emoji_styles');
});

add_action('init', function () {
    magazin_register_rewrites();
    if (get_option('magazin_rewrite_version') !== '3') {
        magazin_activate();
    }
});

add_action('after_switch_theme', 'magazin_activate');

// В меню и виджетах категории WooCommerce должны вести в каталог темы.
add_filter('term_link', function ($url, $term, $taxonomy) {
    if ($taxonomy !== 'product_cat' || !($term instanceof WP_Term)) {
        return $url;
    }

    $slugs = [];
    $current = $term;
    $guard = 0;

    while ($current instanceof WP_Term && $current->term_id && $guard++ < 20) {
        $slugs[] = $current->slug;
        if (!$current->parent) {
            break;
        }
        $parent = get_term($current->parent, 'product_cat');
        if (is_wp_error($parent) || !($parent instanceof WP_Term)) {
            break;
        }
        $current = $parent;
    }

    $slugs = array_reverse($slugs);

    return home_url('/catalog/' . implode('/', array_map('rawurlencode', $slugs)) . '/');
}, 10, 3);

add_filter('woocommerce_return_to_shop_redirect', function () {
    return magazin_url('catalog');
});

add_filter('woocommerce_currency_symbol', function (string $symbol, string $currency): string {
    return $currency === 'BYN' ? 'BYN' : $symbol;
}, 10, 2);

add_filter('woocommerce_cod_process_payment_order_status', function (): string {
    return 'pending';
});

// «Оплата при доставке» не требует онлайн-оплаты: со страницы order-pay
// сразу на благодарность, без кнопки «Оплатить заказ».
add_action('template_redirect', function () {
    if (!function_exists('is_wc_endpoint_url') || !is_wc_endpoint_url('order-pay')) {
        return;
    }
    $order_id = absint(get_query_var('order-pay'));
    $order = $order_id ? wc_get_order($order_id) : false;
    if (!$order instanceof WC_Order || $order->get_payment_method() !== 'cod') {
        return;
    }
    wp_safe_redirect($order->get_checkout_order_received_url());
    exit;
}, 1);

add_action('woocommerce_before_customer_login_form', function (): void {
    echo '<header class="magazin-account__head"><p class="eyebrow">Кабинет</p><h1 class="page-title">Личный кабинет</h1></header>';
}, 1);

add_action('woocommerce_order_details_before_order_table', function (): void {
    if (!function_exists('is_order_received_page') || !is_order_received_page()) {
        return;
    }
    echo '<p class="magazin-order-note" role="status">Заказ сформирован. Мы свяжемся с вами для подтверждения.</p>';
});

// Кнопку «Отменить» в кабинете скрываем, но pending/failed оставляем
// отменяемыми: виджет bePaid при закрытии уходит на cancel_order.
add_filter('woocommerce_my_account_my_orders_actions', function (array $actions, $order): array {
    unset($actions['cancel']);
    if ($order instanceof WC_Order && $order->get_payment_method() === 'cod') {
        unset($actions['pay']);
    }
    return $actions;
}, 10, 2);

add_filter('wc_order_statuses', function (array $statuses): array {
    if (isset($statuses['wc-pending'])) {
        $statuses['wc-pending'] = 'В ожидании';
    }
    return $statuses;
});

// В языковом пакете WooCommerce поле email остаётся «Email». На витрине пишем по-русски.
add_filter('load_script_translations', function ($translations, $file, $handle, $domain) {
    if ($domain !== 'woocommerce' || !is_string($translations) || $translations === '') {
        return $translations;
    }
    $data = json_decode($translations, true);
    $messages = $data['locale_data']['messages'] ?? null;
    if (!is_array($messages)) {
        return $translations;
    }
    $changed = false;
    if (($messages['Email'][0] ?? '') === 'Email') {
        $data['locale_data']['messages']['Email'][0] = 'Электронная почта';
        $changed = true;
    }
    // В пакете ru_RU слово Ship переведено как «Плавучий дом». На вкладке доставки нужно «Доставка».
    if (($messages['Ship'][0] ?? '') === 'Плавучий дом') {
        $data['locale_data']['messages']['Ship'][0] = 'Доставка';
        $changed = true;
    }
    if (!$changed) {
        return $translations;
    }
    return wp_json_encode($data);
}, 10, 4);

add_filter('query_vars', function (array $vars): array {
    $vars[] = 'shop_view';
    $vars[] = 'shop_cat';
    $vars[] = 'shop_product';
    return $vars;
});

add_filter('pre_handle_404', function ($pre) {
    if (get_query_var('shop_view')) {
        return true;
    }
    return $pre;
});

add_filter('redirect_canonical', function ($redirect) {
    if (get_query_var('shop_view')) {
        return false;
    }
    return $redirect;
});

add_action('wp', function () {
    if (!get_query_var('shop_view')) {
        return;
    }
    global $wp_query;
    $wp_query->is_404 = false;
    $wp_query->is_home = false;
    $wp_query->is_front_page = false;
});

add_action('template_redirect', function () {
    if (!get_query_var('shop_view')) {
        return;
    }
    global $wp_query;
    $wp_query->is_404 = false;
    status_header(200);
});

add_filter('template_include', function (string $template): string {
    $map = [
        'catalog' => 'templates/catalog.php',
        'favorites' => 'templates/favorites.php',
        'search' => 'templates/search.php',
    ];
    $view = get_query_var('shop_view');
    if (is_string($view) && isset($map[$view])) {
        return get_theme_file_path($map[$view]);
    }
    return $template;
});

add_filter('document_title_parts', function (array $parts): array {
    $titles = [
        'index' => magazin_site_name() . ' — кроссовки, часы, наушники и рюкзаки',
        'catalog' => 'Каталог',
        'product' => 'Товар',
        'cart' => 'Корзина',
        'checkout' => 'Оформление заказа',
        'favorites' => 'Избранное',
        'search' => 'Поиск',
    ];
    $view = magazin_view();
    $keep_product_title = $view === 'product' && function_exists('is_product') && is_product();
    if (!$keep_product_title && isset($titles[$view])) {
        $parts['title'] = $titles[$view];
    }
    if ($view === 'index') {
        unset($parts['site'], $parts['tagline']);
    }
    return $parts;
});

add_filter('body_class', function (array $classes): array {
    $view = magazin_view();
    if ($view !== '') {
        $classes[] = 'shop-' . sanitize_html_class($view);
    }
    return $classes;
});

function magazin_head_boot(): void {
    if (is_admin()) {
        return;
    }
    echo "<script>document.documentElement.classList.add('js')</script>\n";
    $json = wp_json_encode(
        magazin_front_config(),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
    if (!is_string($json)) {
        $json = '{}';
    }
    echo '<script>window.SHOP = ' . $json . ";</script>\n";
    echo "<link rel=\"preconnect\" href=\"https://fonts.googleapis.com\">\n";
    echo "<link rel=\"preconnect\" href=\"https://fonts.gstatic.com\" crossorigin>\n";
    echo '<link rel="icon" type="image/svg+xml" href="' . esc_url(get_theme_file_uri('assets/favicon.svg')) . "\">\n";
    echo "<meta name=\"theme-color\" content=\"#ffffff\">\n";
    echo '<meta name="description" content="' . esc_attr(magazin_description()) . "\">\n";
}
add_action('wp_head', 'magazin_head_boot', 0);

function magazin_enqueue_assets(): void {
    if (is_admin()) {
        return;
    }
    wp_enqueue_style(
        'magazin-fonts',
        'https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap',
        [],
        null
    );

    $styles = [
        'magazin-base' => ['base.css', ['magazin-fonts']],
        'magazin-layout' => ['layout.css', ['magazin-base']],
        'magazin-components' => ['components.css', ['magazin-layout']],
        'magazin-pages' => ['pages.css', ['magazin-components']],
    ];
    foreach ($styles as $handle => [$file, $deps]) {
        $rel = 'assets/css/' . $file;
        $path = get_theme_file_path($rel);
        wp_enqueue_style($handle, get_theme_file_uri($rel), $deps, file_exists($path) ? (string) filemtime($path) : MAGAZIN_VERSION);
    }

    $scripts = [
        'index' => 'pages/home.js',
        'catalog' => 'pages/category.js',
        'product' => 'pages/product.js',
        'favorites' => 'pages/favorites.js',
        'search' => 'pages/search.js',
        'cart' => 'boot.js',
        'checkout' => 'boot.js',
    ];
    $view = magazin_view();
    if (!isset($scripts[$view])) {
        $scripts[$view] = 'boot.js';
    }
    $rel = 'assets/js/' . $scripts[$view];
    $path = get_theme_file_path($rel);
    wp_enqueue_script(
        'magazin-page',
        get_theme_file_uri($rel),
        [],
        file_exists($path) ? (string) filemtime($path) : MAGAZIN_VERSION,
        true
    );
}
add_action('wp_enqueue_scripts', 'magazin_enqueue_assets');

/**
 * Страничные скрипты — ES-модули и импортируют layout.js без версии.
 * Карта импорта подставляет время файла, иначе браузер держит старый модуль.
 */
function magazin_layout_import_map(): void {
    if (is_admin()) {
        return;
    }
    $rel = 'assets/js/layout.js';
    $path = get_theme_file_path($rel);
    $src = get_theme_file_uri($rel);
    $ver = file_exists($path) ? (string) filemtime($path) : MAGAZIN_VERSION;
    echo '<script type="importmap">' . wp_json_encode([
        'imports' => [
            $src => add_query_arg('ver', $ver, $src),
        ],
    ]) . "</script>\n";
}
add_action('wp_footer', 'magazin_layout_import_map', 1);

function magazin_enqueue_woocommerce_skin(): void {
    if (is_admin()) {
        return;
    }
    $rel = 'assets/css/woocommerce.css';
    $path = get_theme_file_path($rel);
    $deps = wp_style_is('woocommerce-general', 'registered') ? ['woocommerce-general', 'magazin-pages'] : ['magazin-pages'];
    wp_enqueue_style('magazin-wc', get_theme_file_uri($rel), $deps, file_exists($path) ? (string) filemtime($path) : MAGAZIN_VERSION);
}
add_action('wp_enqueue_scripts', 'magazin_enqueue_woocommerce_skin', 100);

function magazin_dequeue_core_styles(): void {
    if (is_admin()) {
        return;
    }
    wp_dequeue_style('wp-block-library');
    wp_dequeue_style('wp-block-library-theme');
    wp_dequeue_style('classic-theme-styles');
    wp_dequeue_style('global-styles');
}
add_action('wp_enqueue_scripts', 'magazin_dequeue_core_styles', 100);

function magazin_module_tag(string $tag, string $handle, string $src): string {
    if ($handle !== 'magazin-page') {
        return $tag;
    }
    $inline = '';
    if (preg_match_all('#<script\b(?![^>]*\bsrc=)[^>]*>.*?</script>#s', $tag, $matches)) {
        $inline = implode("\n", $matches[0]) . "\n";
    }
    return $inline . '<script type="module" src="' . esc_url($src) . '" id="magazin-page-js"></script>' . "\n";
}
add_filter('script_loader_tag', 'magazin_module_tag', 10, 3);
