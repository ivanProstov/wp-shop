<?php
/**
 * Демо-уведомление: снизу на витрине, галочка во «Внешний вид».
 */

function magazin_demo_notice_enabled(): bool {
	return get_option('magazin_demo_notice_enabled', '1') === '1';
}

add_action('admin_menu', 'magazin_demo_notice_admin_menu');

function magazin_demo_notice_admin_menu(): void {
	add_theme_page(
		'Демо-уведомление',
		'Демо-уведомление',
		'edit_theme_options',
		'magazin-demo-notice',
		'magazin_demo_notice_admin_page'
	);
}

add_action('admin_init', 'magazin_demo_notice_admin_save');

function magazin_demo_notice_admin_save(): void {
	if (empty($_POST['magazin_demo_notice_save'])) {
		return;
	}
	if (!current_user_can('edit_theme_options')) {
		return;
	}
	check_admin_referer('magazin_demo_notice');
	$enabled = !empty($_POST['magazin_demo_notice_enabled']) ? '1' : '0';
	update_option('magazin_demo_notice_enabled', $enabled);
	wp_safe_redirect(add_query_arg([
		'page' => 'magazin-demo-notice',
		'updated' => '1',
	], admin_url('themes.php')));
	exit;
}

function magazin_demo_notice_admin_page(): void {
	if (!current_user_can('edit_theme_options')) {
		return;
	}
	$enabled = magazin_demo_notice_enabled();
	?>
	<div class="wrap">
		<h1>Демо-уведомление</h1>
		<?php if (!empty($_GET['updated'])) : ?>
			<div class="notice notice-success is-dismissible"><p>Настройки сохранены.</p></div>
		<?php endif; ?>
		<p>Показывает посетителям снизу экрана сообщение, что магазин создан для примера и реальные заказы недоступны. После закрытия баннер больше не появляется у этого браузера (localStorage).</p>
		<form method="post">
			<?php wp_nonce_field('magazin_demo_notice'); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Показ на сайте</th>
					<td>
						<label for="magazin_demo_notice_enabled">
							<input type="checkbox" id="magazin_demo_notice_enabled" name="magazin_demo_notice_enabled" value="1" <?php checked($enabled); ?>>
							Показывать демо-уведомление
						</label>
					</td>
				</tr>
			</table>
			<p><button type="submit" class="button button-primary" name="magazin_demo_notice_save" value="1">Сохранить</button></p>
		</form>
	</div>
	<?php
}

add_action('wp_footer', 'magazin_demo_notice_render', 5);

function magazin_demo_notice_render(): void {
	if (is_admin() || !magazin_demo_notice_enabled()) {
		return;
	}
	$text = 'Этот магазин создан для примера. Здесь нельзя заказать реальные товары.';
	?>
	<div
		class="demo-notice"
		id="magazin-demo-notice"
		hidden
		role="status"
		data-storage-key="magazin_demo_notice_dismissed"
	>
		<p class="demo-notice__text"><?php echo esc_html($text); ?></p>
		<button type="button" class="demo-notice__close" data-dismiss aria-label="Закрыть уведомление">
			<span aria-hidden="true">×</span>
		</button>
	</div>
	<?php
}
