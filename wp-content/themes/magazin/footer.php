<?php
/**
 * Подвал. Ссылки ведут на те же шесть разделов, что и шапка.
 */
?>
<footer class="site-footer">
  <div class="container footer__grid">
    <div class="footer__brand">
      <a class="logo" href="<?php echo esc_url(magazin_url('home')); ?>"><span class="logo__mark" aria-hidden="true"></span><span class="logo__text">Магазин</span></a>
      <p>Кроссовки, часы, наушники и рюкзаки с быстрой доставкой и гарантией. Демо-вёрстка интернет-магазина.</p>
    </div>
    <div>
      <h2 class="footer__title">Каталог</h2>
      <ul class="footer__list">
        <?php foreach (magazin_categories() as $cat) : ?>
          <li><a href="<?php echo esc_url(magazin_url('catalog', $cat['id'])); ?>"><?php echo esc_html($cat['name']); ?></a></li>
        <?php endforeach; ?>
        <li><a href="<?php echo esc_url(magazin_url('catalog')); ?>">Все товары</a></li>
      </ul>
    </div>
    <div>
      <h2 class="footer__title">Покупателям</h2>
      <ul class="footer__list">
        <li><a href="<?php echo esc_url(magazin_url('home')); ?>">Главная</a></li>
        <li><a href="<?php echo esc_url(magazin_url('search')); ?>">Поиск</a></li>
        <li><a href="<?php echo esc_url(magazin_url('favorites')); ?>">Избранное</a></li>
        <li><a href="<?php echo esc_url(magazin_url('cart')); ?>">Корзина</a></li>
      </ul>
    </div>
    <div>
      <h2 class="footer__title">Контакты</h2>
      <ul class="footer__list footer__list--plain">
        <li>Минск, пр-т Примерный, 1</li>
        <li>+375 (29) 000-00-00</li>
        <li>hello@magazin.example</li>
        <li>Ежедневно с 9:00 до 21:00</li>
      </ul>
    </div>
  </div>
  <div class="container footer__bottom"><span>© 2026 Магазин. Все права защищены.</span><a href="#top">Наверх ↑</a></div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
