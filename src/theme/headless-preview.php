<?php

// Draft previews on the headless site (main-next). WordPress's Preview
// links point at hopeforjustice.org, which main-next serves; editors log in
// to WordPress on another domain (wp-admin is moving off the public one), so
// their login can't vouch for them there. Instead each Preview link carries a
// short-lived signature of the post ID, and main-next - which shares the
// NEXT_REVALIDATE_SECRET - checks it and fetches the draft from the endpoint
// below, server to server. Anyone holding a link can see that draft until it
// expires.

const HFJ_PREVIEW_TTL = HOUR_IN_SECONDS;
const HFJ_PREVIEW_TYPES = ["page", "post"];

// A key for preview signatures only, derived from the shared secret, so a
// preview link never exposes anything usable for revalidation.
function hfj_preview_key(): string
{
	return hash("sha256", "hfj-preview|" . NEXT_REVALIDATE_SECRET, true);
}

function hfj_preview_signature(int $post_id, int $expires): string
{
	return hash_hmac("sha256", $post_id . ":" . $expires, hfj_preview_key());
}

// The Preview button's link (and the editor's "Preview in new tab"): adds
// hfj_preview (the post ID), hfj_expires and hfj_signature.
add_filter(
	"preview_post_link",
	function ($link, $post) {
		if (!defined("NEXT_REVALIDATE_SECRET") || !in_array($post->post_type, HFJ_PREVIEW_TYPES, true)) {
			return $link;
		}
		$expires = time() + HFJ_PREVIEW_TTL;
		return add_query_arg(
			[
				"hfj_preview" => $post->ID,
				"hfj_expires" => $expires,
				"hfj_signature" => hfj_preview_signature($post->ID, $expires),
			],
			$link
		);
	},
	10,
	2
);

// The newest autosave of a post, by anyone - what the editor's Preview shows
// for a post with unsaved changes.
function hfj_latest_autosave(WP_Post $post): ?WP_Post
{
	$autosaves = get_posts([
		"post_type" => "revision",
		"post_status" => "inherit",
		"post_parent" => $post->ID,
		"name" => $post->ID . "-autosave-v1",
		"posts_per_page" => 1,
		"orderby" => "modified",
		"order" => "DESC",
		"suppress_filters" => true,
	]);
	return $autosaves[0] ?? null;
}

// GET /wp-json/hfj/v1/preview/{id}?_fields=...: the post as the standard
// REST endpoint returns it (with the theme's blocks/acf_fields/custom_css
// fields), whatever its status, with a newer autosave's title and content in
// place of the saved ones. Only for main-next, which sends the shared secret.
add_action("rest_api_init", function () {
	register_rest_route("hfj/v1", "/preview/(?P<id>\d+)", [
		"methods" => "GET",
		"permission_callback" => function (WP_REST_Request $request) {
			$secret = $request->get_header("x-hfj-preview-secret");
			return defined("NEXT_REVALIDATE_SECRET") &&
				is_string($secret) &&
				hash_equals(NEXT_REVALIDATE_SECRET, $secret);
		},
		"callback" => function (WP_REST_Request $request) {
			$post = get_post((int) $request["id"]);
			if (!$post || !in_array($post->post_type, HFJ_PREVIEW_TYPES, true) || $post->post_status === "trash") {
				return new WP_Error("hfj_preview_not_found", "No such post.", ["status" => 404]);
			}

			// Read it as someone who may edit it - its author, else an
			// administrator - so drafts and private posts are returned.
			$user_id = (int) $post->post_author;
			if (!$user_id || !user_can($user_id, "edit_post", $post->ID)) {
				$admins = get_users(["role" => "administrator", "number" => 1, "fields" => "ID"]);
				$user_id = (int) ($admins[0] ?? 0);
			}
			wp_set_current_user($user_id);

			$rest_base = get_post_type_object($post->post_type)->rest_base ?: $post->post_type;
			$inner = new WP_REST_Request("GET", "/wp/v2/{$rest_base}/{$post->ID}");
			$inner->set_query_params([
				"context" => "view",
				"_fields" => $request->get_param("_fields") ?: "",
			]);
			$response = rest_do_request($inner);
			if ($response->is_error()) {
				return $response;
			}
			$data = rest_get_server()->response_to_data($response, false);

			$autosave = hfj_latest_autosave($post);
			if ($autosave && strtotime($autosave->post_modified_gmt) > strtotime($post->post_modified_gmt)) {
				$fields = $request->get_param("_fields");
				$wants = function (string $field) use ($fields) {
					return !$fields || rest_is_field_included($field, wp_parse_list($fields));
				};
				if ($wants("title")) {
					$data["title"]["rendered"] = get_the_title($autosave);
				}
				if ($wants("content")) {
					setup_postdata($GLOBALS["post"] = $post);
					$data["content"]["rendered"] = apply_filters("the_content", $autosave->post_content);
					wp_reset_postdata();
				}
				if ($wants("excerpt")) {
					$data["excerpt"]["rendered"] = apply_filters("the_excerpt", $autosave->post_excerpt);
				}
				if ($wants("blocks")) {
					$data["blocks"] = hfj_resolve_blocks(parse_blocks($autosave->post_content), $post->ID);
				}
			}

			$data["status"] = $post->post_status;
			return rest_ensure_response($data);
		},
	]);
});
