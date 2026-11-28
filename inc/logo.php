<?php defined( 'ABSPATH' ) or die( header( 'HTTP/1.0 403 Forbidden' ) );

class gThemeLogo extends gThemeModuleCore
{

	protected $ajax = TRUE;

	public function setup_actions( array $settings = [], ?bool $childless = NULL ): void
	{
		$args = self::atts( [
			'custom_support' => $childless ?? FALSE,
			'customizer'     => $childless ?? FALSE,
		], $settings );

		if ( $args['custom_support'] )
			$this->_support_custom_logo();

		if ( $args['customizer'] )
			add_action( 'customize_register', [ $this, 'customize_register' ] );
	}

	// @REF: https://developer.wordpress.org/themes/functionality/custom-logo/
	// @REF: https://make.wordpress.org/core/2016/03/10/custom-logo/
	// @REF: https://make.wordpress.org/core/2020/07/28/themes-changes-related-to-get_custom_logo-in-wordpress-5-5/
	private function _support_custom_logo(): bool
	{
		if ( ! $atts = gThemeOptions::info( 'custom_logo_args', TRUE ) )
			return FALSE;

		$args = self::atts( [
			'width'       => NULL,
			'height'      => NULL,
			'flex-width'  => TRUE,
			'flex-height' => TRUE,
			// 'header-text' => [
			// 	gThemeOptions::info( 'blog_name', '' ), // site-title
			// 	gThemeOptions::info( 'frontpage_desc', '' ), // site-description
			// ],

			// 'unlink-homepage-logo' => TRUE,
		], is_array( $atts ) ? $atts : [] );

		return FALSE !== add_theme_support( 'custom-logo', $args );
	}

	public function sanitize_callback_type_checkbox( mixed $value ): bool
	{
		return (bool) $value;
	}

	public function customize_register( object $manager ): void
	{
		$setting = 'logo_with_title';
		$manager->add_setting( $setting, [
			'default'           => gThemeOptions::info( 'custom_logo_with_title', FALSE ),
			'sanitize_callback' => [ $this, 'sanitize_callback_type_checkbox' ],
			'capability'        => 'edit_theme_options',
		] );

		$manager->add_control(
			new \WP_Customize_Control(
				$manager,
				sprintf( '%s_%s', $this->base, $setting ),
				[
					'section'     => 'title_tagline',
					'settings'    => $setting,
					'type'        => 'checkbox',
					'label'       => esc_html_x( 'Append Site Title', 'Customizer: Setting Title', 'gtheme' ),
					'description' => esc_html_x( 'Keeps the site title along with the custom logo.', 'Customizer: Setting Description', 'gtheme' ),
				]
			)
		);

		$setting = 'logo_with_desc';
		$manager->add_setting( $setting, [
			'default'           => gThemeOptions::info( 'custom_logo_with_desc', FALSE ),
			'sanitize_callback' => [ $this, 'sanitize_callback_type_checkbox' ],
			'capability'        => 'edit_theme_options',
		] );

		$manager->add_control(
			new \WP_Customize_Control(
				$manager,
				sprintf( '%s_%s', $this->base, $setting ),
				[
					'section'     => 'title_tagline',
					'settings'    => $setting,
					'type'        => 'checkbox',
					'label'       => esc_html_x( 'Append Site Description', 'Customizer: Setting Title', 'gtheme' ),
					'description' => esc_html_x( 'Keeps the site description along with the custom logo.', 'Customizer: Setting Description', 'gtheme' ),
				]
			)
		);

		if ( ! $manager->is_preview() )
			return;

		$manager->get_setting( 'blogname' )->transport = 'postMessage';
		$manager->get_setting( 'blogdescription' )->transport = 'postMessage';

		add_action( 'wp_footer', [ $this, 'wp_footer_customize_preview' ], 20 );
	}

	// @REF: https://ottopress.com/2012/how-to-leverage-the-theme-customizer-in-your-own-themes/
	public function wp_footer_customize_preview()
	{
		?><script>(function($){
wp.customize('blogname', function (value) {
	value.bind( function(to) {
		$('a.site-title').html(to);
	});
});
wp.customize('blogdescription', function (value) {
	value.bind( function(to) {
		$('span.site-description').html(to);
	});
});
})(jQuery)</script><?php
	}

	public static function custom( $context = NULL, $before = '', $after = '', $fallback = NULL )
	{
		$context ??= 'main';

		$title = self::withTitle();
		$desc  = self::withDesc();

		// NOTE: avoid using `has_custom_logo()` since has no filter
		if ( $custom = get_custom_logo() ) {

			echo $before;

				echo $custom;

				if ( 'main' === $context && $title )
					gThemeTemplate::title( $context, '', '', FALSE );

				// NOTE: pulled out of `gThemeTemplate::title()` for the option of logo + description (without title).
				if ( 'main' === $context && $desc )
					gThemeTemplate::description( '<span class="site-description">', '</span>' );

			echo $after;

		} else if ( is_null( $fallback ) ) {

			gThemeTemplate::title( $context, $before, $after, 'main' === $context ? (bool) $desc : FALSE );

		} else if ( 'logo' === $fallback ) {

			echo $before;

				gThemeTemplate::logo( $context );

			echo $after;

		} else if ( 'logo-title' == $fallback ) {

			$append = ' <span class="site-title" title="{{{logo_title}}}">{{site_name}}</span>';

			echo $before;

				gThemeTemplate::logo( $context, NULL, TRUE, $append );

			echo $after;

		} else if ( $fallback ) {

			echo $before.$fallback.$after;
		}
	}

	public static function withTitle( ?bool $default = NULL ): bool
	{
		return (bool) get_theme_mod( 'logo_with_title', gThemeOptions::info( 'custom_logo_with_title', $default ?? FALSE ) );
	}

	public static function withDesc( ?bool $default = NULL ): bool
	{
		return (bool) get_theme_mod( 'logo_with_desc', gThemeOptions::info( 'custom_logo_with_desc', $default ?? FALSE ) );
	}
}
