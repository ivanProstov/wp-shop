<?php
/**
 * Главная собирается из настроек «Внешний вид → Главная».
 */
$home = magazin_home_settings();
$home_products = magazin_wc_products();
$home_categories = array_values(array_filter(magazin_wc_categories(), static function ($category) {
    return !empty($category['showOnHome']);
}));
$hits = magazin_home_section_products($home['hits_products'], 'hit');
$fresh = magazin_home_section_products($home['new_products'], 'new');
$hero_ids = magazin_home_effective_hero_ids($home);
$promo_image = $home['promo_image'] ? wp_get_attachment_image_url((int) $home['promo_image'], 'large') : '';
if (!$promo_image) {
    $promo_image = magazin_img('watches/velto-pro-0.webp');
}

get_header();
?>
<main id="main">
  <section class="hero">
    <div class="container hero__grid">
      <div class="hero__copy">
        <?php if ($home['hero_eyebrow'] !== '') : ?><span class="eyebrow"><?php echo esc_html($home['hero_eyebrow']); ?></span><?php endif; ?>
        <?php if ($home['hero_title'] !== '' || $home['hero_accent'] !== '') : ?>
          <h1 class="hero__title"><?php echo esc_html($home['hero_title']); ?><?php if ($home['hero_accent'] !== '') : ?> <span class="accent"><?php echo esc_html($home['hero_accent']); ?></span><?php endif; ?></h1>
        <?php endif; ?>
        <?php if ($home['hero_text'] !== '') : ?><p class="hero__text"><?php echo esc_html($home['hero_text']); ?></p><?php endif; ?>
        <?php if (($home['hero_primary_label'] !== '' && $home['hero_primary_url'] !== '') || ($home['hero_secondary_label'] !== '' && $home['hero_secondary_url'] !== '')) : ?>
          <div class="hero__actions">
            <?php if ($home['hero_primary_label'] !== '' && $home['hero_primary_url'] !== '') : ?><a class="btn btn--accent btn--lg" href="<?php echo esc_url($home['hero_primary_url']); ?>"><?php echo esc_html($home['hero_primary_label']); ?></a><?php endif; ?>
            <?php if ($home['hero_secondary_label'] !== '' && $home['hero_secondary_url'] !== '') : ?><a class="btn btn--ghost btn--lg" href="<?php echo esc_url($home['hero_secondary_url']); ?>"><?php echo esc_html($home['hero_secondary_label']); ?></a><?php endif; ?>
          </div>
        <?php endif; ?>
        <?php
        $stats = array_values(array_filter($home['stats'], static function ($stat) {
            return ($stat['value'] ?? '') !== '' || ($stat['label'] ?? '') !== '';
        }));
        if ($stats) :
        ?>
          <dl class="hero__stats">
            <?php foreach ($stats as $stat) : ?><div><?php if (($stat['value'] ?? '') !== '') : ?><dt><?php echo esc_html($stat['value']); ?></dt><?php endif; ?><?php if (($stat['label'] ?? '') !== '') : ?><dd><?php echo esc_html($stat['label']); ?></dd><?php endif; ?></div><?php endforeach; ?>
          </dl>
        <?php endif; ?>
      </div>
      <div class="hero__visual" aria-hidden="true">
        <?php magazin_home_hero_card((int) ($hero_ids[0] ?? 0), 'hero-card--main'); ?>
        <?php magazin_home_hero_card((int) ($hero_ids[1] ?? 0), 'hero-card--a'); ?>
        <?php magazin_home_hero_card((int) ($hero_ids[2] ?? 0), 'hero-card--b'); ?>
      </div>
    </div>
  </section>

  <?php if ($home_categories) : ?>
    <section class="section">
      <div class="container">
        <div class="section__head"><?php if ($home['categories_title'] !== '') : ?><h2 class="section__title"><?php echo esc_html($home['categories_title']); ?></h2><?php endif; ?><a class="link-more" href="<?php echo esc_url(magazin_url('catalog')); ?>"><?php echo esc_html($home['categories_link']); ?></a></div>
        <div class="cat-grid">
          <?php foreach ($home_categories as $category) :
              $count = 0;
              foreach ($home_products as $item) {
                  $cats = $item['cats'] ?? [$item['cat']];
                  if (in_array($category['id'], $cats, true)) {
                      $count++;
                  }
              }
              $term = get_term_by('slug', $category['id'], 'product_cat');
              $url = ($term instanceof WP_Term) ? get_term_link($term) : magazin_url('catalog', $category['id']);
              if (is_wp_error($url) || !$url) {
                  $url = magazin_url('catalog', $category['id']);
              }
              $blurb = trim((string) ($term instanceof WP_Term ? $term->description : ''));
              ?>
            <a class="cat-tile reveal" href="<?php echo esc_url($url); ?>">
              <?php if ($category['image'] !== '') : ?><img src="<?php echo esc_url($category['image']); ?>" alt="" width="800" height="600" loading="lazy"><?php endif; ?>
              <span class="cat-tile__body"><strong><?php echo esc_html($category['name']); ?></strong><small><?php echo (int) $count; ?> <?php echo esc_html(magazin_russian_plural($count, 'товар', 'товара', 'товаров')); ?><?php if ($blurb !== '') : ?> · <?php echo esc_html($blurb); ?><?php endif; ?></small></span>
              <span class="cat-tile__arrow"><?php echo magazin_icon('arrow', 18); ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($hits) : ?>
    <section class="section" id="hits">
      <div class="container">
        <div class="section__head"><?php if ($home['hits_title'] !== '') : ?><h2 class="section__title"><?php echo esc_html($home['hits_title']); ?></h2><?php endif; ?><?php if ($home['hits_link'] !== '' && $home['hits_url'] !== '') : ?><a class="link-more" href="<?php echo esc_url($home['hits_url']); ?>"><?php echo esc_html($home['hits_link']); ?></a><?php endif; ?></div>
        <div class="grid"><?php foreach ($hits as $product) magazin_product_card($product); ?></div>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($home['promo_title'] !== '' || $home['promo_text'] !== '') : ?>
    <section class="section">
      <div class="container">
        <a class="promo reveal" href="<?php echo esc_url($home['promo_url'] !== '' ? $home['promo_url'] : magazin_url('catalog')); ?>">
          <div class="promo__copy">
            <?php if ($home['promo_eyebrow'] !== '') : ?><span class="eyebrow"><?php echo esc_html($home['promo_eyebrow']); ?></span><?php endif; ?>
            <?php if ($home['promo_title'] !== '') : ?><h2><?php echo esc_html($home['promo_title']); ?></h2><?php endif; ?>
            <?php if ($home['promo_text'] !== '') : ?><p><?php echo esc_html($home['promo_text']); ?></p><?php endif; ?>
            <?php if ($home['promo_label'] !== '') : ?><span class="btn btn--accent"><?php echo esc_html($home['promo_label']); ?></span><?php endif; ?>
          </div>
          <?php if ($promo_image) : ?><div class="promo__art" aria-hidden="true"><img src="<?php echo esc_url($promo_image); ?>" alt="" width="800" height="600" loading="lazy"></div><?php endif; ?>
        </a>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($fresh) : ?>
    <section class="section">
      <div class="container">
        <div class="section__head"><?php if ($home['new_title'] !== '') : ?><h2 class="section__title"><?php echo esc_html($home['new_title']); ?></h2><?php endif; ?><?php if ($home['new_link'] !== '' && $home['new_url'] !== '') : ?><a class="link-more" href="<?php echo esc_url($home['new_url']); ?>"><?php echo esc_html($home['new_link']); ?></a><?php endif; ?></div>
        <div class="grid"><?php foreach ($fresh as $product) magazin_product_card($product); ?></div>
      </div>
    </section>
  <?php endif; ?>

  <?php
  $benefits = [];
  foreach ($home['benefits'] as $index => $benefit) {
      if (($benefit['title'] ?? '') === '' && ($benefit['text'] ?? '') === '') {
          continue;
      }
      $benefits[] = [$index, $benefit];
  }
  if ($benefits) :
  ?>
    <section class="section">
      <div class="container benefits">
        <?php foreach ($benefits as [$index, $benefit]) : ?>
          <div class="benefit reveal"><span class="benefit__icon"><?php echo magazin_icon(MAGAZIN_HOME_BENEFIT_ICONS[$index] ?? 'shield', 24); ?></span><div><strong><?php echo esc_html($benefit['title'] ?? ''); ?></strong><p><?php echo esc_html($benefit['text'] ?? ''); ?></p></div></div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</main>
<?php
get_footer();
