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
			'required' => $when_pickup,
			'hidden' => ['not' => $when_pickup],
			'show_in_order_confirmation' => true,
		]);
	} catch (Throwable $error) {
		return;
	}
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
