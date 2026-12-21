<?php
/**
 * Подтверждение оплаты bePaid на локальном стенде:
 * webhook с их сервера до localhost не доходит, поэтому после возврата
 * на order-received статус запрашиваем у API по UID или номеру заказа.
 */

add_action('woocommerce_before_thankyou', 'magazin_sync_begateway_payment', 5);
add_action('woocommerce_thankyou', 'magazin_sync_begateway_payment', 1);

// После закрытия виджета bePaid без оплаты вернуть на оформление.
add_filter('woocommerce_get_cancel_order_url', 'magazin_begateway_cancel_to_checkout', 10, 3);
add_filter('woocommerce_get_cancel_order_url_raw', 'magazin_begateway_cancel_to_checkout', 10, 3);

function magazin_begateway_cancel_to_checkout($url, $order = null, $redirect = '') {
	if (!function_exists('is_wc_endpoint_url') || !is_wc_endpoint_url('order-pay')) {
		return $url;
	}
	if ($redirect !== '') {
		return $url;
	}
	return add_query_arg('redirect', wc_get_checkout_url(), remove_query_arg('redirect', $url));
}

// Убрать залипшую ошибку «заказ не может быть отменен» на чекауте.
add_action('template_redirect', 'magazin_clear_stuck_cancel_notice', 1);

function magazin_clear_stuck_cancel_notice() {
	if (!function_exists('is_checkout') || !is_checkout() || !function_exists('WC') || !WC()->session) {
		return;
	}
	$all = WC()->session->get('wc_notices', []);
	if (empty($all['error']) || !is_array($all['error'])) {
		return;
	}
	$filtered = [];
	$changed = false;
	foreach ($all['error'] as $notice) {
		$text = is_array($notice) ? (string) ($notice['notice'] ?? '') : (string) $notice;
		if (preg_match('/не может быть отменен|can no longer be cancelled/iu', wp_strip_all_tags($text))) {
			$changed = true;
			continue;
		}
		$filtered[] = $notice;
	}
	if (!$changed) {
		return;
	}
	$all['error'] = $filtered;
	if (!$filtered) {
		unset($all['error']);
	}
	WC()->session->set('wc_notices', $all);
}

function magazin_sync_begateway_payment($order_id) {
	$order = wc_get_order($order_id);
	if (!$order || $order->get_payment_method() !== 'begateway' || !$order->needs_payment()) {
		return;
	}
	if (!class_exists('WC_Gateway_BeGateway') || !class_exists('\\BeGateway\\QueryByUid')) {
		return;
	}

	$settings = get_option('woocommerce_begateway_settings', []);
	if (empty($settings['shop-id']) || empty($settings['secret-key']) || empty($settings['domain-gateway'])) {
		return;
	}

	\BeGateway\Settings::$gatewayBase = 'https://' . $settings['domain-gateway'];
	\BeGateway\Settings::$checkoutBase = 'https://' . ($settings['domain-checkout'] ?? 'checkout.bepaid.by');
	\BeGateway\Settings::$shopId = $settings['shop-id'];
	\BeGateway\Settings::$shopKey = $settings['secret-key'];
	if (!empty($settings['public-key'])) {
		\BeGateway\Settings::$shopPubKey = $settings['public-key'];
	}

	$uid = isset($_GET['uid']) ? sanitize_text_field(wp_unslash($_GET['uid'])) : '';
	$response = null;

	if ($uid !== '') {
		$query = new \BeGateway\QueryByUid();
		$query->setUid($uid);
		$response = $query->submit();
	} elseif (class_exists('\\BeGateway\\QueryByTrackingId')) {
		$query = new \BeGateway\QueryByTrackingId();
		$query->setTrackingId((string) $order_id);
		$response = $query->submit();
	}

	if (!$response || !$response->isSuccess()) {
		return;
	}

	$tracking = (string) $response->getTrackingId();
	if ($tracking !== '' && (string) $order_id !== $tracking) {
		return;
	}

	$order->payment_complete($response->getUid());
	$order->add_order_note('Оплата bePaid подтверждена по API после возврата с платёжной страницы.');
}
