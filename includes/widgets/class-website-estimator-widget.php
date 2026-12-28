<?php

namespace FoundationElementorPlus\Widgets;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Website Estimator: small or bespoke site, a pages slider, extras and a
 * hosting plan, with a live planning total.
 *
 * Every price is read at render time from the Inkfire project calculator's
 * pricing catalogue (option `foundation_pricing_catalog`), so the page can
 * never drift from the calculator. The figures in the controls below are
 * only used when a key is missing from the catalogue.
 *
 * Works without JavaScript: the server renders the default choices and
 * their total. The script recalculates on every change and announces the
 * new total in an aria-live region.
 */
class Website_Estimator_Widget extends Widget_Base {
	public const CATALOG_OPTION = 'foundation_pricing_catalog';

	/**
	 * Fallback prices (GBP, no VAT), used only when the catalogue lacks a key.
	 *
	 * @var array<string, int>
	 */
	private const FALLBACK = array(
		'web_platform_fee'                 => 500,
		'web_small_per_page'               => 450,
		'web_bespoke_design_per_page'      => 300,
		'web_bespoke_development_per_page' => 600,
		'web_woocommerce'                  => 750,
		'web_accessibility_setup'          => 500,
		'web_accessibility_testing'        => 100,
		'web_alt_text_25'                  => 150,
		'web_host_only'                    => 30,
		'web_host_plugins'                 => 45,
		'web_host_edit_1'                  => 95,
		'web_host_edit_4'                  => 245,
	);

	public function get_name() {
		return 'foundation-website-estimator';
	}

	public function get_title() {
		return esc_html__( 'Foundation Website Estimator', 'foundation-elementor-plus' );
	}

	public function get_icon() {
		return 'eicon-price-table';
	}

	public function get_categories() {
		return array( \FoundationElementorPlus\Plugin::CATEGORY_SLUG );
	}

	public function get_keywords() {
		return array( 'foundation', 'estimator', 'calculator', 'price', 'pricing', 'website', 'quote' );
	}

	public function get_style_depends(): array {
		return array( 'foundation-elementor-plus-website-estimator' );
	}

	public function get_script_depends(): array {
		return array( 'foundation-elementor-plus-website-estimator' );
	}

	/* ------------------------------------------------------------------
	 * Controls
	 * ------------------------------------------------------------------ */

	protected function register_controls() {
		$this->start_controls_section(
			'section_type',
			array( 'label' => esc_html__( 'Type of website', 'foundation-elementor-plus' ) )
		);
		$this->text_control( 'type_label', 'Question', 'Type of website' );
		$this->text_control( 'small_label', 'Small website label', 'Small website' );
		$this->text_control( 'bespoke_label', 'Bespoke website label', 'Bespoke website' );
		$this->text_control( 'per_page_text', 'Price line under each option', '{platform} + {per_page} a page', '{platform} and {per_page} are filled in from the calculator.' );
		$this->add_control(
			'default_type',
			array(
				'label'   => esc_html__( 'Selected at first', 'foundation-elementor-plus' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'bespoke',
				'options' => array(
					'small'   => esc_html__( 'Small website', 'foundation-elementor-plus' ),
					'bespoke' => esc_html__( 'Bespoke website', 'foundation-elementor-plus' ),
				),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_pages',
			array( 'label' => esc_html__( 'Pages', 'foundation-elementor-plus' ) )
		);
		$this->text_control( 'pages_label', 'Question', 'How many pages?' );
		$this->add_control(
			'pages_min',
			array(
				'label'   => esc_html__( 'Fewest pages', 'foundation-elementor-plus' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 100,
				'default' => 1,
			)
		);
		$this->add_control(
			'pages_max',
			array(
				'label'   => esc_html__( 'Most pages', 'foundation-elementor-plus' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 2,
				'max'     => 200,
				'default' => 30,
			)
		);
		$this->add_control(
			'pages_default',
			array(
				'label'   => esc_html__( 'Pages at first', 'foundation-elementor-plus' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 200,
				'default' => 5,
			)
		);
		$this->add_control(
			'pages_help',
			array(
				'label'   => esc_html__( 'Help text', 'foundation-elementor-plus' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 3,
				'default' => "Count each unique page, such as Home, About, Services and Contact. Blog posts and shop products don't count.",
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_extras',
			array( 'label' => esc_html__( 'Extras', 'foundation-elementor-plus' ) )
		);
		$this->text_control( 'extras_label', 'Question', 'Extras' );

		$extra = new Repeater();
		$extra->add_control(
			'label',
			array(
				'label'       => esc_html__( 'Name', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'Online shop',
				'label_block' => true,
			)
		);
		$extra->add_control(
			'note',
			array(
				'label'       => esc_html__( 'Small note (hidden on the compact card)', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'label_block' => true,
			)
		);
		$extra->add_control(
			'row_label',
			array(
				'label'       => esc_html__( 'Line in the estimate (empty = name)', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'label_block' => true,
			)
		);
		$extra->add_control(
			'price_key',
			array(
				'label'       => esc_html__( 'Calculator price key', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'web_woocommerce',
				'label_block' => true,
				'description' => esc_html__( 'A key from the project calculator catalogue, such as web_woocommerce.', 'foundation-elementor-plus' ),
			)
		);
		$extra->add_control(
			'fallback_price',
			array(
				'label'       => esc_html__( 'Price if the key is missing (£)', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'default'     => 0,
			)
		);
		$this->add_control(
			'extras',
			array(
				'label'       => esc_html__( 'Extras', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $extra->get_controls(),
				'title_field' => '{{{ label }}}',
				'default'     => array(
					array( 'label' => 'Online shop', 'note' => 'WooCommerce, set up and styled', 'row_label' => '', 'price_key' => 'web_woocommerce', 'fallback_price' => 750 ),
					array( 'label' => 'Accessibility setup', 'note' => 'Extra accessibility configuration', 'row_label' => '', 'price_key' => 'web_accessibility_setup', 'fallback_price' => 500 ),
					array( 'label' => 'Accessibility testing', 'note' => 'Checked before launch', 'row_label' => '', 'price_key' => 'web_accessibility_testing', 'fallback_price' => 100 ),
					array( 'label' => 'Alt text writing', 'note' => 'Up to 25 images', 'row_label' => 'Alt text, up to 25 images', 'price_key' => 'web_alt_text_25', 'fallback_price' => 150 ),
				),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_hosting',
			array( 'label' => esc_html__( 'Hosting', 'foundation-elementor-plus' ) )
		);
		$this->text_control( 'hosting_label', 'Question', 'Hosting and care after launch' );
		$this->text_control( 'hosting_none', 'No hosting option', 'No hosting, thanks' );

		$plan = new Repeater();
		$plan->add_control(
			'label',
			array(
				'label'       => esc_html__( 'Name', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'Hosting only',
				'label_block' => true,
			)
		);
		$plan->add_control(
			'price_key',
			array(
				'label'       => esc_html__( 'Calculator price key', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'web_host_only',
				'label_block' => true,
			)
		);
		$plan->add_control(
			'fallback_price',
			array(
				'label'   => esc_html__( 'Monthly price if the key is missing (£)', 'foundation-elementor-plus' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'default' => 0,
			)
		);
		$plan->add_control(
			'is_default',
			array(
				'label'        => esc_html__( 'Selected at first', 'foundation-elementor-plus' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);
		$this->add_control(
			'hosting_plans',
			array(
				'label'       => esc_html__( 'Hosting plans', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $plan->get_controls(),
				'title_field' => '{{{ label }}}',
				'default'     => array(
					array( 'label' => 'Hosting only', 'price_key' => 'web_host_only', 'fallback_price' => 30, 'is_default' => '' ),
					array( 'label' => 'Hosting + plugin updates', 'price_key' => 'web_host_plugins', 'fallback_price' => 45, 'is_default' => 'yes' ),
					array( 'label' => 'Hosting + 1 hour editing', 'price_key' => 'web_host_edit_1', 'fallback_price' => 95, 'is_default' => '' ),
					array( 'label' => 'Hosting + 4 hours editing', 'price_key' => 'web_host_edit_4', 'fallback_price' => 245, 'is_default' => '' ),
				),
			)
		);
		$this->text_control( 'hosting_option_text', 'Option text', '{name}: {price} a month', '{name} and {price} are filled in.' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_result',
			array( 'label' => esc_html__( 'Estimate card', 'foundation-elementor-plus' ) )
		);
		$this->text_control( 'result_title', 'Title', 'Your planning estimate' );
		$this->text_control( 'monthly_text', 'Monthly line', '+ {price} a month for hosting', '{price} is filled in.' );
		$this->text_control( 'no_monthly_text', 'Line with no hosting', 'No monthly hosting' );
		$this->text_control( 'row_platform', 'Line: platform', 'Platform setup' );
		$this->text_control( 'row_design', 'Line: bespoke design', 'Bespoke design, {pages} × {price}' );
		$this->text_control( 'row_dev', 'Line: development', 'Development, {pages} × {price}' );
		$this->text_control( 'button_text', 'Button text', 'Send my estimate' );
		$this->add_control(
			'button_link',
			array(
				'label'       => esc_html__( 'Button link (project calculator)', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::URL,
				'default'     => array( 'url' => '/quote-form/' ),
				'dynamic'     => array( 'active' => true ),
				'description' => esc_html__( 'The choices are added to the link as ?route=web-bespoke&pages=5 and so on, so the calculator can open with them.', 'foundation-elementor-plus' ),
			)
		);
		$this->add_control(
			'disclaimer',
			array(
				'label'   => esc_html__( 'Small print', 'foundation-elementor-plus' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 3,
				'default' => 'Prices exclude VAT. This is a planning estimate from our calculator. We confirm the final price in a written proposal after talking through your brief.',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_float',
			array( 'label' => esc_html__( 'Floating price pill', 'foundation-elementor-plus' ) )
		);
		$this->add_control(
			'float_show',
			array(
				'label'        => esc_html__( 'Show the floating price pill', 'foundation-elementor-plus' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => esc_html__( 'A small pill fixed to the bottom of the screen with the current estimate and a button back to the estimator. It hides while the estimator or any of the parts below are on screen.', 'foundation-elementor-plus' ),
			)
		);
		$this->text_control( 'float_text', 'Text after the price', 'for a {pages}-page {type} site', '{pages} is the number of pages, {type} is small or bespoke. Hidden on phones.' );
		$this->text_control( 'float_small_word', 'Word for {type}: small', 'small' );
		$this->text_control( 'float_bespoke_word', 'Word for {type}: bespoke', 'bespoke' );
		$this->text_control( 'float_button_text', 'Button text', 'See prices' );
		$this->add_control(
			'float_button_link',
			array(
				'label'   => esc_html__( 'Button link', 'foundation-elementor-plus' ),
				'type'    => Controls_Manager::URL,
				'default' => array( 'url' => '#pricing' ),
			)
		);
		$this->text_control( 'float_hide_on', 'Hide while these are on screen (CSS selectors)', '.foundation-inkfire-splash, .opt-cta-row, #start', 'The estimator itself always hides the pill. Separate selectors with commas.' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_layout',
			array( 'label' => esc_html__( 'Layout', 'foundation-elementor-plus' ) )
		);
		$this->add_control(
			'compact',
			array(
				'label'        => esc_html__( 'Compact (inside a stack card)', 'foundation-elementor-plus' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => esc_html__( 'Extras in two columns and their small notes hidden, as on the service pages.', 'foundation-elementor-plus' ),
			)
		);
		$this->end_controls_section();
	}

	private function text_control( $id, $label, $default, $description = '' ) {
		$args = array(
			'label'       => $label,
			'type'        => Controls_Manager::TEXT,
			'default'     => $default,
			'label_block' => true,
		);
		if ( '' !== $description ) {
			$args['description'] = $description;
		}
		$this->add_control( $id, $args );
	}

	/* ------------------------------------------------------------------
	 * Prices
	 * ------------------------------------------------------------------ */

	/**
	 * Price for a catalogue key, or the fallback.
	 *
	 * The catalogue may store a plain number or an array with the amount
	 * under a common name, so both are read.
	 */
	public static function price( $key, $fallback = null ) {
		static $catalog = null;
		if ( null === $catalog ) {
			$catalog = get_option( self::CATALOG_OPTION, array() );
			if ( is_string( $catalog ) ) {
				$decoded = json_decode( $catalog, true );
				$catalog = is_array( $decoded ) ? $decoded : array();
			}
			if ( ! is_array( $catalog ) ) {
				$catalog = array();
			}
			$catalog = apply_filters( 'foundation_elementor_plus/website_estimator/catalog', $catalog );
		}

		$key = (string) $key;
		if ( '' !== $key && isset( $catalog[ $key ] ) ) {
			$value = $catalog[ $key ];
			if ( is_array( $value ) ) {
				foreach ( array( 'price', 'amount', 'value', 'unit_price', 'cost' ) as $field ) {
					if ( isset( $value[ $field ] ) && is_numeric( $value[ $field ] ) ) {
						return (float) $value[ $field ];
					}
				}
			} elseif ( is_numeric( $value ) ) {
				return (float) $value;
			}
		}

		if ( null !== $fallback && '' !== $fallback && is_numeric( $fallback ) ) {
			return (float) $fallback;
		}

		return (float) ( self::FALLBACK[ $key ] ?? 0 );
	}

	private static function money( $amount ) {
		$amount = (float) $amount;
		$decimals = ( floor( $amount ) === $amount ) ? 0 : 2;
		return '£' . number_format( $amount, $decimals );
	}

	private static function fill( $template, array $values ) {
		return strtr( (string) $template, $values );
	}

	/* ------------------------------------------------------------------
	 * Render
	 * ------------------------------------------------------------------ */

	protected function render() {
		$s   = $this->get_settings_for_display();
		$uid = 'fwe-' . $this->get_id();

		$platform = self::price( 'web_platform_fee' );
		$small    = self::price( 'web_small_per_page' );
		$design   = self::price( 'web_bespoke_design_per_page' );
		$dev      = self::price( 'web_bespoke_development_per_page' );

		$min   = max( 1, (int) ( $s['pages_min'] ?? 1 ) );
		$max   = max( $min + 1, (int) ( $s['pages_max'] ?? 30 ) );
		$pages = min( $max, max( $min, (int) ( $s['pages_default'] ?? 5 ) ) );
		$type  = ( 'small' === ( $s['default_type'] ?? 'bespoke' ) ) ? 'small' : 'bespoke';

		$extras = array();
		foreach ( (array) ( $s['extras'] ?? array() ) as $i => $row ) {
			$label = trim( (string) ( $row['label'] ?? '' ) );
			if ( '' === $label ) {
				continue;
			}
			$extras[] = array(
				'id'    => $uid . '-x' . $i,
				'label' => $label,
				'note'  => trim( (string) ( $row['note'] ?? '' ) ),
				'row'   => trim( (string) ( $row['row_label'] ?? '' ) ) ?: $label,
				'price' => self::price( $row['price_key'] ?? '', $row['fallback_price'] ?? null ),
			);
		}

		$plans       = array();
		$plan_chosen = 0;
		$none_text   = trim( (string) ( $s['hosting_none'] ?? '' ) );
		if ( '' !== $none_text ) {
			$plans[] = array( 'label' => $none_text, 'price' => 0.0 );
		}
		foreach ( (array) ( $s['hosting_plans'] ?? array() ) as $row ) {
			$label = trim( (string) ( $row['label'] ?? '' ) );
			if ( '' === $label ) {
				continue;
			}
			$price   = self::price( $row['price_key'] ?? '', $row['fallback_price'] ?? null );
			$plans[] = array(
				'label' => self::fill( $s['hosting_option_text'] ?? '{name}: {price} a month', array( '{name}' => $label, '{price}' => self::money( $price ) ) ),
				'price' => $price,
			);
			if ( 'yes' === ( $row['is_default'] ?? '' ) ) {
				$plan_chosen = count( $plans ) - 1;
			}
		}

		// Server-side estimate for the default choices (shown without JavaScript).
		$rows = array( array( (string) $s['row_platform'], $platform ) );
		if ( 'bespoke' === $type ) {
			$rows[] = array( self::fill( $s['row_design'], array( '{pages}' => $pages, '{price}' => self::money( $design ) ) ), $pages * $design );
			$rows[] = array( self::fill( $s['row_dev'], array( '{pages}' => $pages, '{price}' => self::money( $dev ) ) ), $pages * $dev );
		} else {
			$rows[] = array( self::fill( $s['row_dev'], array( '{pages}' => $pages, '{price}' => self::money( $small ) ) ), $pages * $small );
		}
		$total   = array_sum( array_column( $rows, 1 ) );
		$monthly = $plans ? $plans[ $plan_chosen ]['price'] : 0;

		$link = $s['button_link'] ?? array();
		$href = ! empty( $link['url'] ) ? $link['url'] : '#';

		$config = array(
			'prices'  => array(
				'platform' => $platform,
				'small'    => $small,
				'design'   => $design,
				'dev'      => $dev,
			),
			'text'    => array(
				'platform'  => (string) $s['row_platform'],
				'design'    => (string) $s['row_design'],
				'dev'       => (string) $s['row_dev'],
				'monthly'   => (string) $s['monthly_text'],
				'noMonthly' => (string) $s['no_monthly_text'],
			),
			'extras'  => array_map(
				static function ( $x ) {
					return array( 'id' => $x['id'], 'row' => $x['row'], 'price' => $x['price'] );
				},
				$extras
			),
			'plans'   => array_column( $plans, 'price' ),
		);
		if ( 'yes' === ( $s['float_show'] ?? '' ) ) {
			$config['float'] = array(
				'text'    => (string) ( $s['float_text'] ?? '' ),
				'small'   => (string) ( $s['float_small_word'] ?? 'small' ),
				'bespoke' => (string) ( $s['float_bespoke_word'] ?? 'bespoke' ),
				'hideOn'  => (string) ( $s['float_hide_on'] ?? '' ),
			);
		}

		$per_page_small   = self::fill( $s['per_page_text'], array( '{platform}' => self::money( $platform ), '{per_page}' => self::money( $small ) ) );
		$per_page_bespoke = self::fill( $s['per_page_text'], array( '{platform}' => self::money( $platform ), '{per_page}' => self::money( $design + $dev ) ) );

		$classes = 'foundation-website-estimator' . ( 'yes' === ( $s['compact'] ?? 'yes' ) ? ' foundation-website-estimator--compact' : '' );
		?>
		<form class="<?php echo esc_attr( $classes ); ?>" data-foundation-website-estimator="<?php echo esc_attr( wp_json_encode( $config ) ); ?>"<?php echo '' !== trim( (string) $s['disclaimer'] ) ? ' aria-describedby="' . esc_attr( $uid ) . '-note"' : ''; ?> action="<?php echo esc_url( $href ); ?>" method="get">
			<div class="fwe-controls">
				<fieldset class="fwe-group">
					<legend class="fwe-label"><?php echo esc_html( $s['type_label'] ); ?></legend>
					<div class="fwe-segmented">
						<label><input type="radio" name="build" value="small" <?php checked( 'small', $type ); ?>><span><?php echo esc_html( $s['small_label'] ); ?><small><?php echo esc_html( $per_page_small ); ?></small></span></label>
						<label><input type="radio" name="build" value="bespoke" <?php checked( 'bespoke', $type ); ?>><span><?php echo esc_html( $s['bespoke_label'] ); ?><small><?php echo esc_html( $per_page_bespoke ); ?></small></span></label>
					</div>
				</fieldset>

				<div class="fwe-group">
					<label class="fwe-label" for="<?php echo esc_attr( $uid ); ?>-pages"><?php echo esc_html( $s['pages_label'] ); ?></label>
					<div class="fwe-range-row">
						<input type="range" id="<?php echo esc_attr( $uid ); ?>-pages" name="pages" min="<?php echo (int) $min; ?>" max="<?php echo (int) $max; ?>" value="<?php echo (int) $pages; ?>" aria-describedby="<?php echo esc_attr( $uid ); ?>-pages-help" style="--fill: <?php echo esc_attr( round( ( $pages - $min ) / ( $max - $min ) * 100, 2 ) ); ?>%">
						<output for="<?php echo esc_attr( $uid ); ?>-pages" data-fwe-pages-out><?php echo (int) $pages; ?></output>
					</div>
					<?php if ( '' !== trim( (string) $s['pages_help'] ) ) : ?>
						<p class="fwe-help" id="<?php echo esc_attr( $uid ); ?>-pages-help"><?php echo esc_html( $s['pages_help'] ); ?></p>
					<?php endif; ?>
				</div>

				<?php if ( $extras ) : ?>
					<fieldset class="fwe-group">
						<legend class="fwe-label"><?php echo esc_html( $s['extras_label'] ); ?></legend>
						<div class="fwe-check-list">
							<?php foreach ( $extras as $x ) : ?>
								<label class="fwe-check"><span class="fwe-lhs"><input type="checkbox" name="extras[]" value="<?php echo esc_attr( $x['id'] ); ?>" id="<?php echo esc_attr( $x['id'] ); ?>"><span><?php echo esc_html( $x['label'] ); ?><?php if ( '' !== $x['note'] ) : ?><small><?php echo esc_html( $x['note'] ); ?></small><?php endif; ?></span></span><span class="fwe-price">+<?php echo esc_html( self::money( $x['price'] ) ); ?></span></label>
							<?php endforeach; ?>
						</div>
					</fieldset>
				<?php endif; ?>

				<?php if ( $plans ) : ?>
					<div class="fwe-group">
						<label class="fwe-label" for="<?php echo esc_attr( $uid ); ?>-hosting"><?php echo esc_html( $s['hosting_label'] ); ?></label>
						<div class="fwe-select-wrap">
							<select id="<?php echo esc_attr( $uid ); ?>-hosting" name="hosting">
								<?php foreach ( $plans as $i => $p ) : ?>
									<option value="<?php echo (int) $i; ?>" <?php selected( $plan_chosen, $i ); ?>><?php echo esc_html( $p['label'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>
				<?php endif; ?>
			</div>

			<div class="fwe-result">
				<h3 class="fwe-result-title"><?php echo esc_html( $s['result_title'] ); ?></h3>
				<div aria-live="polite" aria-atomic="true">
					<span class="fwe-total" data-fwe-total><?php echo esc_html( self::money( $total ) ); ?></span>
					<p class="fwe-monthly" data-fwe-monthly><?php echo esc_html( $monthly > 0 ? self::fill( $s['monthly_text'], array( '{price}' => self::money( $monthly ) ) ) : $s['no_monthly_text'] ); ?></p>
				</div>
				<ul class="fwe-breakdown" data-fwe-breakdown>
					<?php foreach ( $rows as $r ) : ?>
						<li><span><?php echo esc_html( $r[0] ); ?></span><span><?php echo esc_html( self::money( $r[1] ) ); ?></span></li>
					<?php endforeach; ?>
				</ul>
				<a class="fwe-btn" href="<?php echo esc_url( $href ); ?>" data-fwe-send<?php echo ! empty( $link['is_external'] ) ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $s['button_text'] ); ?></a>
				<?php if ( '' !== trim( (string) $s['disclaimer'] ) ) : ?>
					<p class="fwe-note" id="<?php echo esc_attr( $uid ); ?>-note"><?php echo esc_html( $s['disclaimer'] ); ?></p>
				<?php endif; ?>
			</div>
		</form>
		<?php
		if ( 'yes' === ( $s['float_show'] ?? '' ) ) :
			$flink = $s['float_button_link'] ?? array();
			$fhref = ! empty( $flink['url'] ) ? $flink['url'] : '#';
			$ftext = self::fill( $s['float_text'] ?? '', array( '{pages}' => $pages, '{type}' => 'small' === $type ? ( $s['float_small_word'] ?? 'small' ) : ( $s['float_bespoke_word'] ?? 'bespoke' ) ) );
			?>
			<template data-fwe-float-template>
				<div class="fwe-float" data-fwe-float>
					<p class="fwe-float-text"><strong data-fwe-float-total><?php echo esc_html( self::money( $total ) ); ?></strong> <span class="fwe-float-long" data-fwe-float-long><?php echo esc_html( $ftext ); ?></span></p>
					<a class="fwe-float-btn" href="<?php echo esc_url( $fhref ); ?>"><?php echo esc_html( $s['float_button_text'] ?? 'See prices' ); ?></a>
				</div>
			</template>
			<?php
		endif;
	}
}
