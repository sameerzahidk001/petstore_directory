<?php
/**
 * Elementor Pet List widget.
 *
 * @package PetstoreDirectory
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Petstore_Directory_Pet_List_Widget
 */
class Petstore_Directory_Pet_List_Widget extends \Elementor\Widget_Base {

	/**
	 * Widget slug.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'petstore_pet_list';
	}

	/**
	 * Widget title in panel.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Petstore Pet List', 'petstore-directory' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-table';
	}

	/**
	 * Panel categories.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( 'petstore-directory' );
	}

	/**
	 * Keywords for search.
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'pet', 'petstore', 'table', 'api' );
	}

	/**
	 * Styles depended on by this widget.
	 *
	 * @return string[]
	 */
	public function get_style_depends() {
		return array( 'petstore-directory-frontend' );
	}

	/**
	 * Register controls.
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Content', 'petstore-directory' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'rows_per_page',
			array(
				'label'   => __( 'Rows Per Page', 'petstore-directory' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 100,
				'step'    => 1,
				'default' => 10,
			)
		);

		$this->add_control(
			'empty_message',
			array(
				'label'   => __( 'Empty State Message', 'petstore-directory' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => __( 'No pets found for the configured status.', 'petstore-directory' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_table',
			array(
				'label' => __( 'Table', 'petstore-directory' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'border_color',
			array(
				'label'     => __( 'Border Color', 'petstore-directory' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#d0d5dd',
				'selectors' => array(
					'{{WRAPPER}} .petstore-directory-table' => 'border-color: {{VALUE}};',
					'{{WRAPPER}} .petstore-directory-table th, {{WRAPPER}} .petstore-directory-table td' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'header_background',
			array(
				'label'     => __( 'Table Header Background', 'petstore-directory' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#f2f4f7',
				'selectors' => array(
					'{{WRAPPER}} .petstore-directory-table thead th' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'header_text_color',
			array(
				'label'     => __( 'Header Text Color', 'petstore-directory' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#101828',
				'selectors' => array(
					'{{WRAPPER}} .petstore-directory-table thead th' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Front-end render.
	 */
	protected function render() {
		$settings      = $this->get_settings_for_display();
		$rows_per_page = isset( $settings['rows_per_page'] ) ? absint( $settings['rows_per_page'] ) : 10;
		if ( $rows_per_page < 1 ) {
			$rows_per_page = 10;
		}

		$result = Petstore_Directory_API_Client::get_pets();
		$pets   = isset( $result['pets'] ) ? $result['pets'] : array();
		$error  = isset( $result['error'] ) ? $result['error'] : null;

		if ( $error ) {
			printf(
				'<div class="petstore-directory-error" role="alert">%s</div>',
				esc_html( $error )
			);
			return;
		}

		if ( empty( $pets ) ) {
			$message = isset( $settings['empty_message'] ) ? $settings['empty_message'] : '';
			printf(
				'<div class="petstore-directory-empty">%s</div>',
				esc_html( $message )
			);
			return;
		}

		$pets = array_slice( $pets, 0, $rows_per_page );
		?>
		<div class="petstore-directory-table-wrap">
			<table class="petstore-directory-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Photo', 'petstore-directory' ); ?></th>
						<th><?php esc_html_e( 'Name', 'petstore-directory' ); ?></th>
						<th><?php esc_html_e( 'Category', 'petstore-directory' ); ?></th>
						<th><?php esc_html_e( 'Status', 'petstore-directory' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $pets as $pet ) : ?>
						<tr>
							<td class="petstore-directory-photo">
								<?php if ( ! empty( $pet['photo'] ) ) : ?>
									<img
										class="petstore-directory-photo-img"
										src="<?php echo esc_url( $pet['photo'] ); ?>"
										alt="<?php echo esc_attr( $pet['name'] ); ?>"
										loading="lazy"
										width="64"
										height="64"
										onerror="this.classList.add('is-broken'); this.removeAttribute('src');"
									/>
									<span class="petstore-directory-photo-fallback" aria-hidden="true"><?php esc_html_e( 'No photo', 'petstore-directory' ); ?></span>
								<?php else : ?>
									<span class="petstore-directory-no-photo"><?php esc_html_e( 'No photo', 'petstore-directory' ); ?></span>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $pet['name'] ); ?></td>
							<td><?php echo esc_html( $pet['category'] ? $pet['category'] : '—' ); ?></td>
							<td><?php echo esc_html( $pet['status'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Editor preview uses the same render path.
	 */
	protected function content_template() {
		// PHP render is used for live API data in the editor as well.
	}
}
