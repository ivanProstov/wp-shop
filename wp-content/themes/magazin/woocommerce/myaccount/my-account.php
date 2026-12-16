<?php
/**
 * Личный кабинет. Навигация и содержимое по-прежнему отдают хуки WooCommerce.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.5.0
 */

defined('ABSPATH') || exit;
?>
<div class="magazin-account">
  <header class="magazin-account__head">
    <p class="eyebrow">Кабинет</p>
    <h1 class="page-title">Личный кабинет</h1>
  </header>
  <div class="magazin-account__layout">
    <?php
    /**
     * My Account navigation.
     *
     * @since 2.6.0
     */
    do_action('woocommerce_account_navigation');
    ?>
    <div class="woocommerce-MyAccount-content magazin-account__content">
      <?php
      /**
       * My Account content.
       *
       * @since 2.6.0
       */
      do_action('woocommerce_account_content');
      ?>
    </div>
  </div>
</div>
