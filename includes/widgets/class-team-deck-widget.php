<?php

namespace FoundationElementorPlus\Widgets;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use Elementor\Widget_Base;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Team Deck: an intro column with person chips and a shuffle button, next to
 * an animated stack of team cards. Cards can pull name, role and portrait from
 * the ink_team_member post type, or be filled in by hand.
 */
class Team_Deck_Widget extends Widget_Base {
	private const TEAM_POST_TYPE = 'ink_team_member';

	public function get_name() {
		return 'foundation-team-deck';
	}

	public function get_title() {
		return esc_html__( 'Foundation Team Deck', 'foundation-elementor-plus' );
	}

	public function get_icon() {
		return 'eicon-gallery-justified';
	}

	public function get_categories() {
		return array( \FoundationElementorPlus\Plugin::CATEGORY_SLUG );
	}

	public function get_keywords() {
		return array( 'foundation', 'team', 'deck', 'cards', 'people', 'shuffle' );
	}

	public function get_style_depends(): array {
		return array( 'foundation-elementor-plus-team-deck' );
	}

	public function get_script_depends(): array {
		return array( 'foundation-elementor-plus-team-deck' );
	}

	protected function register_controls() {
		$this->register_intro_controls();
		$this->register_card_controls();
		$this->register_motion_controls();
		$this->register_style_controls();
	}

	private function register_intro_controls() {
		$this->start_controls_section(
			'section_intro',
			array(
				'label' => esc_html__( 'Intro', 'foundation-elementor-plus' ),
			)
		);

		$this->add_control(
			'eyebrow',
			array(
				'label'       => esc_html__( 'Eyebrow', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'A different way of working',
				'label_block' => true,
			)
		);

		$this->add_control(
			'heading',
			array(
				'label'       => esc_html__( 'Heading', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 2,
				'default'     => 'People-first, <span class="foundation-team-deck__grad">in practice.</span>',
				'description' => esc_html__( 'HTML allowed. Wrap words in <span class="foundation-team-deck__grad"> for the gradient.', 'foundation-elementor-plus' ),
			)
		);

		$this->add_control(
			'heading_tag',
			array(
				'label'   => esc_html__( 'Heading Tag', 'foundation-elementor-plus' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h2',
				'options' => array(
					'h2' => 'H2',
					'h3' => 'H3',
				),
			)
		);

		$this->add_control(
			'lede',
			array(
				'label'   => esc_html__( 'Intro Text', 'foundation-elementor-plus' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 5,
				'description' => esc_html__( 'Leave an empty line between paragraphs.', 'foundation-elementor-plus' ),
				'default' => 'Inkfire is disabled-led. Our lived experience shapes how we communicate, plan and solve problems, alongside the specialist skills we bring to your project. Clear explanations, realistic priorities and room for different access needs are part of the work, not extras.',
			)
		);

		$this->add_control(
			'picker_label',
			array(
				'label'       => esc_html__( 'Chips Group Label (screen readers)', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'Choose a team member',
				'label_block' => true,
			)
		);

		$this->add_control(
			'shuffle_text',
			array(
				'label'       => esc_html__( 'Shuffle Button Text', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'Shuffle to the next person',
				'label_block' => true,
			)
		);

		$this->add_control(
			'link_text',
			array(
				'label'       => esc_html__( 'Link Text', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'Meet the whole team',
				'label_block' => true,
			)
		);

		$this->add_control(
			'link_url',
			array(
				'label'   => esc_html__( 'Link URL', 'foundation-elementor-plus' ),
				'type'    => Controls_Manager::URL,
				'default' => array( 'url' => '/about-us/meet-the-team/' ),
				'dynamic' => array( 'active' => true ),
			)
		);

		$this->end_controls_section();
	}

	private function register_card_controls() {
		$this->start_controls_section(
			'section_cards',
			array(
				'label' => esc_html__( 'Cards', 'foundation-elementor-plus' ),
			)
		);

		$this->add_control(
			'cards_notice',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Pick a team member to use their published name, role and portrait. Fields filled in below override them. Without a team member, fill in name, role and photo by hand.', 'foundation-elementor-plus' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'member_id',
			array(
				'label'   => esc_html__( 'Team Member', 'foundation-elementor-plus' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => $this->get_member_options(),
			)
		);

		$repeater->add_control(
			'name',
			array(
				'label'       => esc_html__( 'Name', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
			)
		);

		$repeater->add_control(
			'short_name',
			array(
				'label'       => esc_html__( 'Chip Name', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::TEXT,
				'description' => esc_html__( 'Shown on the chip. Leave blank for the first name.', 'foundation-elementor-plus' ),
			)
		);

		$repeater->add_control(
			'role',
			array(
				'label'       => esc_html__( 'Role', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
			)
		);

		$repeater->add_control(
			'photo',
			array(
				'label' => esc_html__( 'Photo', 'foundation-elementor-plus' ),
				'type'  => Controls_Manager::MEDIA,
			)
		);

		$repeater->add_control(
			'photo_position',
			array(
				'label'       => esc_html__( 'Photo Focus', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '50% 30%',
				'description' => esc_html__( 'CSS object-position, e.g. 50% 28%.', 'foundation-elementor-plus' ),
			)
		);

		$repeater->add_control(
			'blurb',
			array(
				'label'       => esc_html__( 'Short Bio', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 4,
				'description' => esc_html__( 'HTML allowed (links).', 'foundation-elementor-plus' ),
			)
		);

		$repeater->add_control(
			'sticker',
			array(
				'label'       => esc_html__( 'Sticker', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'description' => esc_html__( 'Optional short label on the photo.', 'foundation-elementor-plus' ),
			)
		);

		$repeater->add_control(
			'skin',
			array(
				'label'   => esc_html__( 'Card Colour', 'foundation-elementor-plus' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'sea',
				'options' => array(
					'sea'   => esc_html__( 'Sea green', 'foundation-elementor-plus' ),
					'night' => esc_html__( 'Night', 'foundation-elementor-plus' ),
					'pink'  => esc_html__( 'Pink', 'foundation-elementor-plus' ),
					'amber' => esc_html__( 'Amber', 'foundation-elementor-plus' ),
				),
			)
		);

		$this->add_control(
			'cards',
			array(
				'label'       => esc_html__( 'Cards', 'foundation-elementor-plus' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ name || short_name || "Card" }}}',
				'default'     => array(
					array(
						'name'           => 'Sonny Hawkins',
						'role'           => 'Lead full-stack developer',
						'photo_position' => '50% 28%',
						'blurb'          => 'Started in graphic design, qualified as an IT systems engineer, then moved into custom WordPress and plugin development.',
						'sticker'        => '15+ years building websites',
						'skin'           => 'sea',
					),
					array(
						'name'           => 'Adriana Camarotto',
						'role'           => 'Front-end developer',
						'photo_position' => '50% 22%',
						'blurb'          => 'Three years of commercial front-end work across UK web and agency projects, from React and Next.js to headless WordPress.',
						'sticker'        => 'Clean code fan',
						'skin'           => 'night',
					),
					array(
						'name'           => 'Imali Chislett',
						'role'           => 'Co-founder, design & brand',
						'photo_position' => '30% 35%',
						'blurb'          => 'Former marketing manager and agency graphic designer. Her own site, <a href="https://maliandme.co.uk/" rel="noopener">Mali &amp; Me</a>, is one of our builds.',
						'sticker'        => 'Anything pink',
						'skin'           => 'pink',
					),
					array(
						'name'           => 'Erin Stubbs',
						'role'           => 'Graphic design & illustration',
						'photo_position' => '50% 30%',
						'blurb'          => 'Branding, illustration, marketing materials and social content. Also runs her own branding studio.',
						'sticker'        => 'A little magic',
						'skin'           => 'amber',
					),
				),
			)
		);

		$this->end_controls_section();
	}

	private function register_motion_controls() {
		$this->start_controls_section(
			'section_motion',
			array(
				'label' => esc_html__( 'Motion', 'foundation-elementor-plus' ),
			)
		);

		$this->add_control(
			'auto_shuffle',
			array(
				'label'        => esc_html__( 'Auto Shuffle', 'foundation-elementor-plus' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => esc_html__( 'Moves to the next card while the deck is on screen. Stops on hover, focus, after any click, and with reduced motion. A pause button is added for accessibility.', 'foundation-elementor-plus' ),
			)
		);

		$this->add_control(
			'shuffle_interval',
			array(
				'label'     => esc_html__( 'Seconds Between Cards', 'foundation-elementor-plus' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 6,
				'min'       => 4,
				'max'       => 30,
				'condition' => array( 'auto_shuffle' => 'yes' ),
			)
		);

		$this->add_control(
			'pause_text',
			array(
				'label'     => esc_html__( 'Pause Button Text', 'foundation-elementor-plus' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => 'Pause shuffle',
				'condition' => array( 'auto_shuffle' => 'yes' ),
			)
		);

		$this->add_control(
			'play_text',
			array(
				'label'     => esc_html__( 'Play Button Text', 'foundation-elementor-plus' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => 'Play shuffle',
				'condition' => array( 'auto_shuffle' => 'yes' ),
			)
		);

		$this->end_controls_section();
	}

	private function register_style_controls() {
		$this->start_controls_section(
			'section_style_text',
			array(
				'label' => esc_html__( 'Text', 'foundation-elementor-plus' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => esc_html__( 'Intro Text Colour', 'foundation-elementor-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .foundation-team-deck' => '--foundation-team-deck-text: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'heading_typography',
				'label'    => esc_html__( 'Heading', 'foundation-elementor-plus' ),
				'selector' => '{{WRAPPER}} .foundation-team-deck__heading',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'lede_typography',
				'label'    => esc_html__( 'Intro Text', 'foundation-elementor-plus' ),
				'selector' => '{{WRAPPER}} .foundation-team-deck__lede',
			)
		);

		$this->add_responsive_control(
			'deck_height',
			array(
				'label'      => esc_html__( 'Deck Height', 'foundation-elementor-plus' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 420, 'max' => 900 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .foundation-team-deck__deck' => 'height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * @return array<string, string>
	 */
	private function get_member_options(): array {
		$options = array( '' => esc_html__( 'None (fill in by hand)', 'foundation-elementor-plus' ) );

		if ( ! post_type_exists( self::TEAM_POST_TYPE ) ) {
			return $options;
		}

		$posts = get_posts(
			array(
				'post_type'      => self::TEAM_POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
				'no_found_rows'  => true,
			)
		);

		foreach ( $posts as $post ) {
			if ( $post instanceof WP_Post ) {
				$options[ (string) $post->ID ] = get_the_title( $post );
			}
		}

		return $options;
	}

	/**
	 * Resolve one repeater row into display data.
	 *
	 * @param array<string, mixed> $row Repeater row.
	 * @return array<string, mixed>|null
	 */
	private function resolve_card( array $row ) {
		$member = null;
		$member_id = isset( $row['member_id'] ) ? absint( $row['member_id'] ) : 0;

		if ( $member_id && post_type_exists( self::TEAM_POST_TYPE ) ) {
			$post = get_post( $member_id );
			if ( $post instanceof WP_Post && self::TEAM_POST_TYPE === $post->post_type && 'publish' === $post->post_status ) {
				$member = $post;
			}
		}

		$name = trim( (string) ( $row['name'] ?? '' ) );
		if ( '' === $name && $member ) {
			$name = get_the_title( $member );
		}

		if ( '' === $name ) {
			return null;
		}

		$role = trim( (string) ( $row['role'] ?? '' ) );
		if ( '' === $role && $member ) {
			$role = (string) get_post_meta( $member->ID, '_ink_team_role_title', true );
		}

		$image_id  = ! empty( $row['photo']['id'] ) ? absint( $row['photo']['id'] ) : 0;
		$image_url = ! empty( $row['photo']['url'] ) ? (string) $row['photo']['url'] : '';

		if ( ! $image_id && '' === $image_url && $member ) {
			$image_id = (int) get_post_thumbnail_id( $member->ID );
		}

		$short_name = trim( (string) ( $row['short_name'] ?? '' ) );
		if ( '' === $short_name ) {
			$parts      = preg_split( '/\s+/', $name );
			$short_name = $parts ? (string) $parts[0] : $name;
		}

		$skin = in_array( (string) ( $row['skin'] ?? '' ), array( 'sea', 'night', 'pink', 'amber' ), true ) ? (string) $row['skin'] : 'sea';

		$position = trim( (string) ( $row['photo_position'] ?? '' ) );
		if ( '' !== $position && ! preg_match( '/^[0-9.%a-z\s-]{1,40}$/i', $position ) ) {
			$position = '';
		}

		return array(
			'name'       => $name,
			'short_name' => $short_name,
			'role'       => $role,
			'image_id'   => $image_id,
			'image_url'  => $image_url,
			'position'   => $position,
			'blurb'      => (string) ( $row['blurb'] ?? '' ),
			'sticker'    => trim( (string) ( $row['sticker'] ?? '' ) ),
			'skin'       => $skin,
		);
	}

	/**
	 * @param array<string, mixed> $card  Card data.
	 * @param string               $size  Image size.
	 * @param string               $alt   Alt text.
	 * @param array<string, mixed> $extra Extra attributes.
	 */
	private function render_image( array $card, $size, $alt, array $extra = array() ) {
		$style = '' !== $card['position'] ? 'object-position:' . $card['position'] . ';' : '';
		$attrs = array_merge(
			array(
				'alt'      => $alt,
				'loading'  => 'lazy',
				'decoding' => 'async',
			),
			$extra
		);

		if ( '' !== $style ) {
			$attrs['style'] = $style;
		}

		if ( $card['image_id'] ) {
			$html = wp_get_attachment_image( $card['image_id'], $size, false, $attrs );
			if ( $html ) {
				return $html;
			}
		}

		if ( '' === $card['image_url'] ) {
			return '';
		}

		$out = '<img src="' . esc_url( $card['image_url'] ) . '"';
		foreach ( $attrs as $key => $value ) {
			$out .= ' ' . esc_attr( $key ) . '="' . esc_attr( (string) $value ) . '"';
		}

		return $out . '>';
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$cards    = array();

		foreach ( (array) ( $settings['cards'] ?? array() ) as $row ) {
			if ( is_array( $row ) ) {
				$card = $this->resolve_card( $row );
				if ( $card ) {
					$cards[] = $card;
				}
			}
		}

		if ( empty( $cards ) ) {
			return;
		}

		$widget_id   = 'foundation-team-deck-' . $this->get_id();
		$heading_tag = in_array( $settings['heading_tag'] ?? 'h2', array( 'h2', 'h3' ), true ) ? $settings['heading_tag'] : 'h2';
		$auto        = 'yes' === ( $settings['auto_shuffle'] ?? '' ) && count( $cards ) > 1;
		$interval    = max( 4, min( 30, (int) ( $settings['shuffle_interval'] ?? 6 ) ) );
		$link        = $settings['link_url'] ?? array();
		$link_url    = is_array( $link ) && ! empty( $link['url'] ) ? (string) $link['url'] : '';
		$link_text   = trim( (string) ( $settings['link_text'] ?? '' ) );
		$pause_text  = '' !== trim( (string) ( $settings['pause_text'] ?? '' ) ) ? (string) $settings['pause_text'] : __( 'Pause shuffle', 'foundation-elementor-plus' );
		$play_text   = '' !== trim( (string) ( $settings['play_text'] ?? '' ) ) ? (string) $settings['play_text'] : __( 'Play shuffle', 'foundation-elementor-plus' );
		$heading_id  = $widget_id . '-heading';
		$has_heading = '' !== trim( wp_strip_all_tags( (string) ( $settings['heading'] ?? '' ) ) );
		?>
		<div
			id="<?php echo esc_attr( $widget_id ); ?>"
			class="foundation-team-deck"
			data-foundation-team-deck
			data-auto="<?php echo $auto ? 'true' : 'false'; ?>"
			data-interval="<?php echo esc_attr( (string) ( $interval * 1000 ) ); ?>"
		>
			<div class="foundation-team-deck__copy">
				<?php if ( '' !== trim( (string) ( $settings['eyebrow'] ?? '' ) ) ) : ?>
					<p class="foundation-team-deck__eyebrow"><?php echo esc_html( $settings['eyebrow'] ); ?></p>
				<?php endif; ?>

				<?php if ( $has_heading ) : ?>
					<<?php echo esc_html( $heading_tag ); ?> id="<?php echo esc_attr( $heading_id ); ?>" class="foundation-team-deck__heading"><?php echo wp_kses_post( $settings['heading'] ); ?></<?php echo esc_html( $heading_tag ); ?>>
				<?php endif; ?>

				<?php if ( '' !== trim( (string) ( $settings['lede'] ?? '' ) ) ) : ?>
					<?php foreach ( preg_split( '/\R\s*\R/', trim( (string) $settings['lede'] ) ) as $lede_para ) : ?>
						<p class="foundation-team-deck__lede"><?php echo wp_kses_post( trim( $lede_para ) ); ?></p>
					<?php endforeach; ?>
				<?php endif; ?>

				<?php if ( count( $cards ) > 1 ) : ?>
					<div class="foundation-team-deck__picker" role="group" aria-label="<?php echo esc_attr( $settings['picker_label'] ?? '' ); ?>">
						<?php foreach ( $cards as $index => $card ) : ?>
							<button type="button" class="foundation-team-deck__chip" data-deck-go="<?php echo esc_attr( (string) $index ); ?>" aria-pressed="<?php echo 0 === $index ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( $widget_id . '-deck' ); ?>">
								<?php echo $this->render_image( $card, 'thumbnail', '', array( 'width' => 36, 'height' => 36 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span><?php echo esc_html( $card['short_name'] ); ?></span>
							</button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<div class="foundation-team-deck__controls">
					<?php if ( count( $cards ) > 1 && '' !== trim( (string) ( $settings['shuffle_text'] ?? '' ) ) ) : ?>
						<button type="button" class="foundation-team-deck__next" data-deck-next aria-controls="<?php echo esc_attr( $widget_id . '-deck' ); ?>">
							<span><?php echo esc_html( $settings['shuffle_text'] ); ?></span>
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true" focusable="false"><path d="M16 3h5v5M4 20 21 3M21 16v5h-5M15 15l6 6M4 4l5 5"/></svg>
						</button>
					<?php endif; ?>

					<?php if ( '' !== $link_url && '' !== $link_text ) : ?>
						<a class="foundation-team-deck__link" href="<?php echo esc_url( $link_url ); ?>"<?php echo ! empty( $link['is_external'] ) ? ' target="_blank" rel="noopener"' : ''; ?>>
							<span><?php echo esc_html( $link_text ); ?></span>
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
						</a>
					<?php endif; ?>

					<?php if ( $auto ) : ?>
						<button type="button" class="foundation-team-deck__pause" data-deck-pause aria-pressed="false" data-pause-text="<?php echo esc_attr( $pause_text ); ?>" data-play-text="<?php echo esc_attr( $play_text ); ?>">
							<span class="foundation-team-deck__pause-icon" aria-hidden="true"></span>
							<span class="foundation-team-deck__pause-text"><?php echo esc_html( $pause_text ); ?></span>
						</button>
					<?php endif; ?>
				</div>
			</div>

			<div class="foundation-team-deck__stage">
				<div id="<?php echo esc_attr( $widget_id . '-deck' ); ?>" class="foundation-team-deck__deck" data-deck<?php echo $has_heading ? ' role="region" aria-labelledby="' . esc_attr( $heading_id ) . '"' : ''; ?>>
					<?php foreach ( $cards as $index => $card ) : ?>
						<?php $label = $card['name'] . ( '' !== $card['role'] ? ', ' . $card['role'] : '' ); ?>
						<article class="foundation-team-deck__card foundation-team-deck__card--<?php echo esc_attr( $card['skin'] ); ?>" data-deck-card data-pos="<?php echo esc_attr( (string) $index ); ?>" aria-label="<?php echo esc_attr( $label ); ?>"<?php echo 0 === $index ? '' : ' aria-hidden="true" inert'; ?>>
							<div class="foundation-team-deck__photo">
								<?php echo $this->render_image( $card, 'large', $card['name'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<?php if ( '' !== $card['sticker'] ) : ?>
									<span class="foundation-team-deck__sticker foundation-team-deck__sticker--<?php echo esc_attr( (string) ( $index % 4 ) ); ?>"><?php echo esc_html( $card['sticker'] ); ?></span>
								<?php endif; ?>
							</div>
							<div class="foundation-team-deck__body">
								<?php if ( '' !== $card['role'] ) : ?>
									<p class="foundation-team-deck__role"><?php echo esc_html( $card['role'] ); ?></p>
								<?php endif; ?>
								<h3 class="foundation-team-deck__name"><?php echo esc_html( $card['name'] ); ?></h3>
								<?php if ( '' !== trim( $card['blurb'] ) ) : ?>
									<p class="foundation-team-deck__bio"><?php echo wp_kses_post( $card['blurb'] ); ?></p>
								<?php endif; ?>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
				<p class="foundation-team-deck__status" data-deck-status aria-live="polite"></p>
			</div>
		</div>
		<?php
	}
}
