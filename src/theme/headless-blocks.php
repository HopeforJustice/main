<?php

/**
 * Generic headless serializer for Gutenberg/ACF block content, exposed to
 * Next.js over REST as a `blocks` field on pages and posts.
 *
 * Gutenberg blocks are parsed in JS inside wp-admin, so there's no REST
 * endpoint that returns structured block data for free - this walks
 * parse_blocks() (what the block editor itself produces) and resolves each
 * block the same way WordPress does when it actually renders one, rather
 * than re-deriving ACF's storage format by hand:
 *
 * - core/block (a reusable block / pattern) has no content of its own - it
 *   just points at a wp_block post via its "ref" attribute, so its
 *   referenced content is parsed and inlined recursively.
 * - acf/* blocks store their field data flattened and keyed by ACF field
 *   key (e.g. "cards_0_title" + "_cards_0_title": "field_xxx") directly in
 *   the block's attributes - this is the same format
 *   acf_register_block_type()'s own render path resolves via
 *   acf_setup_meta($block['data'], $block['id'], true) followed by
 *   get_fields() (confirmed against the installed ACF PRO 6.8.6 source,
 *   pro/blocks.php) before tearing the scope down with acf_reset_meta() -
 *   reusing that instead of hand-rolling repeater/flexible-content
 *   reconstruction gets every field type (images, links, repeaters,
 *   flexible content) resolved exactly like get_field() normally would.
 * - everything else (core/heading, core/paragraph, core/spacer, etc.) is
 *   passed through as blockName + attrs; Next.js maps these to its own
 *   components rather than consuming raw block HTML.
 *
 * This is deliberately generic rather than one endpoint per block type -
 * the theme registers ~45 distinct ACF block types (see acf-blocks.php),
 * so a single serializer that works for any of them is what scales.
 *
 * Blocks that encode a content decision made at render time rather than
 * authoring time (e.g. acf/geo-target, which wraps country-specific
 * variants) are deliberately NOT resolved to a single branch here - that
 * would bake a request-time IP guess into cached JSON. The full set of
 * branches is exposed as-is; picking the right one per locale route is a
 * decision for the Next.js side to make explicitly, not this endpoint.
 */

function hfj_resolve_blocks(array $parsed_blocks, int $post_id): array
{
	$resolved = [];

	foreach ($parsed_blocks as $block) {
		$block_name = $block["blockName"];

		if ($block_name === null) {
			// Freeform HTML between blocks - usually just whitespace from
			// the editor; parse_blocks() still emits a null-named "block"
			// for the gap between two real ones.
			$html = trim($block["innerHTML"] ?? "");
			if ($html === "") {
				continue;
			}
			$resolved[] = ["blockName" => null, "html" => $html];
			continue;
		}

		if ($block_name === "core/block") {
			$ref_id = $block["attrs"]["ref"] ?? null;
			$ref_post = $ref_id ? get_post($ref_id) : null;
			if ($ref_post) {
				$resolved = array_merge(
					$resolved,
					hfj_resolve_blocks(parse_blocks($ref_post->post_content), $post_id)
				);
			}
			continue;
		}

		$node = [
			"blockName" => $block_name,
			"attrs" => $block["attrs"] ?? [],
		];

		$is_acf_block = str_starts_with($block_name, "acf/");
		$has_raw_data = !empty($block["attrs"]["data"]);

		if ($is_acf_block && $has_raw_data && function_exists("acf_setup_meta")) {
			$block_id = $block["attrs"]["id"] ?? "block_" . md5(wp_json_encode($block["attrs"]["data"]));
			acf_setup_meta($block["attrs"]["data"], $block_id, true);
			$node["fields"] = get_fields($block_id) ?: [];
			acf_reset_meta($block_id);
			unset($node["attrs"]["data"]); // superseded by the resolved "fields"
		}

		$inner_blocks = array_values(array_filter($block["innerBlocks"] ?? []));
		if (!empty($inner_blocks)) {
			$node["innerBlocks"] = hfj_resolve_blocks($inner_blocks, $post_id);
		}

		// A leaf, non-ACF block (core/heading, core/paragraph, core/spacer,
		// etc.) has no "fields" to resolve and no children to recurse into -
		// its actual content (e.g. a heading's text) lives in its saved
		// innerHTML, not its attrs, so without this it would come through
		// with attrs only and no text at all. render_block() (not a raw
		// innerHTML grab) so it goes through WordPress's normal block
		// rendering/filters exactly as the_content() would.
		if (!$is_acf_block && empty($inner_blocks)) {
			$node["html"] = render_block($block);
		}

		// core/embed saves only the bare URL; the_content() turns it into the
		// provider's iframe with WP_Embed::autoembed() (priority 8), which
		// render_block() alone never runs. Same call, against this post so it
		// reuses the post's own oEmbed cache.
		if ($block_name === "core/embed" && !empty($node["html"]) && isset($GLOBALS["wp_embed"])) {
			$wp_embed = $GLOBALS["wp_embed"];
			$previous_post_id = $wp_embed->post_ID;
			$wp_embed->post_ID = $post_id;
			$node["html"] = $wp_embed->autoembed($node["html"]);
			$wp_embed->post_ID = $previous_post_id;
		}

		// core/list is the exception to the leaf-only rule above: its own
		// markup (the theme's better-grid/core-list wrapper div, color/
		// background classes, a nested list's wrapper) and a parent list
		// item's own text (e.g. "Criminal activity" above a nested sub-list)
		// live only in the saved innerHTML/innerContent around its children,
		// which the headless frontend can't reconstruct from attrs alone. A
		// list can only ever contain list items and nested lists - never an
		// ACF block - so rendering the whole subtree here is safe, and gives
		// exactly what the_content() outputs. innerBlocks stays as well, so
		// a frontend that predates this field keeps working.
		if ($block_name === "core/list" && !empty($inner_blocks)) {
			$node["html"] = render_block($block);
		}

		$resolved[] = $node;
	}

	return $resolved;
}

function hfj_get_post_blocks(int $post_id): array
{
	$post = get_post($post_id);
	if (!$post) {
		return [];
	}

	return hfj_resolve_blocks(parse_blocks($post->post_content), $post_id);
}

// A password-protected post's blocks and ACF fields are only returned with
// the right ?password= (or to someone who can edit the post) - the same
// rule WP core's REST controller applies to content.rendered
// (can_access_password_content). Without this, `blocks` handed the
// protected content to anyone.
function hfj_rest_can_read_protected($post_id, $request)
{
	$post = get_post($post_id);
	if (!$post || $post->post_password === "") {
		return true;
	}
	if (current_user_can("edit_post", $post->ID)) {
		return true;
	}
	$password = $request->get_param("password");
	return is_string($password) && hash_equals($post->post_password, $password);
}

// Expose the resolved block tree as a `blocks` field on the standard REST
// post/page responses, alongside the existing content.rendered.
//
// This deliberately does NOT follow the usual REST field convention of
// computing by default and only excluding on request - resolving a page's
// full block tree (parse_blocks() plus one acf_setup_meta()/get_fields()
// cycle per ACF block) isn't free, and register_rest_field()'s callback
// runs for ANY REST request to a page/post that doesn't explicitly
// restrict its fields, not just ones that actually want "blocks". Without
// this guard, some other integration listing pages/posts with no _fields
// filter would pay this cost on every request without ever using the
// result. Opting in via _fields keeps it to callers (Next.js, an editor
// explicitly asking for it) that actually want it.
add_action("rest_api_init", function () {
	// "resources_template" added so acf/resources-block's own resource
	// posts (choose_between/upload_pdf/link/no_download) are readable
	// headlessly too (main-next's lib/wordpress/resources.ts) - it never
	// requests "blocks"/"custom_css" for this post type, so registering
	// those here too is inert for it, same "opt-in via _fields" guard
	// below applies regardless of post type.
	//
	// "gov_pol_fund"/"publications"/"events" added the same way, for the
	// same reason: acf/gpf-block and acf/publications-block both read
	// per-post ACF fields off these CPTs directly (choose_between_field/
	// upload_pdf/external_link on gov_pol_fund, file on publications), and
	// a planned /events/ and /publications/ archive route needs each
	// event's/publication's own fields (dates, location, file) the same
	// way. None of these three ever request "blocks"/"custom_css" either,
	// so registering those here too is inert for them as well.
	foreach (["page", "post", "resources_template", "gov_pol_fund", "publications", "events"] as $post_type) {
		register_rest_field($post_type, "blocks", [
			"get_callback" => function ($post, $field_name, $request) {
				$requested_fields = $request->get_param("_fields");
				if (empty($requested_fields)) {
					return null;
				}
				if (!is_array($requested_fields)) {
					$requested_fields = preg_split('/[\s,]+/', $requested_fields);
				}
				if (!rest_is_field_included($field_name, $requested_fields)) {
					return null;
				}
				if (!hfj_rest_can_read_protected($post["id"], $request)) {
					return null;
				}
				return hfj_get_post_blocks($post["id"]);
			},
		]);

		// Not every page is built from blocks - several templates
		// (e.g. templates/page-what-we-do.php) are hand-coded PHP reading
		// ACF fields directly via get_field()/the_field(), with no REST
		// exposure of those values at all otherwise (ACF's own REST
		// integration isn't enabled for these field groups). This is the
		// same "generic, not one endpoint per page type" approach as
		// `blocks` above, just for plain ACF field values instead of
		// Gutenberg block data - get_fields() already resolves repeaters
		// (e.g. a "countries" repeater) into nested arrays for free.
		register_rest_field($post_type, "acf_fields", [
			"get_callback" => function ($post, $field_name, $request) {
				$requested_fields = $request->get_param("_fields");
				if (empty($requested_fields)) {
					return null;
				}
				if (!is_array($requested_fields)) {
					$requested_fields = preg_split('/[\s,]+/', $requested_fields);
				}
				if (!rest_is_field_included($field_name, $requested_fields)) {
					return null;
				}
				if (!hfj_rest_can_read_protected($post["id"], $request)) {
					// Only the "Footer options" layout flags, which footer.php
					// applies on the locked page too - none is content.
					$footer = [];
					foreach (["no_news", "no_get_help", "no_email_push"] as $key) {
						$footer[$key] = get_field($key, $post["id"]);
					}
					return $footer;
				}
				return get_fields($post["id"]) ?: [];
			},
		]);

		// The "WP Add Custom CSS" plugin (src/plugins/wp-add-custom-css) lets
		// an editor attach free-form CSS to a single page/post via a meta
		// box, stored under a protected ("_"-prefixed) meta key and printed
		// verbatim in a <style> tag on that page's own front-end render (see
		// its single_custom_css()) - invisible to Next.js otherwise, since
		// protected meta keys aren't exposed via the default REST `meta`
		// field. Confirmed live on /modern-slavery/ (page 1418): a
		// `.full-header__gradient{width:100%;opacity:.88}` override that
		// isn't in the theme's own SCSS at all - without this, Next.js
		// renders that page's hero gradient at the theme default (opacity
		// .68) instead of the editor's override.
		register_rest_field($post_type, "custom_css", [
			"get_callback" => function ($post, $field_name, $request) {
				$requested_fields = $request->get_param("_fields");
				if (empty($requested_fields)) {
					return null;
				}
				if (!is_array($requested_fields)) {
					$requested_fields = preg_split('/[\s,]+/', $requested_fields);
				}
				if (!rest_is_field_included($field_name, $requested_fields)) {
					return null;
				}
				$css = get_post_meta($post["id"], "_single_add_custom_css", true);
				if (!$css) {
					return "";
				}
				// Matches single_custom_css()'s own undo of the textarea's
				// HTML-entity-encoded ">" on save.
				return str_replace("&gt;", ">", $css);
			},
		]);
	}
});

// The post's author as templates/page-block-post-template.php prints them
// when no ACF author is set: get_the_author()'s display name and
// get_avatar_url()'s avatar. Publications can use that template, but their
// post type doesn't support "author", so REST has no author for them and
// AIOSEO's schema leaves the Person out (main-next reads posts' authors
// from that schema).
add_action("rest_api_init", function () {
	register_rest_field("publications", "author_card", [
		"get_callback" => function ($post) {
			$author_id = (int) get_post_field("post_author", $post["id"]);
			if (!$author_id) {
				return null;
			}
			return [
				"name" => get_the_author_meta("display_name", $author_id),
				"avatar" => get_avatar_url($author_id),
			];
		},
	]);
});
