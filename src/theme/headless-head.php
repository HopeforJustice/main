<?php
/**
 * The <head> SEO output for any front-end URL, as JSON, for the headless
 * Next.js site.
 *
 *   GET https://<site>/news/tag/uk/page/3/?hfj_head=1
 *   -> {"status":200,"title":"UK | Hope for Justice - Page 3","head":"<!-- All in One SEO ... -->"}
 *
 * AIOSEO's REST data (aioseo_head_json) covers posts, pages and terms,
 * but not post type archives, date archives, pagination or 404s. This
 * answers for any URL by letting WordPress render it exactly as it does
 * for a visitor - same rewrite rules, main query, 404 handling, template
 * and AIOSEO output - then returning the finished page's <title> and
 * AIOSEO's block instead of the page. Taken from the final HTML rather
 * than by calling wp_head() alone, which doesn't produce AIOSEO's block.
 * It exposes nothing a visitor to that URL doesn't already get.
 */

add_action(
	"template_redirect",
	function () {
		if (!isset($_GET["hfj_head"])) {
			return;
		}

		header("Content-Type: application/json; charset=" . get_option("blog_charset"), true);
		header("X-Robots-Tag: noindex", true);
		nocache_headers();

		// Started before anything else buffers, so this sees the page as
		// sent, after any other output buffer has finished with it.
		ob_start(function ($html) {
			$title = preg_match("#<title[^>]*>(.*?)</title>#is", $html, $m) ? $m[1] : "";
			$start = strpos($html, "<!-- All in One SEO");
			$end = $start === false ? false : strpos($html, "<!-- All in One SEO -->", $start);

			return wp_json_encode([
				"status" => is_404() ? 404 : 200,
				"title" => html_entity_decode($title, ENT_QUOTES | ENT_HTML5, "UTF-8"),
				"head" => $start === false || $end === false ? "" : substr($html, $start, $end - $start),
			]);
		});
	},
	// Before redirect_canonical (10) and anything else that buffers; a URL
	// WordPress would redirect still redirects, as it does for visitors.
	0
);
