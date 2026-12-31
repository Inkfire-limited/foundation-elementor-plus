<?php

namespace FoundationElementorPlus\Widgets;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Mini Calculator: the small price calculator used on most service pages
 * (care plans, hours a month, number of items, one-off or monthly).
 *
 * Built from one list of rows, so the team can change every label, note and
 * price in Elementor. Row types:
 *  - Choice (pick one, priced), Tick box (priced extra), Number (stepper x price),
 *  - How often (one-off or every month, used by Number rows set to "How often"),
 *  - Hourly rate + Hours (pick a rate and a number of hours: rate x hours).
 * A row with a group title starts a new group; rows after it with no title
 * join that group.
 *
 * Prices come from the project calculator catalogue (option
 * `foundation_pricing_catalog`) when a key is given, else the typed price.
 *
 * Works without JavaScript: the server renders the default choices and the
 * total. The script recalculates on every change and announces the total.
 */
class Mini_Calculator_Widget extends Widget_Base {

	private const TYPES = array( 'option', 'check', 'count', 'freq', 'rate', 'hours' );

	public function get_name() {
		return 'foundation-mini-calculator';
	}

	public function get_title() {
		return esc_html__( 'Foundation Mini Calculator', 'foundation-elementor-plus' );
	}

	public function get_icon() {
		return 'eicon-number-field';
	}

	public function get_categories() {
		return array( \FoundationElementorPlus\Plugin::CATEGORY_SLUG );
	}

	public function get_keywords() {
		return array( 'foundation', 'calculator', 'price', 'pricing', 'estimate', 'quote', 'plan' );
	}

	public function get_style_depends(): array {
		// The website estimator stylesheet holds the shared floating price pill.
		return array( 'foundation-elementor-plus-website-estimator', 'foundation-elementor-plus-mini-calculator' );
	}

	public function get_script_depends(): array {
		return array( 'foundation-elementor-plus-mini-calculator' );
	}

	/* ------------------------------------------------------------------
	 * Controls
	 * ------------------------------------------------------------------ */

	protected function register_controls() {
		$this->start_controls_section( 'section_rows', array( 'label' => esc_html__( 'Choices', 'foundation-elementor-plus' ) ) );

		$r = new Repeater();
		$r->add_control(
			'type',
			array(
				'label'   => esc_html__( 'Row type', 'foundation-elementor-plus' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'option',
				'options' => array(
					'option' => esc_html__( 'Choice (pick one)', 'foundation-elementor-plus' ),
					'check'  => esc_html__( 'Tick box (extra)', 'foundation-elementor-plus' ),
					'count'  => esc_html__( 'Number (stepper)', 'foundation-elementor-plus' ),
					'freq'   => esc_html__( 'How often (one-off / monthly)', 'foundation-elementor-plus' ),
					'rate'   => esc_html__( 'Hourly rate (pick one)', 'foundation-elementor-plus' ),
					'hours'  => esc_html__( 'Hours (pick one)', 'foundation-elementor-plus' ),
				),
			)
		);
		$r->add_control(
			'group',
			array(
				'label'       => esc_html__( 'Group title', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'description' => esc_html__( 'Fill in on the first row of a group, such as "Choose a care plan". Leave empty to join the group above.', 'foundation-elementor-plus' ),
			)
		);
		$r->add_control( 'label', array( 'label' => esc_html__( 'Label', 'foundation-elementor-plus' ), 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$r->add_control(
			'note',
			array(
				'label'       => esc_html__( 'Small note', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'condition'   => array( 'type' => array( 'option', 'check', 'count', 'rate' ) ),
			)
		);
		$r->add_control(
			'price_key',
			array(
				'label'       => esc_html__( 'Calculator price key', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::TEXT,
				'description' => esc_html__( 'Optional key from the project calculator catalogue, such as web_host_plugins. Used before the price below.', 'foundation-elementor-plus' ),
				'condition'   => array( 'type' => array( 'option', 'check', 'count', 'rate' ) ),
			)
		);
		$r->add_control(
			'price',
			array(
				'label'       => esc_html__( 'Price (GBP, no VAT)', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'step'        => 0.01,
				'description' => esc_html__( 'For a number row, the price of one. For an hourly rate, the price of one hour.', 'foundation-elementor-plus' ),
				'condition'   => array( 'type' => array( 'option', 'check', 'count', 'rate' ) ),
			)
		);
		$r->add_control(
			'per',
			array(
				'label'     => esc_html__( 'Charged', 'foundation-elementor-plus' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'once',
				'options'   => array(
					'once'  => esc_html__( 'One-off', 'foundation-elementor-plus' ),
					'month' => esc_html__( 'Every month', 'foundation-elementor-plus' ),
					'freq'  => esc_html__( 'As chosen in "How often"', 'foundation-elementor-plus' ),
				),
				'condition' => array( 'type' => array( 'option', 'check', 'count', 'hours' ) ),
			)
		);
		$r->add_control(
			'hours',
			array(
				'label'     => esc_html__( 'Hours', 'foundation-elementor-plus' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'default'   => 10,
				'condition' => array( 'type' => 'hours' ),
			)
		);
		$r->add_control(
			'freq_value',
			array(
				'label'     => esc_html__( 'Means', 'foundation-elementor-plus' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'once',
				'options'   => array(
					'once'  => esc_html__( 'One-off', 'foundation-elementor-plus' ),
					'month' => esc_html__( 'Every month', 'foundation-elementor-plus' ),
				),
				'condition' => array( 'type' => 'freq' ),
			)
		);
		$r->add_control( 'min', array( 'label' => esc_html__( 'Fewest', 'foundation-elementor-plus' ), 'type' => Controls_Manager::NUMBER, 'default' => 0, 'condition' => array( 'type' => 'count' ) ) );
		$r->add_control( 'max', array( 'label' => esc_html__( 'Most', 'foundation-elementor-plus' ), 'type' => Controls_Manager::NUMBER, 'default' => 40, 'condition' => array( 'type' => 'count' ) ) );
		$r->add_control( 'value', array( 'label' => esc_html__( 'Number at first', 'foundation-elementor-plus' ), 'type' => Controls_Manager::NUMBER, 'default' => 1, 'condition' => array( 'type' => 'count' ) ) );
		$r->add_control(
			'checked',
			array(
				'label'        => esc_html__( 'Selected at first', 'foundation-elementor-plus' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => array( 'type!' => 'count' ),
			)
		);
		$r->add_control(
			'price_text',
			array(
				'label'       => esc_html__( 'Price text on the right', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::TEXT,
				'description' => esc_html__( 'Leave empty to write it from the price, such as £45/mo or +£750.', 'foundation-elementor-plus' ),
				'condition'   => array( 'type' => array( 'option', 'check', 'rate' ) ),
			)
		);

		$this->add_control(
			'rows',
			array(
				'label'       => esc_html__( 'Rows', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'title_field' => '{{{ type }}}: {{{ label }}}',
				'default'     => array(
					array( 'type' => 'option', 'group' => 'Choose a care plan', 'label' => 'Hosting only', 'note' => 'Secure WordPress hosting', 'price_key' => 'web_host_only', 'price' => 30, 'per' => 'month' ),
					array( 'type' => 'option', 'label' => 'Hosting + plugin updates', 'note' => 'We keep plugins up to date', 'price_key' => 'web_host_plugins', 'price' => 45, 'per' => 'month', 'checked' => 'yes' ),
					array( 'type' => 'option', 'label' => 'Hosting + 1 hour editing', 'note' => 'Plus an hour of changes each month', 'price_key' => 'web_host_edit_1', 'price' => 95, 'per' => 'month' ),
					array( 'type' => 'option', 'label' => 'Hosting + 4 hours editing', 'note' => 'Plus four hours of changes each month', 'price_key' => 'web_host_edit_4', 'price' => 245, 'per' => 'month' ),
				),
			)
		);
		$this->add_control(
			'note',
			array(
				'label' => esc_html__( 'Note under the choices', 'foundation-elementor-plus' ),
				'type'  => Controls_Manager::TEXTAREA,
				'rows'  => 2,
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_result', array( 'label' => esc_html__( 'Estimate card', 'foundation-elementor-plus' ) ) );
		$this->text_control( 'service_name', 'Service name', 'Maintenance, Hosting & Performance', 'Sent with the choices, and shown in the floating pill.' );
		$this->text_control( 'route', 'Calculator route', 'web-hosting', 'The project calculator route, such as web-hosting or business-support.' );
		$this->add_control(
			'from',
			array(
				'label'        => esc_html__( 'Show "From" before the total', 'foundation-elementor-plus' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$this->text_control( 'kicker', 'Small title', 'Your planning estimate' );
		$this->text_control( 'from_word', 'Word for "From"', 'From' );
		$this->text_control( 'month_suffix', 'After a monthly total', 'a month' );
		$this->text_control( 'one_off_text', 'Line under a one-off total', 'One-off' );
		$this->text_control( 'monthly_only_text', 'Line under a monthly total', 'Every month, + VAT' );
		$this->text_control( 'plus_monthly_text', 'Line when there are both', '+ {price} a month', '{price} is filled in.' );
		$this->text_control( 'button_text', 'Button text', 'Send this to the calculator' );
		$this->add_control(
			'button_link',
			array(
				'label'       => esc_html__( 'Button link (project calculator)', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::URL,
				'default'     => array( 'url' => '/quote-form/' ),
				'dynamic'     => array( 'active' => true ),
				'description' => esc_html__( 'The route, service and totals are added to the link, so the calculator can open with them.', 'foundation-elementor-plus' ),
			)
		);
		$this->add_control(
			'disclaimer',
			array(
				'label'   => esc_html__( 'Small print', 'foundation-elementor-plus' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 2,
				'default' => 'Prices exclude VAT, from our project calculator. We confirm the price in a written proposal.',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_look', array( 'label' => esc_html__( 'Colours', 'foundation-elementor-plus' ) ) );
		$this->add_control(
			'accent',
			array(
				'label'   => esc_html__( 'Service colour', 'foundation-elementor-plus' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'web',
				'options' => array(
					'web'      => esc_html__( 'Web (green)', 'foundation-elementor-plus' ),
					'tech'     => esc_html__( 'Tech (green and navy)', 'foundation-elementor-plus' ),
					'creative' => esc_html__( 'Creative (orange)', 'foundation-elementor-plus' ),
					'business' => esc_html__( 'Business (red)', 'foundation-elementor-plus' ),
				),
			)
		);
		$this->add_control(
			'card',
			array(
				'label'   => esc_html__( 'Estimate card colour', 'foundation-elementor-plus' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'sea',
				'options' => array(
					'sea'   => esc_html__( 'Deep sea green', 'foundation-elementor-plus' ),
					'night' => esc_html__( 'Night', 'foundation-elementor-plus' ),
					'amber' => esc_html__( 'Amber', 'foundation-elementor-plus' ),
					'pink'  => esc_html__( 'Pink', 'foundation-elementor-plus' ),
				),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_float', array( 'label' => esc_html__( 'Floating price pill', 'foundation-elementor-plus' ) ) );
		$this->add_control(
			'float_show',
			array(
				'label'        => esc_html__( 'Show the floating price pill', 'foundation-elementor-plus' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => esc_html__( 'A small pill fixed to the bottom of the screen with the current estimate and a button back to the calculator. It hides while the calculator or any of the parts below are on screen.', 'foundation-elementor-plus' ),
			)
		);
		$this->add_control(
			'float_show_total',
			array(
				'label'        => esc_html__( 'Show the price in the pill', 'foundation-elementor-plus' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => esc_html__( 'Turn off on hub pages: the pill then shows only the text below, in bold, and a button (for example "Web & Accessibility" and "Find your service").', 'foundation-elementor-plus' ),
				'condition'    => array( 'float_show' => 'yes' ),
			)
		);
		$this->text_control( 'float_text', 'Text after the price', '{service}', '{service} is the service name. Hidden on phones when the price is shown.' );
		$this->text_control( 'float_button_text', 'Button text', 'See prices' );
		$this->add_control(
			'float_button_link',
			array(
				'label'   => esc_html__( 'Button link', 'foundation-elementor-plus' ),
				'type'    => Controls_Manager::URL,
				'default' => array( 'url' => '#pricing' ),
			)
		);
		$this->text_control( 'float_hide_on', 'Hide while these are on screen (CSS selectors)', '.foundation-inkfire-splash, .opt-cta-row, #start, .elementor-location-footer', 'The calculator itself always hides the pill. Separate selectors with commas.' );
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
	 * Helpers
	 * ------------------------------------------------------------------ */

	private static function money( $amount ) {
		$amount   = (float) $amount;
		$decimals = ( floor( $amount ) === $amount ) ? 0 : 2;
		return '£' . number_format( $amount, $decimals );
	}

	/**
	 * Rows grouped for output: each group has a kind (radio, check, count, seg)
	 * and its rows. A new group starts at a title, or when the kind changes.
	 */
	private static function groups( array $rows, $uid ) {
		$groups = array();
		$cur    = null;
		foreach ( $rows as $i => $row ) {
			$type = in_array( $row['type'] ?? '', self::TYPES, true ) ? $row['type'] : 'option';
			$kind = array(
				'option' => 'radio',
				'rate'   => 'rate',
				'check'  => 'check',
				'count'  => 'count',
				'freq'   => 'freq',
				'hours'  => 'hours',
			)[ $type ];
			$title = trim( (string) ( $row['group'] ?? '' ) );
			if ( null === $cur || '' !== $title || $cur['kind'] !== $kind || 'count' === $kind ) {
				if ( null !== $cur ) {
					$groups[] = $cur;
				}
				$cur = array(
					'kind'  => $kind,
					'title' => $title,
					'name'  => $uid . '-g' . count( $groups ),
					'rows'  => array(),
				);
			}
			$row['type']   = $type;
			$row['index']  = $i;
			$cur['rows'][] = $row;
		}
		if ( null !== $cur ) {
			$groups[] = $cur;
		}
		// A pick-one group with nothing selected starts on its first row.
		foreach ( $groups as &$g ) {
			if ( in_array( $g['kind'], array( 'radio', 'rate', 'freq', 'hours' ), true ) && $g['rows'] ) {
				$any = false;
				foreach ( $g['rows'] as $row ) {
					$any = $any || 'yes' === ( $row['checked'] ?? '' );
				}
				if ( ! $any ) {
					$g['rows'][0]['checked'] = 'yes';
				}
			}
		}
		return $groups;
	}

	/* ------------------------------------------------------------------
	 * Render
	 * ------------------------------------------------------------------ */

	protected function render() {
		$s    = $this->get_settings_for_display();
		$uid  = 'fmc-' . $this->get_id();
		$rows = array();
		foreach ( (array) ( $s['rows'] ?? array() ) as $row ) {
			if ( '' === trim( (string) ( $row['label'] ?? '' ) ) ) {
				continue;
			}
			$row['amount'] = in_array( $row['type'] ?? '', array( 'freq', 'hours' ), true ) ? 0.0 : Website_Estimator_Widget::price( $row['price_key'] ?? '', $row['price'] ?? 0 );
			$rows[]        = $row;
		}
		$groups = self::groups( $rows, $uid );

		// Server-side total for the default choices (same rules as the script).
		$freq = 'once';
		foreach ( $groups as $g ) {
			if ( 'freq' === $g['kind'] ) {
				foreach ( $g['rows'] as $row ) {
					if ( 'yes' === ( $row['checked'] ?? '' ) ) {
						$freq = 'month' === ( $row['freq_value'] ?? 'once' ) ? 'month' : 'once';
					}
				}
			}
		}
		$once  = 0.0;
		$month = 0.0;
		$lines = array();
		$add   = static function ( $label, $amount, $per ) use ( &$once, &$month, &$lines ) {
			if ( ! $amount ) {
				return;
			}
			if ( 'month' === $per ) {
				$month += $amount;
			} else {
				$once += $amount;
			}
			$lines[] = array( $label, $amount, $per );
		};
		$rate = null;
		$hrs  = null;
		foreach ( $groups as $g ) {
			foreach ( $g['rows'] as $row ) {
				$per = (string) ( $row['per'] ?? 'once' );
				if ( 'freq' === $per ) {
					$per = $freq;
				}
				$on = 'yes' === ( $row['checked'] ?? '' );
				if ( ( 'radio' === $g['kind'] || 'check' === $g['kind'] ) && $on ) {
					$add( $row['label'], $row['amount'], $per );
				} elseif ( 'count' === $g['kind'] ) {
					$n = self::count_value( $row );
					if ( $n ) {
						$add( $row['label'] . ', ' . $n . ' × ' . self::money( $row['amount'] ), $n * $row['amount'], $per );
					}
				} elseif ( 'rate' === $g['kind'] && $on ) {
					$rate = $row;
				} elseif ( 'hours' === $g['kind'] && $on ) {
					$hrs = $row;
				}
			}
		}
		if ( $rate && $hrs ) {
			$h = max( 1, (int) ( $hrs['hours'] ?? 1 ) );
			$add( $rate['label'] . ', ' . $h . ' hours × ' . self::money( $rate['amount'] ), $rate['amount'] * $h, 'freq' === ( $hrs['per'] ?? 'month' ) ? $freq : (string) ( $hrs['per'] ?? 'month' ) );
		}

		$is_from = 'yes' === ( $s['from'] ?? '' );
		$text    = array(
			'from'        => (string) ( $s['from_word'] ?? 'From' ),
			'monthSuffix' => (string) ( $s['month_suffix'] ?? 'a month' ),
			'oneOff'      => (string) ( $s['one_off_text'] ?? 'One-off' ),
			'monthOnly'   => (string) ( $s['monthly_only_text'] ?? '' ),
			'plusMonthly' => (string) ( $s['plus_monthly_text'] ?? '+ {price} a month' ),
		);
		$total_text = self::total_text( $once, $month, $is_from, $text );
		$sub_text   = self::sub_text( $once, $month, $text );

		$link = $s['button_link'] ?? array();
		$href = ! empty( $link['url'] ) ? $link['url'] : '#';

		$config = array(
			'from'    => $is_from,
			'route'   => (string) ( $s['route'] ?? '' ),
			'service' => (string) ( $s['service_name'] ?? '' ),
			'text'    => $text,
		);
		if ( 'yes' === ( $s['float_show'] ?? '' ) ) {
			$config['float'] = array( 'hideOn' => (string) ( $s['float_hide_on'] ?? '' ) );
		}

		$accent  = in_array( $s['accent'] ?? 'web', array( 'web', 'tech', 'creative', 'business' ), true ) ? $s['accent'] : 'web';
		$card    = in_array( $s['card'] ?? 'sea', array( 'sea', 'night', 'amber', 'pink' ), true ) ? $s['card'] : 'sea';
		$note    = trim( (string) ( $s['note'] ?? '' ) );
		$small   = trim( (string) ( $s['disclaimer'] ?? '' ) );
		$classes = 'foundation-mini-calc fmc--' . $accent;
		?>
		<form class="<?php echo esc_attr( $classes ); ?>" data-foundation-mini-calc="<?php echo esc_attr( wp_json_encode( $config ) ); ?>"<?php echo '' !== $small ? ' aria-describedby="' . esc_attr( $uid ) . '-note"' : ''; ?> action="<?php echo esc_url( $href ); ?>" method="get">
			<div class="fmc-controls">
				<?php foreach ( $groups as $g ) : ?>
					<?php $this->render_group( $g, $uid ); ?>
				<?php endforeach; ?>
				<?php if ( '' !== $note ) : ?>
					<p class="fmc-note"><?php echo esc_html( $note ); ?></p>
				<?php endif; ?>
			</div>
			<div class="fmc-result fmc-result--<?php echo esc_attr( $card ); ?>">
				<p class="fmc-kicker"><?php echo esc_html( $s['kicker'] ?? '' ); ?></p>
				<div aria-live="polite" aria-atomic="true">
					<span class="fmc-total" data-fmc-total><?php echo esc_html( $total_text ); ?></span>
					<span class="fmc-monthly" data-fmc-monthly><?php echo esc_html( $sub_text ); ?></span>
				</div>
				<ul class="fmc-lines" data-fmc-lines>
					<?php foreach ( $lines as $l ) : ?>
						<li><span><?php echo esc_html( $l[0] ); ?></span><span><?php echo esc_html( self::money( $l[1] ) . ( 'month' === $l[2] ? '/mo' : '' ) ); ?></span></li>
					<?php endforeach; ?>
				</ul>
				<a class="fmc-btn" href="<?php echo esc_url( $href ); ?>" data-fmc-send<?php echo ! empty( $link['is_external'] ) ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $s['button_text'] ?? '' ); ?></a>
				<?php if ( '' !== $small ) : ?>
					<p class="fmc-small" id="<?php echo esc_attr( $uid ); ?>-note"><?php echo esc_html( $small ); ?></p>
				<?php endif; ?>
			</div>
		</form>
		<?php
		if ( 'yes' === ( $s['float_show'] ?? '' ) ) :
			$flink = $s['float_button_link'] ?? array();
			$fhref = ! empty( $flink['url'] ) ? $flink['url'] : '#';
			$ftext = strtr( (string) ( $s['float_text'] ?? '' ), array( '{service}' => (string) ( $s['service_name'] ?? '' ) ) );
			?>
			<template data-fwe-float-template>
				<div class="fwe-float" data-fwe-float>
					<?php if ( 'no' === ( $s['float_show_total'] ?? 'yes' ) || '' === ( $s['float_show_total'] ?? 'yes' ) ) : ?>
						<p class="fwe-float-text"><strong><?php echo esc_html( $ftext ); ?></strong></p>
					<?php else : ?>
						<p class="fwe-float-text"><strong data-fwe-float-total><?php echo esc_html( $total_text ); ?></strong> <span class="fwe-float-long"><?php echo esc_html( $ftext ); ?></span></p>
					<?php endif; ?>
					<a class="fwe-float-btn" href="<?php echo esc_url( $fhref ); ?>"><?php echo esc_html( $s['float_button_text'] ?? 'See prices' ); ?></a>
				</div>
			</template>
			<?php
		endif;
	}

	private static function count_value( array $row ) {
		$lo = (int) ( $row['min'] ?? 0 );
		$hi = max( $lo, (int) ( $row['max'] ?? 40 ) );
		return min( $hi, max( $lo, (int) ( $row['value'] ?? $lo ) ) );
	}

	private static function total_text( $once, $month, $is_from, array $text ) {
		$headline = ( $once || ! $month ) ? $once : $month;
		$out      = self::money( $headline );
		if ( ! ( $once || ! $month ) ) {
			$out .= ' ' . $text['monthSuffix'];
		}
		return ( $is_from ? $text['from'] . ' ' : '' ) . $out;
	}

	private static function sub_text( $once, $month, array $text ) {
		if ( $once && $month ) {
			return strtr( $text['plusMonthly'], array( '{price}' => self::money( $month ) ) );
		}
		if ( $once ) {
			return $text['oneOff'];
		}
		return $month ? $text['monthOnly'] : '';
	}

	private function render_group( array $g, $uid ) {
		$kind = $g['kind'];
		if ( 'count' === $kind ) {
			$row = $g['rows'][0];
			$id  = $uid . '-r' . $row['index'];
			$n   = self::count_value( $row );
			$per = (string) ( $row['per'] ?? 'once' );
			?>
			<div class="fmc-group fmc-count">
				<?php if ( '' !== $g['title'] ) : ?>
					<p class="fmc-label"><?php echo esc_html( $g['title'] ); ?></p>
				<?php endif; ?>
				<div class="fmc-count-row">
					<label class="fmc-count-label" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $row['label'] ); ?><?php if ( '' !== trim( (string) ( $row['note'] ?? '' ) ) ) : ?><small><?php echo esc_html( $row['note'] ); ?></small><?php endif; ?></label>
					<div class="fmc-stepper">
						<button type="button" data-fmc-step="-1" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: row label */ __( 'Fewer: %s', 'foundation-elementor-plus' ), $row['label'] ) ); ?>">−</button>
						<input type="number" id="<?php echo esc_attr( $id ); ?>" inputmode="numeric" min="<?php echo (int) ( $row['min'] ?? 0 ); ?>" max="<?php echo (int) ( $row['max'] ?? 40 ); ?>" step="1" value="<?php echo (int) $n; ?>" data-price="<?php echo esc_attr( $row['amount'] ); ?>" data-per="<?php echo esc_attr( $per ); ?>" data-label="<?php echo esc_attr( $row['label'] ); ?>">
						<button type="button" data-fmc-step="1" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: row label */ __( 'More: %s', 'foundation-elementor-plus' ), $row['label'] ) ); ?>">+</button>
					</div>
				</div>
			</div>
			<?php
			return;
		}
		$seg = in_array( $kind, array( 'freq', 'hours' ), true );
		?>
		<fieldset class="fmc-group">
			<?php if ( '' !== $g['title'] ) : ?>
				<legend class="fmc-label"><?php echo esc_html( $g['title'] ); ?></legend>
			<?php endif; ?>
			<div class="<?php echo $seg ? 'fmc-seg' : 'fmc-opts'; ?>">
				<?php
				foreach ( $g['rows'] as $row ) :
					$on   = 'yes' === ( $row['checked'] ?? '' );
					$per  = (string) ( $row['per'] ?? 'once' );
					$note = trim( (string) ( $row['note'] ?? '' ) );
					if ( $seg ) :
						$attrs = 'freq' === $kind
							? ' value="' . esc_attr( 'month' === ( $row['freq_value'] ?? 'once' ) ? 'month' : 'once' ) . '" data-freq'
							: ' value="' . (int) ( $row['hours'] ?? 1 ) . '" data-hours="' . (int) ( $row['hours'] ?? 1 ) . '" data-per="' . esc_attr( $per ) . '"';
						?>
						<label class="fmc-seg-opt"><input type="radio" name="<?php echo esc_attr( $g['name'] ); ?>"<?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?><?php checked( $on ); ?>><span><?php echo esc_html( $row['label'] ); ?></span></label>
						<?php
					else :
						$check = 'check' === $kind;
						$ptext = trim( (string) ( $row['price_text'] ?? '' ) );
						if ( '' === $ptext ) {
							$ptext = 'rate' === $kind ? self::money( $row['amount'] ) . '/hr' : ( $check ? '+' : '' ) . self::money( $row['amount'] ) . ( 'month' === $per ? '/mo' : '' );
						}
						$data = 'rate' === $kind
							? ' value="' . esc_attr( $row['amount'] ) . '" data-rate="' . esc_attr( $row['amount'] ) . '"'
							: ' value="' . esc_attr( $row['amount'] ) . '" data-price="' . esc_attr( $row['amount'] ) . '" data-per="' . esc_attr( $per ) . '"';
						?>
						<label class="fmc-opt<?php echo $check ? ' fmc-opt--check' : ''; ?>"><input type="<?php echo $check ? 'checkbox' : 'radio'; ?>" name="<?php echo esc_attr( $check ? $g['name'] . '-' . $row['index'] : $g['name'] ); ?>"<?php echo $data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?> data-label="<?php echo esc_attr( $row['label'] ); ?>"<?php checked( $on ); ?>><span><?php echo esc_html( $row['label'] ); ?><?php if ( '' !== $note ) : ?><small><?php echo esc_html( $note ); ?></small><?php endif; ?></span><b><?php echo esc_html( $ptext ); ?></b></label>
						<?php
					endif;
				endforeach;
				?>
			</div>
		</fieldset>
		<?php
	}
}
