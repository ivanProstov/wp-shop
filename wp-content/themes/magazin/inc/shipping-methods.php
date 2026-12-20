<?php
/**
 * Встроенные способы доставки. ID фиксированные, цены по умолчанию
 * можно изменить в зоне WooCommerce.
 */

class Magazin_Shipping_Method extends WC_Shipping_Method {
	protected $default_title = '';
	protected $default_cost = '0';

	public function __construct($instance_id = 0) {
		$this->instance_id = absint($instance_id);
		$this->method_title = $this->default_title;
		$this->method_description = 'Стоимость можно изменить в настройках способа.';
		$this->supports = ['shipping-zones', 'instance-settings', 'instance-settings-modal'];
		if ($this->id === 'magazin_pickup') {
			$this->supports[] = 'local-pickup';
		}
		$this->init();
	}

	public function init() {
		$this->init_form_fields();
		$this->init_settings();
		$this->title = $this->get_option('title', $this->default_title);
		$this->tax_status = 'none';
		add_action('woocommerce_update_options_shipping_' . $this->id, [$this, 'process_admin_options']);
	}

	public function init_form_fields() {
		$this->instance_form_fields = [
			'title' => [
				'title' => 'Название',
				'type' => 'text',
				'default' => $this->default_title,
			],
			'cost' => [
				'title' => 'Стоимость',
				'type' => 'text',
				'default' => $this->default_cost,
				'description' => 'Сумма в BYN.',
			],
			'description' => [
				'title' => 'Описание',
				'type' => 'textarea',
				'default' => '',
				'description' => 'Показывается на оформлении заказа под заголовком «Информация о доставке». Можно использовать HTML: ссылки, жирный текст.',
			],
		];
	}

	public function validate_textarea_field($key, $value) {
		$value = parent::validate_textarea_field($key, $value);
		if ($key === 'description') {
			$value = magazin_shipping_description_html($value);
		}
		return $value;
	}

	public function calculate_shipping($package = []) {
		$this->add_rate([
			'id' => $this->get_rate_id(),
			'label' => $this->title,
			'cost' => $this->get_option('cost', $this->default_cost),
			'package' => $package,
		]);
	}
}

class Magazin_Shipping_Pickup extends Magazin_Shipping_Method {
	protected $default_title = 'Самовывоз';
	protected $default_cost = '0';

	public function __construct($instance_id = 0) {
		$this->id = 'magazin_pickup';
		parent::__construct($instance_id);
	}
}

class Magazin_Shipping_Courier extends Magazin_Shipping_Method {
	protected $default_title = 'Курьером';
	protected $default_cost = '5';

	public function __construct($instance_id = 0) {
		$this->id = 'magazin_courier';
		parent::__construct($instance_id);
	}
}

class Magazin_Shipping_Belpost extends Magazin_Shipping_Method {
	protected $default_title = 'Белпочтой';
	protected $default_cost = '6';

	public function __construct($instance_id = 0) {
		$this->id = 'magazin_belpost';
		parent::__construct($instance_id);
	}
}

class Magazin_Shipping_Europochta extends Magazin_Shipping_Method {
	protected $default_title = 'Европочтой';
	protected $default_cost = '6';

	public function __construct($instance_id = 0) {
		$this->id = 'magazin_europochta';
		parent::__construct($instance_id);
	}
}

add_filter('woocommerce_shipping_methods', 'magazin_register_shipping_methods');

function magazin_register_shipping_methods($methods) {
	$methods['magazin_pickup'] = 'Magazin_Shipping_Pickup';
	$methods['magazin_courier'] = 'Magazin_Shipping_Courier';
	$methods['magazin_belpost'] = 'Magazin_Shipping_Belpost';
	$methods['magazin_europochta'] = 'Magazin_Shipping_Europochta';
	return $methods;
}

add_action('woocommerce_init', 'magazin_ensure_builtin_shipping', 20);

function magazin_builtin_shipping_definitions() {
	return [
		'magazin_pickup' => ['title' => 'Самовывоз', 'cost' => '0'],
		'magazin_courier' => ['title' => 'Курьером', 'cost' => '5'],
		'magazin_belpost' => ['title' => 'Белпочтой', 'cost' => '6'],
		'magazin_europochta' => ['title' => 'Европочтой', 'cost' => '6'],
	];
}

function magazin_ensure_builtin_shipping() {
	if (!class_exists('WC_Shipping_Zone')) {
		return;
	}
	$zone = magazin_belarus_shipping_zone();
	$present = [];
	foreach ($zone->get_shipping_methods(false) as $method) {
		$present[$method->id] = true;
	}
	$changed = false;
	foreach (magazin_builtin_shipping_definitions() as $method_id => $definition) {
		if (!empty($present[$method_id])) {
			continue;
		}
		$instance_id = $zone->add_shipping_method($method_id);
		if (!$instance_id) {
			continue;
		}
		update_option('woocommerce_' . $method_id . '_' . $instance_id . '_settings', [
			'title' => $definition['title'],
			'cost' => $definition['cost'],
		]);
		$changed = true;
	}
	if (!get_option('magazin_legacy_flat_rates_disabled')) {
		global $wpdb;
		foreach ($zone->get_shipping_methods(false) as $method) {
			if ($method->id !== 'flat_rate') {
				continue;
			}
			if (!preg_match('/курьер|белпочт|европочт/iu', (string) $method->get_title())) {
				continue;
			}
			$wpdb->update(
				$wpdb->prefix . 'woocommerce_shipping_zone_methods',
				['is_enabled' => 0],
				['instance_id' => $method->get_instance_id()]
			);
			$changed = true;
		}
		update_option('magazin_legacy_flat_rates_disabled', 'yes');
	}
	if ($changed && class_exists('WC_Cache_Helper')) {
		WC_Cache_Helper::get_transient_version('shipping', true);
	}
}

function magazin_belarus_shipping_zone() {
	foreach (WC_Shipping_Zones::get_zones() as $zone_data) {
		$zone = new WC_Shipping_Zone($zone_data['id']);
		foreach ($zone->get_zone_locations() as $location) {
			if ($location->type === 'country' && strtoupper($location->code) === 'BY') {
				return $zone;
			}
		}
	}
	$zone = new WC_Shipping_Zone();
	$zone->set_zone_name('Беларусь');
	$zone->save();
	$zone->add_location('BY', 'country');
	return $zone;
}

function magazin_shipping_description_html($html) {
	$html = wp_kses_post((string) $html);
	return (string) preg_replace_callback('/<a\b[^>]*>.*?<\/a>/is', function ($match) {
		if (!preg_match('/\bhref\s*=\s*([\'"])(.*?)\1/i', $match[0], $href)) {
			return $match[0];
		}
		if (preg_match('~^(https?:|mailto:|/|#)~i', $href[2])) {
			return $match[0];
		}
		return wp_strip_all_tags($match[0]);
	}, $html);
}

add_action('wp_enqueue_scripts', 'magazin_shipping_descriptions_script', 20);

function magazin_shipping_descriptions_script() {
	if (!function_exists('is_checkout') || !is_checkout() || !class_exists('WC_Shipping_Zones')) {
		return;
	}
	$map = [];
	foreach (magazin_belarus_shipping_zone()->get_shipping_methods(false) as $method) {
		if (!isset(magazin_builtin_shipping_definitions()[$method->id])) {
			continue;
		}
		$html = magazin_shipping_description_html($method->get_option('description', ''));
		if ($html === '') {
			continue;
		}
		$map[$method->id] = $html;
	}
	wp_add_inline_script(
		'magazin-page',
		'window.magazinShippingDescriptions=' . wp_json_encode($map) . ';',
		'before'
	);
}
