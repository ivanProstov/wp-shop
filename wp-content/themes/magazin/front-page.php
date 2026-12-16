<?php
/**
 * Главная: hero в разметке, категории, хиты и новинки собирает pages/home.js.
 */
get_header();
?>
<main id="main">
  <section class="hero">
    <div class="container hero__grid">
      <div class="hero__copy">
        <span class="eyebrow">Новая коллекция 2026</span>
        <h1 class="hero__title">Техника и экипировка, <span class="accent">которую хочется носить</span></h1>
        <p class="hero__text">Кроссовки, часы, наушники и рюкзаки проверенных брендов. Быстрая доставка по Беларуси, 14 дней на возврат и гарантия на каждый товар.</p>
        <div class="hero__actions">
          <a class="btn btn--accent btn--lg" href="<?php echo esc_url(magazin_url('catalog')); ?>">Смотреть каталог</a>
          <a class="btn btn--ghost btn--lg" href="#hits">Хиты продаж</a>
        </div>
        <dl class="hero__stats">
          <div><dt>24</dt><dd>товара в каталоге</dd></div>
          <div><dt>от 99 BYN</dt><dd>цены без наценок</dd></div>
          <div><dt>14 дней</dt><dd>на возврат</dd></div>
        </dl>
      </div>
      <div class="hero__visual" aria-hidden="true">
        <a class="hero-card hero-card--main" href="<?php echo esc_url(magazin_url('product', 'runa-air')); ?>" tabindex="-1"><img src="<?php echo esc_url(magazin_img('sneakers/runa-air-0.webp')); ?>" alt="" width="800" height="600"></a>
        <a class="hero-card hero-card--a" href="<?php echo esc_url(magazin_url('product', 'sonora-x2')); ?>" tabindex="-1"><img src="<?php echo esc_url(magazin_img('headphones/sonora-x2-0.webp')); ?>" alt="" width="800" height="600"></a>
        <a class="hero-card hero-card--b" href="<?php echo esc_url(magazin_url('product', 'kairon-chrono')); ?>" tabindex="-1"><img src="<?php echo esc_url(magazin_img('watches/kairon-chrono-0.webp')); ?>" alt="" width="800" height="600"></a>
      </div>
    </div>
  </section>

  <section class="section">
    <div class="container">
      <div class="section__head"><h2 class="section__title">Категории</h2><a class="link-more" href="<?php echo esc_url(magazin_url('catalog')); ?>">Весь каталог →</a></div>
      <div class="cat-grid" id="home-categories"></div>
    </div>
  </section>

  <section class="section" id="hits">
    <div class="container">
      <div class="section__head"><h2 class="section__title">Хиты продаж</h2><a class="link-more" href="<?php echo esc_url(add_query_arg('sort', 'popular', magazin_url('catalog'))); ?>">Смотреть все →</a></div>
      <div id="home-hits"></div>
    </div>
  </section>

  <section class="section">
    <div class="container">
      <a class="promo reveal" href="<?php echo esc_url(add_query_arg('sort', 'discount', magazin_url('catalog'))); ?>">
        <div class="promo__copy">
          <span class="eyebrow">Распродажа</span>
          <h2>Скидки до −20% на избранные модели</h2>
          <p>Успейте купить любимые кроссовки, часы и наушники по выгодной цене.</p>
          <span class="btn btn--accent">Товары со скидкой</span>
        </div>
        <div class="promo__art" aria-hidden="true"><img src="<?php echo esc_url(magazin_img('watches/velto-pro-0.webp')); ?>" alt="" width="800" height="600" loading="lazy"></div>
      </a>
    </div>
  </section>

  <section class="section">
    <div class="container">
      <div class="section__head"><h2 class="section__title">Новинки</h2><a class="link-more" href="<?php echo esc_url(add_query_arg('sort', 'new', magazin_url('catalog'))); ?>">Смотреть все →</a></div>
      <div id="home-new"></div>
    </div>
  </section>

  <section class="section">
    <div class="container benefits" id="home-benefits"></div>
  </section>
</main>
<?php
get_footer();
