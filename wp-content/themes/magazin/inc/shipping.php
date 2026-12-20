<?php
/**
 * Адреса магазинов для самовывоза на блочном оформлении заказа.
 */

function magazin_store_locations() {
	$saved = get_option('magazin_stores');
	if (!is_array($saved)) {
		return [
			[
				'id' => 'main',
				'title' => 'Магазин',
				'address' => 'Минск, пр-т Примерный, 1',
				'hours' => 'Ежедневно с 9:00 до 21:00',
			],
		];
	}
	return magazin_sanitize_store_locations($saved);
}

function magazin_sanitize_store_locations($rows) {
	$stores = [];
	$used = [];
	foreach ((array) $rows as $row) {
		if (!is_array($row)) {
			continue;
		}
		$address = sanitize_text_field($row['address'] ?? '');
		if ($address === '') {
			continue;
		}
		$id = sanitize_key($row['id'] ?? '');
		if ($id === '' || isset($used[$id])) {
			$id = 'store-' . wp_generate_password(6, false, false);
		}
		$used[$id] = true;
		$stores[] = [
			'id' => $id,
			'title' => sanitize_text_field($row['title'] ?? ''),
			'address' => $address,
			'hours' => sanitize_text_field($row['hours'] ?? ''),
		];
	}
	return $stores;
}

function magazin_store_location_label($store) {
	$parts = array_filter([$store['title'], $store['address']]);
	$label = implode(' — ', $parts);
	if ($store['hours'] !== '') {
		$label .= ' (' . $store['hours'] . ')';
	}
	return $label;
}

add_action('woocommerce_init', 'magazin_register_pickup_field', 20);

function magazin_register_pickup_field() {
	if (!function_exists('woocommerce_register_additional_checkout_field')) {
		return;
	}
	$options = [];
	foreach (magazin_store_locations() as $store) {
		$options[] = [
			'value' => $store['id'],
			'label' => magazin_store_location_label($store),
		];
	}
	if (!$options) {
		return;
	}
	$when_pickup = [
		'cart' => [
			'type' => 'object',
			'properties' => [
				'prefers_collection' => [
					'const' => true,
				],
			],
			'required' => ['prefers_collection'],
		],
	];
	try {
		woocommerce_register_additional_checkout_field([
			'id' => 'magazin/pickup-store',
			'label' => 'Адрес магазина',
			'location' => 'order',
			'type' => 'select',
			'placeholder' => 'Выберите магазин',
			'options' => $options,
			'required' => false,
			'hidden' => ['not' => $when_pickup],
			'show_in_order_confirmation' => true,
		]);
	} catch (Throwable $error) {
		return;
	}
}

add_filter('woocommerce_default_address_fields', 'magazin_optional_address_fields');

function magazin_optional_address_fields($fields) {
	foreach ($fields as $key => $field) {
		if ($key === 'phone') {
			continue;
		}
		$fields[$key]['required'] = false;
	}
	return $fields;
}

add_filter('woocommerce_get_country_locale', 'magazin_optional_country_locale');

function magazin_optional_country_locale($locales) {
	foreach ($locales as $country => $fields) {
		if (!is_array($fields)) {
			continue;
		}
		foreach ($fields as $key => $field) {
			if (!is_array($field) || $key === 'phone') {
				continue;
			}
			$locales[$country][$key]['required'] = false;
		}
	}
	return $locales;
}

add_action('init', 'magazin_require_checkout_phone_option');

function magazin_require_checkout_phone_option() {
	if (get_option('woocommerce_checkout_phone_field') !== 'required') {
		update_option('woocommerce_checkout_phone_field', 'required');
	}
}

add_action('woocommerce_blocks_checkout_enqueue_data', 'magazin_relax_block_checkout_fields', 5);
add_action('woocommerce_blocks_cart_enqueue_data', 'magazin_relax_block_checkout_fields', 5);

function magazin_relax_block_checkout_fields() {
	if (!class_exists(\Automattic\WooCommerce\Blocks\Package::class)) {
		return;
	}
	$container = \Automattic\WooCommerce\Blocks\Package::container();
	$registry = $container->get(\Automattic\WooCommerce\Blocks\Assets\AssetDataRegistry::class);
	if ($registry->exists('defaultFields')) {
		return;
	}
	$checkout_fields = $container->get(\Automattic\WooCommerce\Blocks\Domain\Services\CheckoutFields::class);
	$fields = array_merge($checkout_fields->get_core_fields(), $checkout_fields->get_additional_fields());
	foreach ($fields as $key => $field) {
		$fields[$key]['required'] = $key === 'phone';
		if ($key === 'phone') {
			$fields[$key]['hidden'] = false;
		}
	}
	$registry->add('defaultFields', $fields);
}

add_filter('woocommerce_order_get_billing_email', 'magazin_allow_empty_checkout_email', 10, 2);

function magazin_allow_empty_checkout_email($email, $order) {
	if ($email !== '' && $email !== null) {
		return $email;
	}
	foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 8) as $frame) {
		if (($frame['function'] ?? '') === 'validate_email') {
			return 'guest@example.com';
		}
	}
	return $email;
}

add_action('woocommerce_store_api_checkout_update_order_from_request', 'magazin_require_order_phone', 10, 2);

function magazin_require_order_phone($order, $request) {
	if (strtoupper($request->get_method()) !== 'POST') {
		return;
	}
	$billing = $request['billing_address']['phone'] ?? '';
	$shipping = $request['shipping_address']['phone'] ?? '';
	$phone = trim((string) $billing) !== '' ? $billing : $shipping;
	if (trim((string) $phone) === '') {
		$phone = $order->get_billing_phone() ?: $order->get_shipping_phone();
	}
	if (trim((string) $phone) !== '') {
		return;
	}
	throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException(
		'magazin_phone_required',
		'Укажите телефон для связи',
		400
	);
}

add_action('admin_menu', 'magazin_stores_admin_menu');

function magazin_stores_admin_menu() {
	add_theme_page(
		'Адреса магазинов',
		'Адреса магазинов',
		'edit_theme_options',
		'magazin-stores',
		'magazin_stores_admin_page'
	);
}

add_action('admin_init', 'magazin_stores_admin_save');

function magazin_stores_admin_save() {
	if (empty($_POST['magazin_stores_save'])) {
		return;
	}
	if (!current_user_can('edit_theme_options')) {
		return;
	}
	check_admin_referer('magazin_stores');
	$stores = magazin_sanitize_store_locations(wp_unslash($_POST['stores'] ?? []));
	update_option('magazin_stores', $stores);
	wp_safe_redirect(add_query_arg(['page' => 'magazin-stores', 'updated' => '1'], admin_url('themes.php')));
	exit;
}

function magazin_stores_admin_page() {
	if (!current_user_can('edit_theme_options')) {
		return;
	}
	$stores = magazin_store_locations();
	if (!$stores) {
		$stores = [['id' => '', 'title' => '', 'address' => '', 'hours' => '']];
	}
	?>
	<div class="wrap">
		<h1>Адреса магазинов</h1>
		<?php if (!empty($_GET['updated'])) : ?>
			<div class="notice notice-success is-dismissible"><p>Адреса сохранены.</p></div>
		<?php endif; ?>
		<p>Эти адреса покупатель выбирает на оформлении заказа, если доставка — самовывоз.</p>
		<form method="post">
			<?php wp_nonce_field('magazin_stores'); ?>
			<table class="widefat" id="magazin-stores">
				<thead>
					<tr>
						<th>Название</th>
						<th>Адрес</th>
						<th>Часы</th>
						<th></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($stores as $index => $store) {
						magazin_stores_admin_row($store, $index);
					} ?>
				</tbody>
			</table>
			<p><button type="button" class="button" id="magazin-store-add">Добавить адрес</button></p>
			<p><button type="submit" class="button button-primary" name="magazin_stores_save" value="1">Сохранить</button></p>
		</form>
		<template id="magazin-store-template">
			<?php magazin_stores_admin_row(['id' => '', 'title' => '', 'address' => '', 'hours' => ''], '__i__'); ?>
		</template>
		<script>
			(function () {
				const table = document.querySelector('#magazin-stores tbody');
				const template = document.getElementById('magazin-store-template');
				const renumber = () => {
					table.querySelectorAll('tr').forEach((row, index) => {
						row.querySelectorAll('[name]').forEach((input) => {
							input.name = input.name.replace(/stores\[[^\]]+\]/, 'stores[' + index + ']');
						});
					});
				};
				document.getElementById('magazin-store-add').addEventListener('click', () => {
					table.insertAdjacentHTML('beforeend', template.innerHTML);
					renumber();
				});
				table.addEventListener('click', (event) => {
					const button = event.target.closest('[data-remove]');
					if (!button) return;
					const rows = table.querySelectorAll('tr');
					if (rows.length === 1) {
						rows[0].querySelectorAll('input').forEach((input) => { input.value = ''; });
						return;
					}
					button.closest('tr').remove();
					renumber();
				});
				table.closest('form').addEventListener('submit', renumber);
			}());
		</script>
	</div>
	<?php
}

function magazin_stores_admin_row($store, $index) {
	?>
	<tr>
		<td><input class="regular-text" type="text" name="stores[<?php echo esc_attr($index); ?>][title]" value="<?php echo esc_attr($store['title']); ?>"></td>
		<td><input class="regular-text" type="text" name="stores[<?php echo esc_attr($index); ?>][address]" value="<?php echo esc_attr($store['address']); ?>"></td>
		<td><input class="regular-text" type="text" name="stores[<?php echo esc_attr($index); ?>][hours]" value="<?php echo esc_attr($store['hours']); ?>"></td>
		<td>
			<input type="hidden" name="stores[<?php echo esc_attr($index); ?>][id]" value="<?php echo esc_attr($store['id']); ?>">
			<button type="button" class="button-link-delete" data-remove>Удалить</button>
		</td>
	</tr>
	<?php
}
