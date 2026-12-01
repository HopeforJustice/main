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
 * answers for any URL by letting WordPress handle the request as a normal
 * page load - same rewrite rules, main query, 404 handling and AIOSEO
 * output as live - then returning AIOSEO's block from wp_head() and the
 * document title instead of the rendered page. It exposes nothing a
 * visitor to that URL doesn't already get.
 */

add_action(
	"template_redirect",
	function () {
		if (!isset($_GET["hfj_head"])) {
			return;
		}

		ob_start();
		wp_head();
		$head = ob_get_clean();

		$start = strpos($head, "<!-- All in One SEO");
		$end = $start === false ? false : strpos($head, "<!-- All in One SEO -->", $start);
		$aioseo = $start === false || $end === false ? "" : substr($head, $start, $end - $start);

		$status = is_404() ? 404 : 200;
		status_header($status);
		nocache_headers();
		header("X-Robots-Tag: noindex", true);
		wp_send_json(
			[
				"status" => $status,
				"title" => wp_get_document_title(),
				"head" => $aioseo,
			],
			$status
		);
	},
	// Late, after redirect_canonical (priority 10) has had its say - a URL
	// WordPress would redirect still redirects, as it does for visitors.
	PHP_INT_MAX
);
