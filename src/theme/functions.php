<?php

/**
 * Hope for Justice 2021 functions and definitions
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package Hope_for_Justice_2021
 */

if (!defined("_S_VERSION")) {
	// Replace the version number of the theme on each release.
	define("_S_VERSION", "6.9.28");
}

if (!function_exists("hope_for_justice_2021_setup")):
	/**
	 * Sets up theme defaults and registers support for various WordPress features.
	 *
	 * Note that this function is hooked into the after_setup_theme hook, which
	 * runs before the init hook. The init hook is too late for some features, such
	 * as indicating support for post thumbnails.
	 */
	function hope_for_justice_2021_setup()
	{
		/*
		 * Make theme available for translation.
		 * Translations can be filed in the /languages/ directory.
		 * If you're building a theme based on Hope for Justice 2020, use a find and replace
		 * to change 'hope-for-justice-2020' to the name of your theme in all the template files.
		 */
		load_theme_textdomain("hope-for-justice-2021", get_template_directory() . "/languages");

		// Add default posts and comments RSS feed links to head.
		add_theme_support("automatic-feed-links");

		/*
		 * Let WordPress manage the document title.
		 * By adding theme support, we declare that this theme does not use a
		 * hard-coded <title> tag in the document head, and expect WordPress to
		 * provide it for us.
		 */
		add_theme_support("title-tag");

		/*
		 * Enable support for Post Thumbnails on posts and pages.
		 *
		 * @link https://developer.wordpress.org/themes/functionality/featured-images-post-thumbnails/
		 */
		add_theme_support("post-thumbnails");

		// This theme uses wp_nav_menu() in one location.
		register_nav_menus([
			"primary" => esc_html__("primary", "hope-for-justice-2021"),
			"secondary" => esc_html__("secondary", "hope-for-justice-2021"),
			"footer-a" => esc_html__("footer-a", "hope-for-justice-2021"),
			"footer-b" => esc_html__("footer-b", "hope-for-justice-2021"),
			"footer-c" => esc_html__("footer-c", "hope-for-justice-2021"),
			"footer-d" => esc_html__("footer-d", "hope-for-justice-2021"),
		]);

		/*
		 * Switch default core markup for search form, comment form, and comments
		 * to output valid HTML5.
		 */
		add_theme_support("html5", [
			"search-form",
			"comment-form",
			"comment-list",
			"gallery",
			"caption",
		]);

		// Set up the WordPress core custom background feature.
		add_theme_support(
			"custom-background",
			apply_filters("hope_for_justice_2021_custom_background_args", [
				"default-color" => "ffffff",
				"default-image" => "",
			])
		);

		// Add theme support for selective refresh for widgets.
		add_theme_support("customize-selective-refresh-widgets");

		/**
		 * Add support for core custom logo.
		 *
		 * @link https://codex.wordpress.org/Theme_Logo
		 */
		add_theme_support("custom-logo", [
			"height" => 250,
			"width" => 250,
			"flex-width" => true,
			"flex-height" => true,
		]);
	}
endif;
add_action("after_setup_theme", "hope_for_justice_2021_setup");

/**
 * Enqueue scripts and styles.
 */
function hope_for_justice_2021_scripts()
{
	global $wp_styles;

	//enqueue block scripts in editor

	// if it's using the block template
	if (
		is_page_template("templates/page-block-template.php") ||
		is_tax("event_categories") ||
		is_page_template("templates/page-block-post-template.php") ||
		is_archive() ||
		is_single() ||
		is_search()
	) {
		wp_enqueue_style(
			"hope-for-justice-base-styles",
			get_template_directory_uri() . "/block-base-styles.css",
			[],
			_S_VERSION
		);
	} else {
		wp_enqueue_style("hope-for-justice-2021-style", get_stylesheet_uri(), [], _S_VERSION);

		// remove block scripts
		function remove_block_css()
		{
			wp_dequeue_style("wp-block-library");
		}

		add_action("wp_enqueue_scripts", "remove_block_css", 100);
	}

	wp_enqueue_script("jquery");
	// wp_enqueue_script( 'justice-bootstrap', get_template_directory_uri() . '/assets/js/bootstrap.modal.js', array(), _S_VERSION, true );
	wp_enqueue_script(
		"hopeforjustice-2021-footer",
		get_template_directory_uri() . "/assets/js/footer.js",
		[],
		_S_VERSION,
		true
	);
}

/**
 * Remove admin bumb*/
add_action("get_header", "my_filter_head");
function my_filter_head()
{
	remove_action("wp_head", "_admin_bar_bump_cb");
}

add_action("wp_enqueue_scripts", "hope_for_justice_2021_scripts", 1);

/**
 * Load the block styles (built from editor-block-base-styles.scss, which
 * imports every block's own .scss file) into the block editor iframe, so
 * blocks look the same there as they do on the front end.
 */
function hope_for_justice_2021_editor_styles()
{
	wp_enqueue_style(
		"hope-for-justice-editor-block-styles",
		get_template_directory_uri() . "/editor-block-base-styles.css",
		[],
		_S_VERSION
	);
}
add_action("enqueue_block_editor_assets", "hope_for_justice_2021_editor_styles");

/**
 * The "Add Custom CSS" plugin (wp-add-custom-css) only outputs its CSS on
 * the front end (via wp_head/template_redirect), so anything written into
 * it never shows up while editing in the block editor. Mirror both its
 * global and per-page custom CSS into the editor too, reading from the
 * same option/post meta the plugin itself uses so there's one source of
 * truth.
 */
function hope_for_justice_2021_editor_custom_css()
{
	$wpacc_options = get_option("wpacc_settings");

	// Global custom CSS: reuse the plugin's own front-end CSS endpoint so
	// this always reflects whatever's currently saved.
	if (!empty($wpacc_options["main_custom_style"])) {
		$css_base_url = get_bloginfo("url");
		if (is_ssl()) {
			$css_base_url = str_replace("http://", "https://", $css_base_url);
		}
		wp_register_style(
			"wp-add-custom-css-editor",
			$css_base_url . "?display_custom_css=css",
			[],
			_S_VERSION
		);
		wp_enqueue_style("wp-add-custom-css-editor");
	}

	// Per-page custom CSS, only when editing a post type the plugin is
	// actually enabled for (matches the plugin's own is_enabled_post_type()).
	$post_id = isset($_GET["post"]) ? absint($_GET["post"]) : 0;
	if (!$post_id) {
		return;
	}

	$enabled_post_types = ["post", "page"];
	if (!empty($wpacc_options["selected_post_types"])) {
		$enabled_post_types = array_merge(
			$enabled_post_types,
			$wpacc_options["selected_post_types"]
		);
	}
	if (!in_array(get_post_type($post_id), $enabled_post_types)) {
		return;
	}

	$single_custom_css = get_post_meta($post_id, "_single_add_custom_css", true);
	if ($single_custom_css === "") {
		return;
	}

	$single_custom_css = str_replace("&gt;", ">", $single_custom_css);
	wp_register_style("wp-add-custom-css-editor-single", false);
	wp_enqueue_style("wp-add-custom-css-editor-single");
	wp_add_inline_style("wp-add-custom-css-editor-single", $single_custom_css);
}
add_action("enqueue_block_editor_assets", "hope_for_justice_2021_editor_custom_css");

/**
 * Enqueue page specific scripts in a centrally maintained location
 */
function page_scripts()
{
	global $post;

	// wp_register_script( 'plugins', get_template_directory_uri() . '/assets/js/pages/plugins.js', array('jquery'), _S_VERSION, true);

	wp_register_script(
		"homepage",
		get_template_directory_uri() . "/assets/js/pages/homepage.js",
		["jquery"],
		_S_VERSION,
		true
	);

	wp_register_script(
		"donate",
		get_template_directory_uri() . "/assets/js/pages/donate.js",
		["jquery"],
		_S_VERSION,
		true
	);

	wp_register_script(
		"donate-new",
		get_template_directory_uri() . "/assets/js/pages/donate-new.js",
		["jquery"],
		_S_VERSION,
		true
	);

	wp_register_script(
		"donate-thankyou",
		get_template_directory_uri() . "/assets/js/pages/donate-thankyou.js",
		["jquery"],
		_S_VERSION,
		true
	);

	wp_register_script(
		"donorfy-stripe",
		get_template_directory_uri() . "/assets/js/pages/donorfy-stripe.js",
		["jquery"],
		_S_VERSION,
		true
	);

	wp_register_script(
		"regular-uk",
		get_template_directory_uri() . "/assets/js/pages/regular-uk.js",
		["jquery"],
		_S_VERSION,
		true
	);

	wp_register_script(
		"donorfy-gocardless",
		get_template_directory_uri() . "/assets/js/pages/donorfy-gocardless.js",
		["jquery"],
		_S_VERSION,
		true
	);

	wp_register_script(
		"donorfy-donate",
		get_template_directory_uri() . "/assets/js/pages/donorfy-donate.js",
		["jquery"],
		_S_VERSION,
		true
	);

	wp_register_script(
		"one-off-uk",
		get_template_directory_uri() . "/assets/js/pages/one-off-uk.js",
		["jquery"],
		_S_VERSION,
		true
	);

	wp_register_script(
		"one-off-usa",
		get_template_directory_uri() . "/assets/js/pages/one-off-usa.js",
		["jquery"],
		_S_VERSION,
		true
	);

	wp_register_script(
		"one-off-norway",
		get_template_directory_uri() . "/assets/js/pages/one-off-norway.js",
		["jquery"],
		_S_VERSION,
		true
	);

	wp_register_script(
		"one-off-australia",
		get_template_directory_uri() . "/assets/js/pages/one-off-australia.js",
		["jquery"],
		_S_VERSION,
		true
	);

	wp_register_script(
		"donorfy-webhooks",
		get_template_directory_uri() . "/assets/js/pages/donorfy-webhooks.js",
		["jquery"],
		_S_VERSION,
		true
	);

	wp_register_script(
		"church-partnerships",
		get_template_directory_uri() . "/assets/js/pages/church-partnerships.js",
		["jquery"],
		_S_VERSION,
		true
	);

	wp_register_script(
		"training",
		get_template_directory_uri() . "/assets/js/pages/training.js",
		["jquery"],
		_S_VERSION,
		true
	);

	wp_register_script(
		"freedom-run",
		get_template_directory_uri() . "/assets/js/pages/freedom-run.js",
		["jquery"],
		_S_VERSION,
		true
	);

	wp_register_script(
		"men-are-victims",
		get_template_directory_uri() . "/assets/js/pages/men-are-victims.js",
		["jquery"],
		_S_VERSION,
		true
	);

	wp_register_script(
		"freedom-foundation",
		get_template_directory_uri() . "/assets/js/pages/freedom-foundation.js",
		["jquery"],
		_S_VERSION,
		true
	);

	wp_register_script(
		"governance",
		get_template_directory_uri() . "/assets/js/pages/governance.js",
		["jquery"],
		_S_VERSION,
		true
	);

	wp_register_script(
		"modern-slavery",
		get_template_directory_uri() . "/assets/js/pages/modern-slavery.js",
		["jquery"],
		_S_VERSION,
		true
	);

	wp_register_script(
		"boost-impact",
		get_template_directory_uri() . "/assets/js/pages/boost-impact.js",
		["jquery"],
		_S_VERSION,
		true
	);

	$themeVars = ["template_directory_uri" => get_template_directory_uri()];

	if (is_page()) {
		wp_enqueue_script("plugins");
	}
	if (is_front_page()) {
		wp_enqueue_script("homepage");
	}
	if (is_page("donate") || is_page_template("templates/page-basic-campaign.php")) {
		wp_enqueue_script("donate");
	}
	if (is_page_template("templates/page-training.php")) {
		wp_enqueue_script("training");
	}
	if (is_page_template("templates/page-freedom-run.php")) {
		wp_enqueue_script("freedom-run");
	}
	if (is_page_template("templates/page-donation-thank-you.php")) {
		wp_enqueue_script("donate-thankyou");
	}
	if (is_page_template("templates/page-guardian-usa.php")) {
		wp_enqueue_script("donorfy-stripe");
		wp_enqueue_script("one-off-usa");
		wp_enqueue_script("donorfy-donate");
	}
	if (is_page_template("templates/page-one-off-uk.php")) {
		wp_enqueue_script("donorfy-stripe");
		wp_enqueue_script("one-off-uk");
		wp_enqueue_script("donorfy-donate");
	}
	if (is_page_template("templates/page-one-off-usa.php")) {
		wp_enqueue_script("donorfy-stripe");
		wp_enqueue_script("one-off-usa");
		wp_enqueue_script("donorfy-donate");
	}
	if (
		is_page_template("templates/page-one-off-norway.php") ||
		is_page_template("templates/page-guardian-norway.php")
	) {
		wp_enqueue_script("donorfy-stripe");
		wp_enqueue_script("one-off-norway");
		wp_enqueue_script("donorfy-donate");
	}
	if (is_page_template("templates/page-one-off-australia.php")) {
		wp_enqueue_script("donorfy-stripe");
		wp_enqueue_script("one-off-australia");
		wp_enqueue_script("donorfy-donate");
	}
	if (is_page_template("templates/page-guardian-australia.php")) {
		wp_enqueue_script("donorfy-stripe");
		wp_enqueue_script("one-off-australia");
		wp_enqueue_script("donorfy-donate");
	}
	if (is_page_template("templates/page-guardian-uk.php")) {
		wp_enqueue_script("regular-uk");
		wp_enqueue_script("donorfy-gocardless");
		wp_enqueue_script("donorfy-donate");
	}
	if (is_page_template("templates/page-donorfy-webhooks.php")) {
		wp_enqueue_script("donorfy-webhooks");
	}
	if (is_page_template("templates/page-donate-new.php")) {
		wp_enqueue_script("donate-new");
	}
	if (is_page_template("templates/page-men-are-victims.php")) {
		wp_enqueue_script("men-are-victims");
		wp_enqueue_style(
			"men-are-victims",
			get_template_directory_uri() . "/men-are-victims.css",
			[],
			_S_VERSION
		);
	}
	if (is_page_template("templates/page-tbco.php")) {
		wp_enqueue_style("tbco", get_template_directory_uri() . "/tbco.css", [], _S_VERSION);
	}
	if (is_page_template("templates/page-freedom-foundation.php")) {
		wp_enqueue_script("freedom-foundation");
	}
	if (is_page_template("templates/page-goats-milk.php")) {
		wp_enqueue_script("donate-new");
		wp_enqueue_style(
			"goats-milk",
			get_template_directory_uri() . "/goats-milk.css",
			[],
			_S_VERSION
		);
	}
	if (is_page_template("templates/page-church-partnerships.php")) {
		wp_enqueue_script("church-partnerships");
		wp_enqueue_style(
			"church-partnerships",
			get_template_directory_uri() . "/church-partnerships.css",
			[],
			_S_VERSION
		);
	}
	// if (is_page('modern-slavery') || is_page('human-trafficking')) {
	//   wp_enqueue_script('modern-slavery');
	// }
	if (is_page("governance-policies-funding") || is_page("what-we-do")) {
		wp_enqueue_script("governance");
	}
	if (is_tax("event_categories")) {
		wp_enqueue_style(
			"events_styles",
			get_template_directory_uri() . "/template-parts/blocks/events.css",
			[],
			_S_VERSION
		);
		wp_enqueue_style(
			"event_series_styles",
			get_template_directory_uri() . "/template-parts/blocks/event-series.css",
			[],
			_S_VERSION
		);
		wp_enqueue_style(
			"btc_event_series_assets",
			get_template_directory_uri() . "/template-parts/blocks/btc-event-series.css",
			[],
			_S_VERSION
		);
	}
	if (is_page_template("templates/page-offline-regular-ask.php")) {
		wp_enqueue_style(
			"offline-regular-ask",
			get_template_directory_uri() . "/offline-regular-ask.css",
			[],
			_S_VERSION
		);
	}
}

add_action("wp_enqueue_scripts", "page_scripts", 1);

/**
 * Admin filters
 */
require get_template_directory() . "/admin-filters.php";

/**
 * Post filters
 */
require get_template_directory() . "/post-filters.php";

/**
 * Implement the Custom Header feature.
 */
require get_template_directory() . "/inc/custom-header.php";

/**
 * Custom template tags for this theme.
 */
require get_template_directory() . "/inc/template-tags.php";

/**
 * Functions which enhance the theme by hooking into WordPress.
 */
require get_template_directory() . "/inc/template-functions.php";

/**
 * Customizer additions.
 */
require get_template_directory() . "/inc/customizer.php";

/**
 * Load Jetpack compatibility file.
 */
if (defined("JETPACK__VERSION")) {
	require get_template_directory() . "/inc/jetpack.php";
}

/**
 * Gravity Wiz // Gravity Forms Unrequire Required Fields for Testing
 *
 * When bugs pop up on your forms, it can be really annoying to have to fill out all the required fields for every test
 * submission. This snippet saves you that hassle by unrequiring all required fields so you don't have to fill them out.
 *
 * @version	  1.0
 * @author    David Smith <david@gravitywiz.com>
 * @license   GPL-2.0+
 * @link      http://gravitywiz.com/speed-up-gravity-forms-testing-unrequire-required-fields/
 * @copyright 2013 Gravity Wiz
 *
 * @wordpress-plugin
 * Plugin Name:       Gravity Forms Unrequire
 * Plugin URI:        http://gravitywiz.com/speed-up-gravity-forms-testing-unrequire-required-fields/
 * Description:       When bugs pop up on your forms, it can be really annoying to have to fill out all the required fields for every test submission. This snippet saves you that hassle by unrequiring all required fields so you don't have to fill them out.
 * Version:           1.0
 * Author:            Gravity Wiz
 * Author URI:        http://gravitywiz.com/
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       gwu
 */

class GWUnrequire
{
	var $_args = null;

	public function __construct($args = [])
	{
		$this->_args = wp_parse_args($args, [
			"admins_only" => true,
			"require_query_param" => true,
		]);

		add_filter("gform_pre_validation", [$this, "unrequire_fields"]);
	}

	function unrequire_fields($form)
	{
		// if( $this->_args['admins_only'] && ! current_user_can( 'activate_plugins' ) )
		//     return $form;

		if ($this->_args["require_query_param"] && !isset($_GET["gwunrequire"])) {
			return $form;
		}

		foreach ($form["fields"] as &$field) {
			$field["isRequired"] = false;
		}

		return $form;
	}
}

# Basic Usage
#   requires that the user be logged in as an administrator and that a 'gwunrequire' parameter be added to the query string
#   http://youurl.com/your-form-page/?gwunrequire=1

new GWUnrequire();

/**
 * Remove stripe error rate limit on Gravity Forms
 */
add_filter("gform_stripe_enable_rate_limits", "__return_false");

/**
 * Remove scrolling on submission gravity forms
 */
add_filter("gform_confirmation_anchor", "__return_false");

/**
 * Only offer the Gravity Forms field types the Next.js site can render.
 *
 * Pages migrated to Next.js draw their forms from the form definition, so a
 * field type it doesn't support would be missing from the page. This hides
 * every other type from the form editor's "Add Field" panel. Fields already
 * in a form are left alone, and the form still works on WordPress pages.
 *
 * Keep this list in step with SUPPORTED_FIELD_TYPES in the Next.js repo
 * (main-next lib/wordpress/gravity-forms-schema.ts).
 */
const HFJ_NEXT_SUPPORTED_GF_FIELD_TYPES = [
	"text",
	"textarea",
	"select",
	"radio",
	"checkbox",
	"hidden",
	"html",
	"email",
	"phone",
	"address",
	"captcha",
	"donorfy_campaign",
	"name",
	"date",
	"number",
	"consent",
	"section",
	"website",
];

add_filter("gform_add_field_buttons", "hfj_limit_gf_field_buttons_to_next_supported");
function hfj_limit_gf_field_buttons_to_next_supported($field_groups)
{
	foreach ($field_groups as $index => $group) {
		if (empty($group["fields"]) || !is_array($group["fields"])) {
			continue;
		}
		$group["fields"] = array_values(
			array_filter($group["fields"], function ($button) {
				return in_array($button["data-type"] ?? "", HFJ_NEXT_SUPPORTED_GF_FIELD_TYPES, true);
			})
		);
		if (empty($group["fields"])) {
			// e.g. Post Fields and Pricing Fields: drop the empty group.
			unset($field_groups[$index]);
			continue;
		}
		$field_groups[$index] = $group;
	}
	return array_values($field_groups);
}

// archive titles
add_filter("get_the_archive_title", function ($title) {
	if (is_category()) {
		$title = single_cat_title("", false);
	} elseif (is_tag()) {
		$title = single_tag_title("", false);
	} elseif (is_author()) {
		$title = '<span class="vcard">' . get_the_author() . "</span>";
	} elseif (is_tax()) {
		//for custom post types
		$title = sprintf(__('%1$s'), single_term_title("", false));
	} elseif (is_post_type_archive()) {
		$title = post_type_archive_title("", false);
	}
	return $title;
});

function news_page_scripts()
{
	global $wp_styles;
	if (
		is_page_template("category-news-template.php") ||
		is_page_template("all-categories.php") ||
		is_category("blogs_and_opinion_editorials") ||
		is_category("top_news") ||
		is_category("videos") ||
		is_single() ||
		is_category("in_the_headlines") ||
		is_page("search-news-results") ||
		is_page("careers") ||
		is_page("governance-policies-funding") ||
		is_page("resources-template") ||
		is_page("volunteering-opportunities") ||
		is_page("events") ||
		is_singular("events") ||
		is_page("stories-and-case-studies") ||
		is_singular("stories-and-case-studies")
	) {
		// style files
		//wp_deregister_script('justice-bootstrap');
		// if(is_page('volunteering-opportunities') || is_page('events') || is_singular('events')) {

		// }

		// wp_enqueue_style( 'news-page-css', get_template_directory_uri() . '/assets/css/news-page.css' );
		// wp_enqueue_style( 'gov-pol-fund-css', get_template_directory_uri() . '/assets/css/gov-pol-fund.css' );
		// wp_enqueue_style( 'resources-template-css', get_template_directory_uri() . '/assets/css/resources-template.css' );
		// wp_enqueue_style( 'volunteering-opportunities-css', get_template_directory_uri() . '/assets/css/volunteering-opportunities.css' );
		// wp_enqueue_style( 'events-css', get_template_directory_uri() . '/assets/css/events.css' );
		//     wp_enqueue_style( 'case-studies-css', get_template_directory_uri() . '/assets/css/case-studies.css' );
		// js files
		// wp_enqueue_script( 'popper-js', get_template_directory_uri() . '/assets/js/popper.min.js', ['jquery-core'] );
		// wp_enqueue_script( 'bootstrap-js', get_template_directory_uri() . '/assets/js/bootstrap.min.js', ['jquery-core'] );

		wp_enqueue_script(
			"news-page-js",
			get_template_directory_uri() . "/assets/js/news-page.js",
			["jquery-core"]
		);
		wp_localize_script("news-page-js", "ajax_object", [
			"ajax_url" => admin_url("admin-ajax.php"),
		]);
	}
}

add_action("wp_enqueue_scripts", "news_page_scripts", 1);

function custom_excerpt_length($length)
{
	return 14;
}
add_filter("excerpt_length", "custom_excerpt_length", 999);

if (function_exists("acf_add_local_field_group")):
	acf_add_local_field_group([
		"key" => "group_60bf926dc01e0",
		"title" => "News Post",
		"fields" => [
			[
				"key" => "field_60bf928245fd0",
				"label" => "Enter Vimeo Link",
				"name" => "upload_video",
				"type" => "oembed",
				"instructions" => "",
				"required" => 0,
				"conditional_logic" => 0,
				"wrapper" => [
					"width" => "",
					"class" => "",
					"id" => "",
				],
				"width" => "",
				"height" => "",
			],
		],
		"location" => [
			[
				[
					"param" => "post_category",
					"operator" => "==",
					"value" => "category:videos",
				],
			],
		],
		"menu_order" => 0,
		"position" => "normal",
		"style" => "default",
		"label_placement" => "top",
		"instruction_placement" => "label",
		"hide_on_screen" => "",
		"active" => true,
		"description" => "",
	]);
endif;

function process_news_form()
{
	// die(print_r($_POST));
	if (
		isset($_POST["action"]) &&
		$_POST["action"] == "news_search" &&
		wp_verify_nonce($_POST["news_nonce"], "news-search-nonce")
	) {
		$redirect = add_query_arg(
			["search" => $_POST["search-posts"], "category" => $_POST["category"]],
			$_POST["redirect"]
		);
		wp_redirect($redirect);
		exit();
	}
}
add_action("init", "process_news_form");

function title_filter($where, $wp_query)
{
	global $wpdb;

	if ($search_term = $wp_query->get("search_news_title")) {
		$where .=
			" AND " .
			$wpdb->posts .
			'.post_title LIKE \'%' .
			esc_sql($wpdb->esc_like($search_term)) .
			'%\'';
	}
	return $where;
}
add_filter(
	"single_template",
	function ($single_template) {
		$parent = "6"; //Change to your category ID
		$categories = get_categories("child_of=" . $parent);
		$cat_names = wp_list_pluck($categories, "name");

		if (has_category("videos")) {
			$single_template = dirname(__FILE__) . "/single-videos.php";
		}
		return $single_template;
	},
	PHP_INT_MAX,
	2
);

/**
 * Gravity Forms scroll top
 */
// add_filter('gform_confirmation_anchor', function () {
//   return 0;
// });

/**
 * better excerpt ending
 */
function new_excerpt_more($more)
{
	return "...";
}
add_filter("excerpt_more", "new_excerpt_more");

/**
 * Custom post types
 */
function create_post_types()
{
	register_post_type("gov_pol_fund", [
		"labels" => [
			"name" => __("GPF Modules"),
			"singular_name" => __("GPF Module"),
		],
		"public" => true,
		"has_archive" => true,
		"rewrite" => [
			"slug" => "gov_pol_fund",
			"with_front" => false,
		],
		"show_in_rest" => true,
		"menu_icon" => "dashicons-text-page",
		"supports" => ["thumbnail", "title", "editor"],
	]);
	register_post_type("resources_template", [
		"labels" => [
			"name" => __("Resources "),
			"singular_name" => __("Resources "),
		],
		"public" => true,
		"has_archive" => true,
		"rewrite" => [
			"slug" => "resources",
			"with_front" => false,
		],
		"show_in_rest" => true,
		"menu_icon" => "dashicons-media-text",
		"supports" => ["thumbnail", "title", "editor"],
	]);
	register_post_type("vol_opp", [
		"labels" => [
			"name" => __("Volunteering Opportunities "),
			"singular_name" => __("Volunteering Opportunity "),
		],
		"public" => true,
		"has_archive" => true,
		"rewrite" => [
			"slug" => "vol_opp",
			"with_front" => false,
		],
		"show_in_rest" => true,
		"menu_icon" => "dashicons-media-document",
		"supports" => ["title"],
	]);

	//events
	register_post_type("events", [
		"labels" => [
			"name" => __("Events"),
			"singular_name" => __("Event"),
			"add_new_item" => __("Add Event"),
			"add_new" => __("Add Event"),
			"edit_item" => __("Edit Event"),
			"featured_image" => __("Event Image"),
			"set_featured_image" => __("Upload Event Image"),
			"remove_featured_image" => __("Remove Event Image"),
			"menu_name" => __("Manage Events"),
		],
		"public" => true,
		"has_archive" => true,
		"rewrite" => [
			"slug" => "events",
			"with_front" => false,
		],
		"show_in_rest" => true,
		"menu_icon" => "dashicons-calendar",
		"supports" => ["thumbnail", "title", "editor"],
		// A new event starts with its header block in place (existing
		// events keep their content).
		"template" => [["acf/event-header"]],
	]);

	//stories and case studies
	register_post_type("stories_case_studies", [
		"labels" => [
			"name" => __("Stories and Case Studies"),
			"singular_name" => __("Story and Case Study"),
		],
		"public" => true,
		"has_archive" => true,
		"rewrite" => [
			"slug" => "stories_case_studies",
			"with_front" => false,
		],
		"show_in_rest" => true,
		"menu_icon" => "dashicons-clipboard",
		"supports" => ["thumbnail", "title", "editor"],
	]);

	//publications
	register_post_type("publications", [
		"labels" => [
			"name" => __("Publications"),
			"singular_name" => __("Publication"),
		],
		"public" => true,
		"has_archive" => true,
		"rewrite" => [
			"slug" => "publications",
			"with_front" => false,
		],
		"show_in_rest" => true,
		"menu_icon" => "dashicons-media-text",
		"supports" => ["thumbnail", "title", "editor"],
	]);
}
add_action("init", "create_post_types");

/**
 * Custom taxonomies
 */
function add_custom_taxonomies()
{
	//pages
	// Internal only: the one term ("Resources", ID 673) exists to power
	// search.php's "Resources" filter (swp_page_category_limiter below), so
	// it has no public archive. It used to be public with a /categories/
	// rewrite, but nothing renders those archives (/categories/resources/
	// is a 404) - and AIOSEO's REST output (aioseo_head_json, read by the
	// headless frontend) put that dead URL at the start of every tagged
	// page's BreadcrumbList. Non-public means no archive URL and no crumb;
	// editors still assign terms (show_ui/show_in_rest) and the search
	// filter's tax query works the same by term ID.
	register_taxonomy("page_categories", "page", [
		"hierarchical" => true,

		"public" => false,

		"publicly_queryable" => false,

		"query_var" => false,

		"show_ui" => true,

		"show_in_rest" => true,

		"labels" => [
			"name" => _x("Categories", "taxonomy general name"),

			"singular_name" => _x("Category", "taxonomy singular name"),

			"search_items" => __("Search Category"),

			"all_items" => __("All Categories"),

			"parent_item" => __("Parent"),

			"parent_item_colon" => __("Parent:"),

			"edit_item" => __("Edit Category"),

			"update_item" => __("Update Category"),

			"add_new_item" => __("Add New Category"),

			"new_item_name" => __("New Category"),

			"menu_name" => __("Categories"),
		],

		"show_in_nav_menus" => false,

		"rewrite" => false,
	]);

	//events
	register_taxonomy("event_categories", "events", [
		"hierarchical" => true,

		"show_in_rest" => true,

		"labels" => [
			"name" => _x("Categories", "taxonomy general name"),

			"singular_name" => _x("Category", "taxonomy singular name"),

			"search_items" => __("Search Category"),

			"all_items" => __("All Categories"),

			"parent_item" => __("Parent"),

			"parent_item_colon" => __("Parent:"),

			"edit_item" => __("Edit Category"),

			"update_item" => __("Update Category"),

			"add_new_item" => __("Add New Category"),

			"new_item_name" => __("New Category"),

			"menu_name" => __("Categories"),
		],

		"show_in_nav_menus" => false,

		// Control the slugs used for this taxonomy

		"rewrite" => [
			"slug" => "categories", // This controls the base slug that will display before each term

			"with_front" => false, // Don't display the category base before "/locations/"

			"hierarchical" => true, // This will allow URL's like "/locations/boston/cambridge/"
		],
	]);

	//gov_pol_fund
	register_taxonomy("categories", "gov_pol_fund", [
		"hierarchical" => true,

		"show_ui" => true,
		"show_admin_column" => true,

		// Added for the headless frontend (main-next): without
		// "show_in_rest", this taxonomy has no REST exposure at all - no
		// terms endpoint, no query var on gov_pol_fund's own collection
		// endpoint, and no per-post terms field, unlike "languages"/
		// "topics" below. Confirmed live that `?categories=X` on
		// /wp-json/wp/v2/gov_pol_fund is silently a no-op today (always
		// returns all 56 posts unfiltered, even for a nonexistent term
		// id) - acf/gpf-block's own per-category filtering can't work
		// headlessly until this is REST-exposed. An explicit "rest_base"
		// is required (unlike "languages"/"topics", which rely on the
		// default) because this taxonomy's own name, "categories", is
		// also WP core's built-in "category" taxonomy's REST base - the
		// default would collide with it.
		"show_in_rest" => true,
		"rest_base" => "gpf_categories",

		"labels" => [
			"name" => _x("Categories", "taxonomy general name"),

			"singular_name" => _x("Category", "taxonomy singular name"),

			"search_items" => __("Search Category"),

			"all_items" => __("All Categories"),

			"parent_item" => __("Parent"),

			"parent_item_colon" => __("Parent:"),

			"edit_item" => __("Edit Category"),

			"update_item" => __("Update Category"),

			"add_new_item" => __("Add New Category"),

			"new_item_name" => __("New Category"),

			"menu_name" => __("Category"),
		],

		"show_in_nav_menus" => true,

		// Control the slugs used for this taxonomy

		"rewrite" => [
			"slug" => "gpf_category", // This controls the base slug that will display before each term

			"with_front" => false, // Don't display the category base before "/locations/"

			"hierarchical" => true, // This will allow URL's like "/locations/boston/cambridge/"
		],
	]);

	//resource languages
	register_taxonomy("languages", "resources_template", [
		"hierarchical" => true,

		"show_ui" => true,
		"show_in_rest" => true,
		"show_admin_column" => true,

		"labels" => [
			"name" => _x("Languages", "taxonomy general name"),

			"singular_name" => _x("Language", "taxonomy singular name"),

			"search_items" => __("Search Language"),

			"all_items" => __("All Languages"),

			"parent_item" => __("Parent"),

			"parent_item_colon" => __("Parent:"),

			"edit_item" => __("Edit Language"),

			"update_item" => __("Update Language"),

			"add_new_item" => __("Add New Language"),

			"new_item_name" => __("New Language"),

			"menu_name" => __("Languages"),
		],

		"show_in_nav_menus" => true,

		// Control the slugs used for this taxonomy

		"rewrite" => [
			"slug" => "language", // This controls the base slug that will display before each term

			"with_front" => false, // Don't display the category base before "/locations/"

			"hierarchical" => false, // This will allow URL's like "/locations/boston/cambridge/"
		],
	]);

	//resource topics
	register_taxonomy("topics", "resources_template", [
		"hierarchical" => true,

		"show_ui" => true,
		"show_in_rest" => true,
		"show_admin_column" => true,

		"labels" => [
			"name" => _x("Topics", "taxonomy general name"),

			"singular_name" => _x("Topic", "taxonomy singular name"),

			"search_items" => __("Search Topic"),

			"all_items" => __("All Topics"),

			"parent_item" => __("Parent"),

			"parent_item_colon" => __("Parent:"),

			"edit_item" => __("Edit Topic"),

			"update_item" => __("Update Topic"),

			"add_new_item" => __("Add New Topic"),

			"new_item_name" => __("New Topic"),

			"menu_name" => __("Topics"),
		],

		"show_in_nav_menus" => true,

		// Control the slugs used for this taxonomy

		"rewrite" => [
			"slug" => "topic", // This controls the base slug that will display before each term

			"with_front" => false, // Don't display the category base before "/locations/"

			"hierarchical" => false, // This will allow URL's like "/locations/boston/cambridge/"
		],
	]);
}

add_action("init", "add_custom_taxonomies", 0);

//acf issue updating fix
add_filter("https_ssl_verify", "__return_false");

if (function_exists("acf_add_options_page")) {
	acf_add_options_page();
}

add_action("template_redirect", function () {
	if (is_admin() || !is_singular()) {
		return;
	}

	if (isset($_GET["campaign"])) {
		return;
	}

	$post = get_post();
	if (!$post || !has_block("acf/geo-redirect", $post)) {
		return;
	}

	$data = [];
	foreach (parse_blocks($post->post_content) as $block) {
		if ($block["blockName"] === "acf/geo-redirect") {
			$data = $block["attrs"]["data"] ?? [];
			break;
		}
	}
	if (empty($data)) {
		return;
	}

	$user_country = class_exists("Wpengine\Geoip") ? Wpengine\Geoip::instance()->country() : null;

	$norway = ["NO"];
	$uk = ["GB"];
	$aus = ["AU", "NZ"];
	$usa = [
		"AG",
		"AR",
		"BB",
		"BS",
		"BO",
		"BR",
		"BZ",
		"CA",
		"CL",
		"CO",
		"CR",
		"DO",
		"DM",
		"EC",
		"KH",
		"LC",
		"GD",
		"GF",
		"GP",
		"GT",
		"GY",
		"HN",
		"HT",
		"JM",
		"MQ",
		"MX",
		"NI",
		"PA",
		"PE",
		"PR",
		"PY",
		"SR",
		"SV",
		"TT",
		"US",
		"UM",
		"UY",
		"VC",
		"VE",
		"VI",
	];
	$eur = [
		"AT",
		"BE",
		"CY",
		"EE",
		"FI",
		"FR",
		"DE",
		"GR",
		"IE",
		"IT",
		"LV",
		"LT",
		"LU",
		"MT",
		"NL",
		"PT",
		"SK",
		"SI",
		"ES",
	];

	if ($user_country && in_array($user_country, $uk)) {
		$url = $data["redirect_url_uk"] ?? "";
	} elseif ($user_country && in_array($user_country, $norway)) {
		$url = $data["redirect_url_nok"] ?? "";
	} elseif ($user_country && in_array($user_country, $usa)) {
		$url = $data["redirect_url_usa"] ?? "";
	} elseif ($user_country && in_array($user_country, $aus)) {
		$url = $data["redirect_url_aus"] ?? "";
	} elseif ($user_country && in_array($user_country, $eur)) {
		$url = $data["redirect_url_eur"] ?? "";
	} else {
		$url = $data["redirect_url_default"] ?? "";
	}

	$url = $url ?: $data["redirect_url_default"] ?? "";

	if ($url) {
		wp_redirect(esc_url_raw($url), 302);
		exit();
	}
});

//shortcodes
include "custom-shortcodes.php";
add_shortcode("dropdown", "dropdown_function");

add_action("give_post_form_output", "my_custom_give_populate_amount_name_email");

function post_per_page_control($query)
{
	if (is_admin() || !$query->is_main_query()) {
		return;
	}

	// For archive.You can omit this
	if (is_archive()) {
		//control the numbers of post displayed/listed (eg here 10)
		$query->set("posts_per_page", 16);
		return;
	}

	// For your tag
	// if ( is_tag() ) {
	//      //control the numbers of post displayed/listed (eg here 10)
	//      $query->set( 'posts_per_page', 10 );
	//      return;
	// }
}
add_action("pre_get_posts", "post_per_page_control");

/* 
Search stuff
*/

// //change button text
// add_filter('get_search_form', 'my_search_form_text');

// function my_search_form_text($text)
// {
//   $text = str_replace('value="Search"', 'value=""', $text); //set as value the text you want
//   return $text;
// }

//limit search to posts and pages

// function search_filter($query)
// {
//   if ($query->is_search) {
//     $query->set('post_type', array('page', 'post'));
//     $query->set('order', 'ASC');
//     $query->set('paged', (get_query_var('paged')) ? get_query_var('paged') : 1);
//     $query->set('posts_per_page', 10);
//     $query->set('category__not_in', array(5, 6));
//   }
//   return $query;
// }
// add_filter('pre_get_posts', 'search_filter');

// Limit SearchWP results to form field value.
// `sources` is a GET array of post type names.
add_filter(
	"searchwp\query\mods",
	function ($mods, $query) {
		if (empty($_GET["sources"])) {
			return $mods;
		}

		$mod = new \SearchWP\Mod();

		$mod->set_where([
			[
				"column" => "source",
				"value" => array_map(function ($source) {
					return \SearchWP\Utils::get_post_type_source_name($source);
				}, $_GET["sources"]),
				"compare" => "IN",
			],
		]);

		$mods[] = $mod;

		return $mods;
	},
	10,
	2
);

// Limit SearchWP results to chosen post category
// @link https://searchwp.com/documentation/knowledge-base/category-select-dropdown/
add_filter(
	"searchwp\query\mods",
	function ($mods, $query) {
		global $wpdb;

		// Only proceed if a Category was chosen from the dropdown.
		if (!isset($_GET["swp_category_limiter"]) || empty(intval($_GET["swp_category_limiter"]))) {
			return $mods;
		}

		$alias = "swpkbcat";
		$tax_query = new WP_Tax_Query([
			[
				"taxonomy" => "category",
				"field" => "term_id",
				"terms" => absint($_GET["swp_category_limiter"]),
			],
		]);
		$tq_sql = $tax_query->get_sql($alias, "ID");
		$mod = new \SearchWP\Mod();

		// If the JOIN is empty, WP_Tax_Query assumes we have a JOIN with wp_posts, so let's make that.
		if (!empty($tq_sql["join"])) {
			// Queue the assumed wp_posts JOIN using our alias.
			$mod->raw_join_sql(function ($runtime) use ($wpdb, $alias) {
				return "LEFT JOIN {$wpdb->posts} {$alias} ON {$alias}.ID = {$runtime->get_foreign_alias()}.id";
			});

			// Queue the WP_Tax_Query JOIN which already has our alias.
			$mod->raw_join_sql($tq_sql["join"]);

			// Queue the WP_Tax_Query WHERE which already has our alias.
			$mod->raw_where_sql("1=1 " . $tq_sql["where"]);
		} else {
			// There's no JOIN here because WP_Tax_Query assumes a JOIN with wp_posts already
			// exists. We need to rebuild the tax_query SQL to use a functioning alias. The Mod
			// will ensure the JOIN, and we can use that Mod's alias to rebuild our tax_query.
			$mod->set_local_table($wpdb->posts);
			$mod->on("ID", ["column" => "id"]);

			$mod->raw_where_sql(function ($runtime) use ($tax_query) {
				$tq_sql = $tax_query->get_sql($runtime->get_local_table_alias(), "ID");

				return "1=1 " . $tq_sql["where"];
			});
		}

		$mods[] = $mod;

		return $mods;
	},
	20,
	2
);

// Limit SearchWP results to chosen page category
// @link https://searchwp.com/documentation/knowledge-base/category-select-dropdown/
add_filter(
	"searchwp\query\mods",
	function ($mods, $query) {
		global $wpdb;

		// Only proceed if a Category was chosen from the dropdown.
		if (
			!isset($_GET["swp_page_category_limiter"]) ||
			empty(intval($_GET["swp_page_category_limiter"]))
		) {
			return $mods;
		}

		$alias = "swpkbcatp";
		$tax_query = new WP_Tax_Query([
			[
				"taxonomy" => "page_categories",
				"field" => "term_id",
				"terms" => absint($_GET["swp_page_category_limiter"]),
			],
		]);
		$tq_sql = $tax_query->get_sql($alias, "ID");
		$mod = new \SearchWP\Mod();

		// If the JOIN is empty, WP_Tax_Query assumes we have a JOIN with wp_posts, so let's make that.
		if (!empty($tq_sql["join"])) {
			// Queue the assumed wp_posts JOIN using our alias.
			$mod->raw_join_sql(function ($runtime) use ($wpdb, $alias) {
				return "LEFT JOIN {$wpdb->posts} {$alias} ON {$alias}.ID = {$runtime->get_foreign_alias()}.id";
			});

			// Queue the WP_Tax_Query JOIN which already has our alias.
			$mod->raw_join_sql($tq_sql["join"]);

			// Queue the WP_Tax_Query WHERE which already has our alias.
			$mod->raw_where_sql("1=1 " . $tq_sql["where"]);
		} else {
			// There's no JOIN here because WP_Tax_Query assumes a JOIN with wp_posts already
			// exists. We need to rebuild the tax_query SQL to use a functioning alias. The Mod
			// will ensure the JOIN, and we can use that Mod's alias to rebuild our tax_query.
			$mod->set_local_table($wpdb->posts);
			$mod->on("ID", ["column" => "id"]);

			$mod->raw_where_sql(function ($runtime) use ($tax_query) {
				$tq_sql = $tax_query->get_sql($runtime->get_local_table_alias(), "ID");

				return "1=1 " . $tq_sql["where"];
			});
		}

		$mods[] = $mod;

		return $mods;
	},
	20,
	2
);

/**
 *
 *
 *
 *
 *
 *
 *
 *  * * * * * * * * * * * * * * * * * * * * * *  ACF  * * * * * * * * * * * * * * *
 *
 *
 *
 *
 *
 *
 */

// ACF's own default already points save_json/load_json at
// get_stylesheet_directory() . '/acf-json' (see
// includes/local-json.php in the ACF plugin), which is exactly this
// theme's acf-json folder. No override needed here.

//remove inner blocks container on front end
add_filter("acf/blocks/wrap_frontend_innerblocks", "acf_should_wrap_innerblocks", 10, 2);
function acf_should_wrap_innerblocks($wrap, $name)
{
	if ($name == "acf/test-block") {
		return true;
	}
	return false;
}

/**
 * Responsive Image Helper Function
 *
 * @param string $image_id the id of the image (from ACF or similar)
 * @param string $image_size the size of the thumbnail image or custom image size
 * @param string $max_width the max width this image will be shown to build the sizes attribute
 */

function acf_responsive_image($image_id, $image_size, $max_width)
{
	// check the image ID is not blank
	if ($image_id != "") {
		// set the default src image size
		$image_src = wp_get_attachment_image_url($image_id, $image_size);

		// set the srcset with various image sizes
		$image_srcset = wp_get_attachment_image_srcset($image_id, $image_size);

		// generate the markup for the responsive image
		echo 'src="' .
			$image_src .
			'" srcset="' .
			$image_srcset .
			'" sizes="(max-width: ' .
			$max_width .
			") 100vw, " .
			$max_width .
			'"';
	}
}

add_filter("max_srcset_image_width", "awesome_acf_max_srcset_image_width", 10, 2);

// set the max image width
function awesome_acf_max_srcset_image_width()
{
	return 2560;
}

//colour picker acf
function my_acf_input_admin_footer()
{
	?>
  <script type="text/javascript">
    (function($) {

      acf.add_filter('color_picker_args', function(args, $field) {

        // do something to args
        args.palettes = ['#D6001C', '#5CAA7F', '#FFC845', '#8E949E', '#212322', '#ffffff']


        // return
        return args;

      });

    })(jQuery);
  </script>
<?php
}

add_action("acf/input/admin_footer", "my_acf_input_admin_footer");

//add new category
add_filter("block_categories_all", function ($categories) {
	// Adding a new category.
	$categories[] = [
		"slug" => "hfj-design-system",
		"title" => "HfJ Design System",
	];

	return $categories;
});

add_theme_support("align-wide");

//get acf blocks file
require_once __DIR__ . "/acf-blocks.php";

//get core block edits // using plugin setup instead
require_once __DIR__ . "/core-block-edits.php";

//remove paylater gravity forms paypal

add_filter("gform_ppcp_disable_funding", function ($disabled_funding) {
	$disabled_funding[] = "credit"; // PayPal Credit (US, UK).
	$disabled_funding[] = "paylater"; // Pay Later (US, UK), Pay in 4 (AU), 4X PayPal (France), Später Bezahlen (Germany).
	return $disabled_funding;
});

// Auto-populate Gravity Forms country fields using WP Engine GeoIP
add_filter("gform_field_value_user_country", "hfj_populate_country_from_geo");
function hfj_populate_country_from_geo($value)
{
	if (class_exists("Wpengine\Geoip")) {
		$geo = Wpengine\Geoip::instance();
		$code = $geo->country();
		if ($code && class_exists("Locale")) {
			return Locale::getDisplayRegion("-" . $code, "en");
		}
		return $code;
	}
	return $value;
}

/**
 * Build a safe, deterministic course key from the course title.
 */
function hfj_course_key($course_title)
{
	return sanitize_title(wp_unslash((string) $course_title));
}

/**
 * Map a course title to the destination URL.
 */
function hfj_get_course_redirect_url($course_title)
{
	$normalized_title = trim(wp_unslash((string) $course_title));
	$course_map = [
		"Keeping Kids Safe in the Digital World" =>
			"https://hopeforjustice.org/training-pages/keeping-kids-safe-online/",
		"Human Trafficking in the United States" =>
			"https://hopeforjustice.org/training-pages/human-trafficking-in-the-united-states/",
		"Human Trafficking in a U.S Clinical Setting" =>
			"https://hopeforjustice.org/training-pages/human-trafficking-in-a-clinical-setting/",
		"Human Trafficking in the U.S. Hospitality Industry" =>
			"https://hopeforjustice.org/training-pages/human-trafficking-in-the-us-hospitality-industry/",
		"Modern Slavery and Human Trafficking in the United Kingdom" =>
			"https://hopeforjustice.org/training-pages/modern-slavery-and-human-trafficking-in-the-united-kingdom",
		"Modern Slavery and Human Trafficking in Northern Ireland" =>
			"https://hopeforjustice.org/training-pages/modern-slavery-and-human-trafficking-in-northern-ireland",
	];

	if (isset($course_map[$normalized_title])) {
		return $course_map[$normalized_title];
	}

	return add_query_arg(
		"courseTitle",
		$normalized_title,
		"https://hopeforjustice.org/course-content/"
	);
}

/**
 * Set a per-course registration cookie for 3 months after form submission.
 */
add_action("gform_after_submission_68", "hfj_set_training_registration_cookie", 10, 2);

function hfj_set_training_registration_cookie($entry, $form)
{
	$course_title = isset($_GET["courseTitle"])
		? sanitize_text_field(wp_unslash($_GET["courseTitle"]))
		: "";

	if (empty($course_title)) {
		return;
	}

	$cookie_name = "registered_" . hfj_course_key($course_title);
	$expires = strtotime("+3 months");

	setcookie($cookie_name, "1", $expires, "/", "", is_ssl(), true);
	$_COOKIE[$cookie_name] = "1";
}

/**
 * If user is already registered for the requested course, skip signup page
 */
add_action("template_redirect", "hfj_redirect_registered_training_user");
function hfj_redirect_registered_training_user()
{
	if (is_admin() || !is_page("training-module-sign-up")) {
		return;
	}

	if (!isset($_GET["courseTitle"])) {
		return;
	}

	$course_title = sanitize_text_field(wp_unslash($_GET["courseTitle"]));
	if (empty($course_title)) {
		return;
	}

	$cookie_name = "registered_" . hfj_course_key($course_title);
	if (empty($_COOKIE[$cookie_name])) {
		return;
	}

	$redirect_url = hfj_get_course_redirect_url($course_title);
	if (empty($redirect_url)) {
		return;
	}

	wp_safe_redirect($redirect_url);
	exit();
}

/**
 * Tag Mailchimp subscribers by country group, atomically with the same API
 * call that creates/updates them in Mailchimp (see hfj_add_country_tag_to_
 * mailchimp_subscription() below for why it has to be atomic rather than a
 * follow-up call).
 */

require_once __DIR__ . "/hfj-country-tag-map.php"; // hfj_country_tag_map()

add_filter("gform_mailchimp_subscription", "hfj_add_country_tag_to_mailchimp_subscription", 10, 6);

/**
 * Injects a country-group tag into the subscription payload GFMailChimp is
 * about to send to Mailchimp's "Add or Update List Member" endpoint.
 *
 * This has to happen here, before the member exists, rather than tagging
 * them afterwards. A Mailchimp Journey triggered on "new to database" (or
 * "signs up") evaluates its trigger/starting conditions at the instant the
 * member is created — a tag applied via a separate, later API call (which is
 * what this used to do, hooked on gform_gravityformsmailchimp_post_process_feed)
 * can never be guaranteed to land before that instant, no matter how quickly
 * it fires afterwards. Setting tags on this filter puts them in the exact
 * same PUT request that creates the contact — see
 * GF_MailChimp_API::update_list_member(), which just forwards this whole
 * array (tags included) as the request body — so the tag is present from
 * the very first moment the contact exists.
 *
 * Note: like GFMailChimp's own tags always do, this only adds a tag; it
 * never removes one. A contact who resubmits from a different country will
 * accumulate more than one country-group tag rather than having the old one
 * replaced.
 */
function hfj_add_country_tag_to_mailchimp_subscription(
	$subscription,
	$list_id,
	$form,
	$entry,
	$feed,
	$member
) {
	$entry_id = rgar($entry, "id");

	// 1. Find the country value, by label, on the field itself or on a
	//    sub-input (e.g. the "Country" part of an Address field).
	$country_field_id = hfj_find_field_id(
		$form,
		static function ($field) {
			return stripos($field->label, "country") !== false;
		},
		true
	);

	if (!$country_field_id) {
		return $subscription; // Form has no country selection — don't guess, don't tag.
	}

	$country = rgar($entry, $country_field_id);
	if (empty($country)) {
		return $subscription;
	}

	// 2. Map country -> tag group. An unrecognised value (typo, free-text
	//    entry, a country added to the form but not yet to the map, etc.)
	//    falls back to the UK group rather than being skipped.
	$tag_map = hfj_country_tag_map();
	$tag_name = $tag_map[strtolower(trim($country))] ?? null;

	if (!$tag_name) {
		error_log(
			sprintf(
				'hfj_add_country_tag_to_mailchimp_subscription: unrecognised country "%s" on entry #%d — defaulting to UK Country Group.',
				$country,
				$entry_id
			)
		);
		$tag_name = "UK Country Group";
	}

	// 3. Add it to whatever tags the feed's own "Tags" setting (or an
	//    existing member's current tags) already put in the payload.
	$existing_tags = $subscription["tags"] ?? [];
	$subscription["tags"] = array_values(array_unique(array_merge($existing_tags, [$tag_name])));

	return $subscription;
}

/**
 * Find a field's entry key by testing each field (and optionally its
 * sub-inputs, e.g. an Address field's "Country" part) against a predicate.
 *
 * @param array    $form         The form.
 * @param callable $predicate    function( object $field ): bool — tested against the
 *                               field itself, and against each sub-input (as a
 *                               lightweight object) when $check_inputs is true.
 * @param bool     $check_inputs Whether to also test composite sub-inputs.
 * @return string|null The entry array key (e.g. "5" or "3.6"), or null if no match.
 */
function hfj_find_field_id($form, callable $predicate, $check_inputs = false)
{
	foreach ($form["fields"] as $field) {
		if ($predicate($field)) {
			return (string) $field->id;
		}

		if ($check_inputs && !empty($field->inputs) && is_array($field->inputs)) {
			foreach ($field->inputs as $input) {
				$pseudo = (object) ["label" => $input["label"] ?? "", "type" => $field->type];
				if ($predicate($pseudo)) {
					return (string) $input["id"];
				}
			}
		}
	}
	return null;
}

// Allow REST API access to menus for all users.
add_filter("rest_menu_read_access", "__return_true");

// Allow REST API *read* access to every attachment, regardless of its own
// post_status. WP_REST_Posts_Controller::check_read_permission() - which
// WP_REST_Attachments_Controller inherits unchanged - treats an
// attachment's "inherit" status as "ask the parent post": if that PARENT
// (often a wholly unrelated draft/private/trashed post the image happens
// to be attached to, not necessarily the page actually using it) isn't
// itself readable by an anonymous request, the attachment comes back
// 401/403 over REST - confirmed live multiple times during the Next.js
// migration (several hero/card images were uploaded while attached to a
// draft, then reused elsewhere via the media library, and inherited that
// draft's unreadable status). The underlying file is already public
// regardless (wp-content/uploads isn't access-controlled by WP at all -
// that's a separate, filesystem-level concern this doesn't touch), so
// this only ever exposes metadata (url/dimensions/alt text) for a file
// that was already fetchable by anyone who had its URL. Scoped to GET only
// (methods excludes POST) so create/update/delete permission checks are
// untouched - same "loosen a REST read permission this headless frontend
// needs, nothing else" precedent as rest_menu_read_access just above.
add_filter("rest_endpoints", function ($endpoints) {
	foreach ($endpoints as $route => &$handlers) {
		if (!str_starts_with($route, "/wp/v2/media")) {
			continue;
		}
		foreach ($handlers as &$handler) {
			// This filter fires before WP_REST_Server::serve_request()
			// normalizes each handler's "methods" into a {METHOD: true}
			// map (confirmed in class-wp-rest-server.php - the
			// apply_filters("rest_endpoints", ...) call precedes that
			// normalization loop) - at this point it's still whatever raw
			// shape register_rest_route() was given, almost always one of
			// the WP_REST_Server::READABLE/EDITABLE/... constants, which
			// are plain (comma-separated) strings like "GET" or
			// "POST, PUT, PATCH", not yet an array. Parsed the same way
			// that later normalization step does (explode on ",", trim,
			// uppercase) so this doesn't rely on an unnormalized shape.
			if (!is_array($handler) || !isset($handler["methods"])) {
				continue;
			}
			$raw_methods = $handler["methods"];
			$methods = array_map(
				fn($method) => strtoupper(trim($method)),
				is_array($raw_methods) ? $raw_methods : explode(",", $raw_methods),
			);
			if (in_array("GET", $methods, true) && !in_array("POST", $methods, true)) {
				$handler["permission_callback"] = "__return_true";
			}
		}
	}
	return $endpoints;
});

// Keep Next.js in sync with WP saves: each hook below tells main-next's
// /api/revalidate which cached data a change affects, by the cache tags its
// lib/wordpress/*.ts fetches use, so edits show on the next page load
// instead of when the hourly cache expires.
//
// One request per tag: the endpoint can take several ?tag= at once, but
// older deployments read only the first, so separate requests work with
// either. Each is fire-and-forget, so a save isn't slowed down.
function hfj_revalidate_tags(array $tags)
{
	foreach (array_unique(array_filter($tags)) as $tag) {
		wp_remote_post("https://hopeforjustice.org/api/revalidate/?tag=" . rawurlencode($tag), [
			"headers" => [
				"x-revalidate-secret" => NEXT_REVALIDATE_SECRET,
				"Content-Type" => "application/json",
			],
			"blocking" => false, // fire-and-forget, don't slow down the WP save
			"timeout" => 1,
		]);
	}
}

function hfj_revalidate_tag($tag)
{
	hfj_revalidate_tags([$tag]);
}

add_action("wp_update_nav_menu", function () {
	hfj_revalidate_tag("wp-coupled-menus");
});

// The tags a published post of each type feeds. "wp-coupled-archives"
// covers the archive pages (post type, taxonomy and date listings, their
// titles and the archive head tags); a page or post's own tags cover its
// page, its AIOSEO data and the blocks that list it.
function hfj_post_revalidate_tags(WP_Post $post)
{
	$id = $post->ID;
	switch ($post->post_type) {
		case "page":
			return ["wp-coupled-page-$id", "wp-coupled-seo-pages-$id"];
		case "post":
			$tags = ["wp-coupled-post-$id", "wp-coupled-seo-posts-$id", "wp-coupled-archives"];
			// Every category's listing, not just the post's current ones,
			// so a post moved out of a category drops out of its blocks too
			// (there are only a handful).
			foreach (get_terms(["taxonomy" => "category", "hide_empty" => false, "fields" => "ids"]) as $category_id) {
				$tags[] = "wp-coupled-category-$category_id";
			}
			return $tags;
		case "resources_template":
			return ["wp-coupled-resource-$id", "wp-coupled-resources", "wp-coupled-archives"];
		case "events":
			return ["wp-coupled-events", "wp-coupled-archives"];
		case "publications":
			return ["wp-coupled-publications", "wp-coupled-archives"];
		case "gov_pol_fund":
			return ["wp-coupled-gov-pol-fund", "wp-coupled-archives"];
		case "vol_opp":
		case "stories_case_studies":
			return ["wp-coupled-archives"];
	}
	return [];
}

// On any change to a post that is or was published - publishing, editing,
// unpublishing, scheduling going live, trashing - so it also drops out of
// listings, not only appears in them. Autosaves and revisions are skipped.
add_action(
	"transition_post_status",
	function ($new_status, $old_status, $post) {
		if ($new_status !== "publish" && $old_status !== "publish") {
			return;
		}
		if (wp_is_post_autosave($post) || wp_is_post_revision($post)) {
			return;
		}
		hfj_revalidate_tags(hfj_post_revalidate_tags($post));
	},
	10,
	3
);

// A published post deleted outright (skipping the trash).
add_action("before_delete_post", function ($post_id, $post) {
	if ($post && $post->post_status === "publish") {
		hfj_revalidate_tags(hfj_post_revalidate_tags($post));
	}
}, 10, 2);

// Terms: a renamed or deleted category, tag or custom taxonomy term changes
// the archive pages and the cards that show it (tag links, event
// categories, resource languages/topics).
function hfj_term_revalidate_tags($term_id, $taxonomy)
{
	$tags = ["wp-coupled-archives"];
	switch ($taxonomy) {
		case "category":
			$tags[] = "wp-coupled-category-$term_id";
			break;
		case "post_tag":
			$tags[] = "wp-coupled-tags";
			break;
		case "event_categories":
			$tags[] = "wp-coupled-events";
			break;
		case "languages":
		case "topics":
			$tags[] = "wp-coupled-resources";
			break;
		case "categories":
			$tags[] = "wp-coupled-gov-pol-fund";
			break;
		default:
			return [];
	}
	return $tags;
}
foreach (["created_term", "edited_term", "delete_term"] as $term_hook) {
	add_action($term_hook, function ($term_id, $tt_id, $taxonomy) {
		hfj_revalidate_tags(hfj_term_revalidate_tags($term_id, $taxonomy));
	}, 10, 3);
}

// A Gravity Form's fields or settings edited in the form editor.
add_action("gform_after_save_form", function ($form) {
	hfj_revalidate_tag("gf-form-" . $form["id"]);
});

// media.ts' getMediaImage() shares one tag across every image rather than
// one per attachment ID, so any attachment add/edit (a new upload, a
// crop, a replaced file) sweeps that single tag - same as the "Training"
// card image swap that prompted this.
add_action("add_attachment", function () {
	hfj_revalidate_tag("wp-coupled-media");
});
add_action("edit_attachment", function () {
	hfj_revalidate_tag("wp-coupled-media");
});
// ACF Options pages save into wp_options, not wp_posts, so save_post never
// fires for them - acf/save_post is ACF's own equivalent, with the
// options page's pseudo post_id ("options", since acf_add_options_page()
// above is called with no overrides) rather than a real post ID.
//
// It also catches a published post's own ACF fields, which the editor saves
// in a separate request after the post itself (so transition_post_status
// can fire before they're stored).
add_action("acf/save_post", function ($post_id) {
	if ($post_id === "options") {
		hfj_revalidate_tag("wp-coupled-site-options");
		return;
	}
	$post = is_numeric($post_id) ? get_post((int) $post_id) : null;
	if ($post && $post->post_status === "publish" && !wp_is_post_revision($post)) {
		hfj_revalidate_tags(hfj_post_revalidate_tags($post));
	}
}, 20);

// Expose every ACF Options field to Next.js, flat, by field name. ACF's own
// REST support (since 5.11) only attaches to post types, taxonomies and
// users - there is no route for an options page, so this is the only way to
// reach get_fields(..., 'option') data headlessly.
add_action("rest_api_init", function () {
	register_rest_route("hfj/v1", "/site-options", [
		"methods" => "GET",
		"callback" => function () {
			$fields = get_fields("option") ?: [];

			// "email_footer_image" (an ACF Image field, return_format "url")
			// would otherwise only ever give Next.js a bare URL - no
			// dimensions, unlike every other image this REST API exposes
			// (media_details.width/height via /wp/v2/media, which
			// lib/wordpress/media.ts's getMediaImage() relies on for
			// next/image). get_field(..., false) bypasses that return_format
			// to get the raw attachment ID instead, so this can resolve the
			// same width/height any other image gets, without changing the
			// field's own admin-facing configuration at all. Nothing else
			// reads this REST route (grep confirms it - only Next.js does),
			// so reshaping this one field is safe.
			$image_id = get_field("email_footer_image", "option", false);
			if ($image_id) {
				$image = wp_get_attachment_image_src($image_id, "full");
				if ($image) {
					$fields["email_footer_image"] = [
						"url" => $image[0],
						"width" => $image[1],
						"height" => $image[2],
					];
				}
			}

			return rest_ensure_response($fields);
		},
		"permission_callback" => "__return_true",
	]);
});

// Expose page/post content as structured block JSON for Next.js - see
// headless-blocks.php for why this is one generic serializer rather than
// a bespoke REST field per block type.
require_once __DIR__ . "/headless-blocks.php";

// Any front-end URL's AIOSEO <head> output as JSON (?hfj_head=1), for
// Next.js routes REST doesn't cover (archives, pagination, 404s).
require_once __DIR__ . "/headless-head.php";

// Draft previews on the headless site: signed Preview links and the
// endpoint main-next fetches drafts from.
require_once __DIR__ . "/headless-preview.php";

// A new event starts on the Block template, so it gets a proper page rather
// than single-events.php's bare layout. Only on creation (the auto-draft
// "Add Event" makes): existing events keep the template they have, and an
// editor can still pick another.
add_action(
	"wp_insert_post",
	function ($post_id, $post, $update) {
		if ($update || $post->post_type !== "events") {
			return;
		}
		if (!get_post_meta($post_id, "_wp_page_template", true)) {
			update_post_meta($post_id, "_wp_page_template", "templates/page-block-template.php");
		}
	},
	10,
	3
);

// An event with a sign-up link (its "Link" field) has no page of its own:
// visitors go straight to the link, as its card on /upcoming-events/ does.
// Events without a link keep their page. A 302, as an editor can change or
// remove the link; previews still show the page. main-next does the same
// in its proxy.
add_action("template_redirect", function () {
	if (!is_singular("events") || is_preview()) {
		return;
	}
	$link = trim((string) get_field("link"));
	if ($link !== "") {
		wp_redirect($link, 302);
		exit();
	}
});
