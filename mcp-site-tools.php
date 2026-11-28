<?php
/**
 * Plugin Name: MCP Site Tools
 * Description: 给 MCP 提供文章和网址的发布、读取和编辑。新建时不传状态则保存为草稿。
 * Version: 1.1.0
 * Requires at least: 6.9
 * Requires PHP: 7.4
 * Author: 双站管家
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_abilities_api_init', 'mcp_site_tools_register_abilities' );

/**
 * Register the content abilities exposed to MCP.
 */
function mcp_site_tools_register_abilities() {
	if ( ! function_exists( 'wp_register_ability' ) ) {
		return;
	}

	$statuses = array( 'draft', 'publish', 'pending', 'private' );

	wp_register_ability(
		'mcp-site-tools/create-post',
		array(
			'label'               => '发布文章',
			'description'         => '新建一篇文章。不传 status 时保存为草稿；要公开请传 publish。',
			'category'            => 'site',
			'input_schema'        => mcp_site_tools_post_input_schema( $statuses, false ),
			'output_schema'       => mcp_site_tools_saved_output_schema( false ),
			'permission_callback' => static function ( $input ) {
				return mcp_site_tools_can_create( 'post', mcp_site_tools_status( $input ) );
			},
			'execute_callback'    => static function ( $input ) {
				return mcp_site_tools_save_post( 'post', $input, 0 );
			},
			'meta'                => mcp_site_tools_meta( false, false ),
		)
	);

	wp_register_ability(
		'mcp-site-tools/update-post',
		array(
			'label'               => '修改文章',
			'description'         => '按编号修改文章的标题、正文、摘要、状态、固定链接或分类标签。只改传入的字段。',
			'category'            => 'site',
			'input_schema'        => mcp_site_tools_post_input_schema( $statuses, true ),
			'output_schema'       => mcp_site_tools_saved_output_schema( false ),
			'permission_callback' => static function ( $input ) {
				return mcp_site_tools_can_update( 'post', $input );
			},
			'execute_callback'    => static function ( $input ) {
				return mcp_site_tools_save_post( 'post', $input, (int) $input['id'] );
			},
			'meta'                => mcp_site_tools_meta( false, true ),
		)
	);

	wp_register_ability(
		'mcp-site-tools/create-site',
		array(
			'label'               => '发布网址',
			'description'         => '新建一个网址。url 是要收录的外部链接。不传 status 时保存为草稿；要公开请传 publish。',
			'category'            => 'site',
			'input_schema'        => mcp_site_tools_site_input_schema( $statuses, false ),
			'output_schema'       => mcp_site_tools_saved_output_schema( true ),
			'permission_callback' => static function ( $input ) {
				return mcp_site_tools_can_create( 'sites', mcp_site_tools_status( $input ) );
			},
			'execute_callback'    => static function ( $input ) {
				return mcp_site_tools_save_site( $input, 0 );
			},
			'meta'                => mcp_site_tools_meta( false, false ),
		)
	);

	wp_register_ability(
		'mcp-site-tools/update-site',
		array(
			'label'               => '修改网址',
			'description'         => '按编号修改网址的名称、外部链接、简介、正文、状态、站内固定链接或分类标签。只改传入的字段。',
			'category'            => 'site',
			'input_schema'        => mcp_site_tools_site_input_schema( $statuses, true ),
			'output_schema'       => mcp_site_tools_saved_output_schema( true ),
			'permission_callback' => static function ( $input ) {
				return mcp_site_tools_can_update( 'sites', $input );
			},
			'execute_callback'    => static function ( $input ) {
				return mcp_site_tools_save_site( $input, (int) $input['id'] );
			},
			'meta'                => mcp_site_tools_meta( false, true ),
		)
	);

	wp_register_ability(
		'mcp-site-tools/find-posts',
		array(
			'label'               => '查找文章',
			'description'         => '按标题查找文章，用来确定要修改的编号。包含草稿。',
			'category'            => 'site',
			'input_schema'        => mcp_site_tools_find_input_schema(),
			'output_schema'       => mcp_site_tools_find_output_schema( false ),
			'permission_callback' => static function () {
				return mcp_site_tools_can_create( 'post', 'draft' );
			},
			'execute_callback'    => static function ( $input ) {
				return mcp_site_tools_find( 'post', $input );
			},
			'meta'                => mcp_site_tools_meta( true, true ),
		)
	);

	wp_register_ability(
		'mcp-site-tools/find-sites',
		array(
			'label'               => '查找网址',
			'description'         => '按名称或外部链接查找网址，用来确定要修改的编号。包含草稿。',
			'category'            => 'site',
			'input_schema'        => mcp_site_tools_find_input_schema(),
			'output_schema'       => mcp_site_tools_find_output_schema( true ),
			'permission_callback' => static function () {
				return mcp_site_tools_can_create( 'sites', 'draft' );
			},
			'execute_callback'    => static function ( $input ) {
				return mcp_site_tools_find( 'sites', $input );
			},
			'meta'                => mcp_site_tools_meta( true, true ),
		)
	);

	wp_register_ability(
		'mcp-site-tools/get-post',
		array(
			'label'               => '读取文章',
			'description'         => '按编号读取文章的标题、正文、摘要、状态、固定链接、分类和标签，供编辑前查看。',
			'category'            => 'site',
			'input_schema'        => mcp_site_tools_get_input_schema(),
			'output_schema'       => mcp_site_tools_get_output_schema( false ),
			'permission_callback' => static function ( $input ) {
				return mcp_site_tools_can_update( 'post', $input );
			},
			'execute_callback'    => static function ( $input ) {
				return mcp_site_tools_get( 'post', (int) $input['id'] );
			},
			'meta'                => mcp_site_tools_meta( true, true ),
		)
	);

	wp_register_ability(
		'mcp-site-tools/get-site',
		array(
			'label'               => '读取网址',
			'description'         => '按编号读取网址的名称、外部链接、简介、正文、状态、分类和标签，供编辑前查看。',
			'category'            => 'site',
			'input_schema'        => mcp_site_tools_get_input_schema(),
			'output_schema'       => mcp_site_tools_get_output_schema( true ),
			'permission_callback' => static function ( $input ) {
				return mcp_site_tools_can_update( 'sites', $input );
			},
			'execute_callback'    => static function ( $input ) {
				return mcp_site_tools_get( 'sites', (int) $input['id'] );
			},
			'meta'                => mcp_site_tools_meta( true, true ),
		)
	);
}

/**
 * MCP exposure metadata.
 *
 * @param bool $readonly Whether the ability only reads.
 * @param bool $idempotent Whether repeating the same call leaves the same result.
 * @return array<string,mixed>
 */
function mcp_site_tools_meta( $readonly, $idempotent ) {
	return array(
		'mcp'         => array(
			'public' => true,
			'type'   => 'tool',
		),
		'annotations' => array(
			'readonly'    => $readonly,
			'destructive' => false,
			'idempotent'  => $idempotent,
		),
	);
}

/**
 * @param string[] $statuses Allowed post statuses.
 * @param bool     $update Whether this schema updates an existing post.
 * @return array<string,mixed>
 */
function mcp_site_tools_post_input_schema( $statuses, $update ) {
	$properties = array(
		'title'      => array(
			'type'        => 'string',
			'description' => '文章标题',
		),
		'content'    => array(
			'type'        => 'string',
			'description' => '文章正文，可包含 HTML',
		),
		'excerpt'    => array(
			'type'        => 'string',
			'description' => '摘要',
		),
		'status'     => array(
			'type'        => 'string',
			'enum'        => $statuses,
			'description' => 'draft 草稿，publish 公开，pending 待审，private 私密。新建时不传则是草稿。',
		),
		'slug'       => array(
			'type'        => 'string',
			'description' => '固定链接别名',
		),
		'categories' => array(
			'type'        => 'array',
			'items'       => array( 'type' => 'string' ),
			'description' => '已有分类的名称或编号。不会新建分类。',
		),
		'tags'       => array(
			'type'        => 'array',
			'items'       => array( 'type' => 'string' ),
			'description' => '标签名称',
		),
	);
	$required   = array( 'title' );
	if ( $update ) {
		$properties = array(
			'id' => array(
				'type'        => 'integer',
				'description' => '文章编号',
			),
		) + $properties;
		$required   = array( 'id' );
	}
	return array(
		'type'                 => 'object',
		'properties'           => $properties,
		'required'             => $required,
		'additionalProperties' => false,
	);
}

/**
 * @param string[] $statuses Allowed post statuses.
 * @param bool     $update Whether this schema updates an existing site.
 * @return array<string,mixed>
 */
function mcp_site_tools_site_input_schema( $statuses, $update ) {
	$properties = array(
		'title'      => array(
			'type'        => 'string',
			'description' => '网址名称',
		),
		'url'        => array(
			'type'        => 'string',
			'description' => '外部链接，以 http:// 或 https:// 开头',
		),
		'summary'    => array(
			'type'        => 'string',
			'description' => '卡片简介',
		),
		'content'    => array(
			'type'        => 'string',
			'description' => '详情正文，可包含 HTML',
		),
		'status'     => array(
			'type'        => 'string',
			'enum'        => $statuses,
			'description' => 'draft 草稿，publish 公开，pending 待审，private 私密。新建时不传则是草稿。',
		),
		'slug'       => array(
			'type'        => 'string',
			'description' => '本站详情页的固定链接别名',
		),
		'categories' => array(
			'type'        => 'array',
			'items'       => array( 'type' => 'string' ),
			'description' => '已有网址分类的名称或编号。不会新建分类。',
		),
		'tags'       => array(
			'type'        => 'array',
			'items'       => array( 'type' => 'string' ),
			'description' => '网址标签',
		),
		'order'      => array(
			'type'        => 'integer',
			'description' => '排序，数字越小越靠前',
		),
	);
	$required   = array( 'title', 'url' );
	if ( $update ) {
		$properties = array(
			'id' => array(
				'type'        => 'integer',
				'description' => '网址编号',
			),
		) + $properties;
		$required   = array( 'id' );
	}
	return array(
		'type'                 => 'object',
		'properties'           => $properties,
		'required'             => $required,
		'additionalProperties' => false,
	);
}

/**
 * @param bool $site Whether the saved object is a site entry.
 * @return array<string,mixed>
 */
function mcp_site_tools_saved_output_schema( $site ) {
	$properties = array(
		'id'       => array( 'type' => 'integer' ),
		'title'    => array( 'type' => 'string' ),
		'status'   => array( 'type' => 'string' ),
		'url'      => array(
			'type'        => 'string',
			'description' => $site ? '外部链接' : '文章链接',
		),
		'edit_url' => array( 'type' => 'string' ),
	);
	if ( $site ) {
		$properties['permalink'] = array(
			'type'        => 'string',
			'description' => '本站详情页链接',
		);
	}
	return array(
		'type'                 => 'object',
		'properties'           => $properties,
		'required'             => array_keys( $properties ),
		'additionalProperties' => false,
	);
}

/**
 * @return array<string,mixed>
 */
function mcp_site_tools_find_input_schema() {
	return array(
		'type'                 => 'object',
		'properties'           => array(
			'search' => array(
				'type'        => 'string',
				'description' => '标题或网址。空字符串返回最近修改的记录。',
			),
			'limit'  => array(
				'type'        => 'integer',
				'description' => '最多返回条数，1 到 20，默认 10',
			),
		),
		'additionalProperties' => false,
	);
}

/**
 * @param bool $site Whether the results are site entries.
 * @return array<string,mixed>
 */
function mcp_site_tools_find_output_schema( $site ) {
	$item = array(
		'id'     => array( 'type' => 'integer' ),
		'title'  => array( 'type' => 'string' ),
		'status' => array( 'type' => 'string' ),
		'url'    => array( 'type' => 'string' ),
		'date'   => array( 'type' => 'string' ),
	);
	if ( $site ) {
		$item['permalink'] = array( 'type' => 'string' );
		$item['summary']   = array( 'type' => 'string' );
	}
	return array(
		'type'       => 'object',
		'properties' => array(
			'items' => array(
				'type'  => 'array',
				'items' => array(
					'type'                 => 'object',
					'properties'           => $item,
					'required'             => array_keys( $item ),
					'additionalProperties' => false,
				),
			),
		),
		'required'   => array( 'items' ),
	);
}

/**
 * @param array<string,mixed> $input Ability input.
 */
function mcp_site_tools_status( $input ) {
	$status = isset( $input['status'] ) ? (string) $input['status'] : 'draft';
	return in_array( $status, array( 'draft', 'publish', 'pending', 'private' ), true ) ? $status : 'draft';
}

/**
 * @param string $post_type Post type slug.
 * @param string $status Requested status.
 * @return bool|\WP_Error
 */
function mcp_site_tools_can_create( $post_type, $status ) {
	$object = get_post_type_object( $post_type );
	if ( ! $object || ! is_user_logged_in() ) {
		return new WP_Error( 'forbidden', '没有编辑权限' );
	}
	if ( ! current_user_can( $object->cap->edit_posts ) ) {
		return new WP_Error( 'forbidden', '没有编辑权限' );
	}
	if ( in_array( $status, array( 'publish', 'private' ), true ) && ! current_user_can( $object->cap->publish_posts ) ) {
		return new WP_Error( 'forbidden', '没有公开权限' );
	}
	return true;
}

/**
 * @param string              $post_type Expected post type.
 * @param array<string,mixed> $input Ability input.
 * @return bool|\WP_Error
 */
function mcp_site_tools_can_update( $post_type, $input ) {
	$post_id = isset( $input['id'] ) ? (int) $input['id'] : 0;
	$post    = $post_id ? get_post( $post_id ) : null;
	if ( ! $post || $post->post_type !== $post_type ) {
		return new WP_Error( 'not_found', '没有找到要修改的内容' );
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return new WP_Error( 'forbidden', '没有编辑权限' );
	}
	if ( isset( $input['status'] ) && $input['status'] !== $post->post_status ) {
		return mcp_site_tools_can_create( $post_type, (string) $input['status'] );
	}
	return true;
}

/**
 * @param string              $post_type Post type slug.
 * @param array<string,mixed> $input Ability input.
 * @param int                 $post_id Existing post ID, or 0 when creating.
 * @return array<string,mixed>|\WP_Error
 */
function mcp_site_tools_save_post( $post_type, $input, $post_id ) {
	$creating = 0 === $post_id;
	if ( ! $creating && ! mcp_site_tools_has_change( $input, array( 'title', 'content', 'excerpt', 'status', 'slug', 'categories', 'tags' ) ) ) {
		return new WP_Error( 'empty_update', '没有要修改的字段' );
	}

	$title = array_key_exists( 'title', $input ) ? mcp_site_tools_plain( $input['title'], 200 ) : null;
	if ( ( $creating || null !== $title ) && ( null === $title || '' === $title ) ) {
		return new WP_Error( 'bad_title', '标题不能为空' );
	}
	$content = array_key_exists( 'content', $input ) ? mcp_site_tools_html( $input['content'] ) : null;
	$excerpt = array_key_exists( 'excerpt', $input ) ? mcp_site_tools_plain( $input['excerpt'], 1000 ) : null;
	if ( is_wp_error( $content ) ) {
		return $content;
	}

	$categories = array_key_exists( 'categories', $input ) ? mcp_site_tools_resolve_terms( 'category', (array) $input['categories'], false ) : null;
	$tags       = array_key_exists( 'tags', $input ) ? mcp_site_tools_resolve_terms( 'post_tag', (array) $input['tags'], true ) : null;
	if ( is_wp_error( $categories ) ) {
		return $categories;
	}
	if ( is_wp_error( $tags ) ) {
		return $tags;
	}

	$data = array( 'post_type' => $post_type );
	if ( $creating ) {
		$data['post_status'] = mcp_site_tools_status( $input );
		$data['post_author'] = get_current_user_id();
		$data['post_title']  = $title;
	} else {
		$data['ID'] = $post_id;
		if ( null !== $title ) {
			$data['post_title'] = $title;
		}
		if ( isset( $input['status'] ) ) {
			$data['post_status'] = mcp_site_tools_status( $input );
		}
	}
	if ( null !== $content ) {
		$data['post_content'] = $content;
	}
	if ( null !== $excerpt ) {
		$data['post_excerpt'] = $excerpt;
	}
	if ( array_key_exists( 'slug', $input ) ) {
		$data['post_name'] = sanitize_title( (string) $input['slug'] );
	}

	$result = $creating ? wp_insert_post( wp_slash( $data ), true ) : wp_update_post( wp_slash( $data ), true );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	$saved_id = (int) $result;
	$terms    = mcp_site_tools_apply_terms(
		$saved_id,
		array(
			'category' => $categories,
			'post_tag' => $tags,
		)
	);
	if ( is_wp_error( $terms ) ) {
		if ( $creating ) {
			wp_delete_post( $saved_id, true );
		}
		return $terms;
	}
	return mcp_site_tools_saved_payload( get_post( $saved_id ), false );
}

/**
 * @param array<string,mixed> $input Ability input.
 * @param int                 $post_id Existing site ID, or 0 when creating.
 * @return array<string,mixed>|\WP_Error
 */
function mcp_site_tools_save_site( $input, $post_id ) {
	$creating = 0 === $post_id;
	if ( ! $creating && ! mcp_site_tools_has_change( $input, array( 'title', 'url', 'summary', 'content', 'status', 'slug', 'categories', 'tags', 'order' ) ) ) {
		return new WP_Error( 'empty_update', '没有要修改的字段' );
	}

	$title = array_key_exists( 'title', $input ) ? mcp_site_tools_plain( $input['title'], 200 ) : null;
	if ( ( $creating || null !== $title ) && ( null === $title || '' === $title ) ) {
		return new WP_Error( 'bad_title', '名称不能为空' );
	}
	$url = null;
	if ( $creating || array_key_exists( 'url', $input ) ) {
		$url = mcp_site_tools_url( isset( $input['url'] ) ? (string) $input['url'] : '' );
		if ( is_wp_error( $url ) ) {
			return $url;
		}
		$owner = mcp_site_tools_link_owner( $url );
		if ( $owner && $owner !== $post_id ) {
			return new WP_Error( 'duplicate_url', '这个网址已经收录过' );
		}
	}
	$summary = array_key_exists( 'summary', $input ) ? mcp_site_tools_plain( $input['summary'], 500 ) : null;
	$content = array_key_exists( 'content', $input ) ? mcp_site_tools_html( $input['content'] ) : null;
	if ( is_wp_error( $content ) ) {
		return $content;
	}
	if ( isset( $input['order'] ) && ( (int) $input['order'] < 0 || (int) $input['order'] > 9999 ) ) {
		return new WP_Error( 'bad_order', '排序需要在 0 到 9999 之间' );
	}

	$categories = array_key_exists( 'categories', $input ) ? mcp_site_tools_resolve_terms( 'favorites', (array) $input['categories'], false ) : null;
	$tags       = array_key_exists( 'tags', $input ) ? mcp_site_tools_resolve_terms( 'sitetag', (array) $input['tags'], true ) : null;
	if ( is_wp_error( $categories ) ) {
		return $categories;
	}
	if ( is_wp_error( $tags ) ) {
		return $tags;
	}

	$data = array( 'post_type' => 'sites' );
	if ( $creating ) {
		$data['post_status']    = mcp_site_tools_status( $input );
		$data['post_author']    = get_current_user_id();
		$data['post_title']     = $title;
		$data['comment_status'] = 'open';
		$data['ping_status']    = 'closed';
	} else {
		$data['ID'] = $post_id;
		if ( null !== $title ) {
			$data['post_title'] = $title;
		}
		if ( isset( $input['status'] ) ) {
			$data['post_status'] = mcp_site_tools_status( $input );
		}
	}
	if ( null !== $content ) {
		$data['post_content'] = $content;
	}
	if ( array_key_exists( 'slug', $input ) ) {
		$data['post_name'] = sanitize_title( (string) $input['slug'] );
	}

	$result = $creating ? wp_insert_post( wp_slash( $data ), true ) : wp_update_post( wp_slash( $data ), true );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	$saved_id = (int) $result;
	if ( null !== $url ) {
		update_post_meta( $saved_id, '_sites_link', $url );
	}
	if ( $creating ) {
		update_post_meta( $saved_id, '_sites_type', 'sites' );
		update_post_meta( $saved_id, '_sites_order', isset( $input['order'] ) ? (string) (int) $input['order'] : '0' );
	} elseif ( isset( $input['order'] ) ) {
		update_post_meta( $saved_id, '_sites_order', (string) (int) $input['order'] );
	}
	if ( null !== $summary ) {
		update_post_meta( $saved_id, '_sites_sescribe', $summary );
	}
	$terms = mcp_site_tools_apply_terms(
		$saved_id,
		array(
			'favorites' => $categories,
			'sitetag'   => $tags,
		)
	);
	if ( is_wp_error( $terms ) ) {
		if ( $creating ) {
			wp_delete_post( $saved_id, true );
		}
		return $terms;
	}
	return mcp_site_tools_saved_payload( get_post( $saved_id ), true );
}

/**
 * @param string              $post_type Post type slug.
 * @param array<string,mixed> $input Ability input.
 * @return array<string,mixed>
 */
function mcp_site_tools_find( $post_type, $input ) {
	$search = isset( $input['search'] ) ? trim( (string) $input['search'] ) : '';
	$search = function_exists( 'mb_substr' ) ? mb_substr( $search, 0, 100 ) : substr( $search, 0, 100 );
	$limit  = isset( $input['limit'] ) ? (int) $input['limit'] : 10;
	$limit  = max( 1, min( 20, $limit ) );

	$ids = array();
	$query = new WP_Query(
		array(
			'post_type'      => $post_type,
			'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
			'posts_per_page' => $limit,
			's'              => $search,
			'orderby'        => 'modified',
			'order'          => 'DESC',
			'fields'         => 'ids',
		)
	);
	foreach ( $query->posts as $post_id ) {
		$ids[] = (int) $post_id;
	}
	if ( 'sites' === $post_type && '' !== $search ) {
		$by_url = new WP_Query(
			array(
				'post_type'      => 'sites',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => $limit,
				'orderby'        => 'modified',
				'order'          => 'DESC',
				'fields'         => 'ids',
				'meta_query'     => array(
					array(
						'key'     => '_sites_link',
						'value'   => $search,
						'compare' => 'LIKE',
					),
				),
			)
		);
		foreach ( $by_url->posts as $post_id ) {
			$ids[] = (int) $post_id;
		}
	}

	$items = array();
	foreach ( array_values( array_unique( $ids ) ) as $post_id ) {
		if ( count( $items ) >= $limit ) {
			break;
		}
		$post = get_post( $post_id );
		if ( ! $post || ! current_user_can( 'edit_post', $post_id ) ) {
			continue;
		}
		$item = array(
			'id'     => $post_id,
			'title'  => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
			'status' => $post->post_status,
			'url'    => 'sites' === $post_type ? (string) get_post_meta( $post_id, '_sites_link', true ) : (string) get_permalink( $post ),
			'date'   => $post->post_modified,
		);
		if ( 'sites' === $post_type ) {
			$item['permalink'] = (string) get_permalink( $post );
			$item['summary']   = (string) get_post_meta( $post_id, '_sites_sescribe', true );
		}
		$items[] = $item;
	}
	return array( 'items' => $items );
}

/**
 * @param array<string,mixed> $input Ability input.
 * @param string[]            $keys Field names that count as a change.
 */
function mcp_site_tools_has_change( $input, $keys ) {
	foreach ( $keys as $key ) {
		if ( array_key_exists( $key, $input ) ) {
			return true;
		}
	}
	return false;
}

/**
 * @param mixed $value Raw text.
 * @param int   $max Maximum characters.
 */
function mcp_site_tools_plain( $value, $max ) {
	$text = trim( sanitize_text_field( (string) $value ) );
	if ( function_exists( 'mb_substr' ) ) {
		return mb_substr( $text, 0, $max );
	}
	return substr( $text, 0, $max );
}

/**
 * @param mixed $value Raw HTML.
 * @return string|\WP_Error
 */
function mcp_site_tools_html( $value ) {
	$html = str_replace( "\0", '', (string) $value );
	if ( strlen( $html ) > 200000 ) {
		return new WP_Error( 'too_large', '正文超过 20 万字节' );
	}
	return $html;
}

/**
 * @param string $url External URL.
 * @return string|\WP_Error
 */
function mcp_site_tools_url( $url ) {
	$url   = trim( $url );
	$clean = esc_url_raw( $url );
	if ( ! preg_match( '#^https?://#i', $clean ) ) {
		return new WP_Error( 'bad_url', '网址必须以 http:// 或 https:// 开头' );
	}
	return $clean;
}

/**
 * Find an existing site entry with the same external URL.
 *
 * @param string $url Normalized URL.
 */
function mcp_site_tools_link_owner( $url ) {
	global $wpdb;
	$bare   = untrailingslashit( (string) preg_replace( '#^https?://#i', '', $url ) );
	$values = array_values(
		array_unique(
			array(
				$url,
				untrailingslashit( $url ),
				trailingslashit( $url ),
				'http://' . $bare,
				'https://' . $bare,
				'http://' . $bare . '/',
				'https://' . $bare . '/',
			)
		)
	);
	$slots  = implode( ',', array_fill( 0, count( $values ), '%s' ) );
	$sql    = $wpdb->prepare(
		"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_sites_link' AND meta_value IN ($slots) LIMIT 1",
		$values
	);
	$found  = $wpdb->get_var( $sql );
	return $found ? (int) $found : 0;
}

/**
 * @param string   $taxonomy Taxonomy name.
 * @param string[] $names Term names or numeric IDs.
 * @param bool     $create Whether missing names may be created.
 * @return int[]|\WP_Error
 */
function mcp_site_tools_resolve_terms( $taxonomy, $names, $create ) {
	$ids = array();
	foreach ( $names as $name ) {
		$name = trim( sanitize_text_field( (string) $name ) );
		if ( '' === $name ) {
			continue;
		}
		if ( ctype_digit( $name ) ) {
			$term = get_term( (int) $name, $taxonomy );
		} else {
			$term = get_term_by( 'name', $name, $taxonomy );
		}
		if ( ! $term || is_wp_error( $term ) ) {
			if ( ! $create || ctype_digit( $name ) ) {
				return new WP_Error( 'unknown_term', sprintf( '分类或标签不存在：%s', $name ) );
			}
			$created = wp_insert_term( $name, $taxonomy );
			if ( is_wp_error( $created ) ) {
				return $created;
			}
			$ids[] = (int) $created['term_id'];
			continue;
		}
		$ids[] = (int) $term->term_id;
	}
	return $ids;
}

/**
 * @param int               $post_id Post ID.
 * @param array<string,int[]|null> $groups Taxonomy to term IDs. Null means leave unchanged.
 * @return true|\WP_Error
 */
function mcp_site_tools_apply_terms( $post_id, $groups ) {
	foreach ( $groups as $taxonomy => $ids ) {
		if ( null === $ids ) {
			continue;
		}
		$result = wp_set_object_terms( $post_id, $ids, $taxonomy, false );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
	}
	return true;
}

/**
 * @return array<string,mixed>
 */
function mcp_site_tools_get_input_schema() {
	return array(
		'type'                 => 'object',
		'properties'           => array(
			'id' => array(
				'type'        => 'integer',
				'description' => '文章编号或网址编号',
			),
		),
		'required'             => array( 'id' ),
		'additionalProperties' => false,
	);
}

/**
 * @param bool $site Whether the record is a site entry.
 * @return array<string,mixed>
 */
function mcp_site_tools_get_output_schema( $site ) {
	$properties = array(
		'id'         => array( 'type' => 'integer' ),
		'title'      => array( 'type' => 'string' ),
		'content'    => array( 'type' => 'string' ),
		'status'     => array( 'type' => 'string' ),
		'slug'       => array( 'type' => 'string' ),
		'url'        => array( 'type' => 'string' ),
		'edit_url'   => array( 'type' => 'string' ),
		'categories' => array(
			'type'  => 'array',
			'items' => array( 'type' => 'string' ),
		),
		'tags'       => array(
			'type'  => 'array',
			'items' => array( 'type' => 'string' ),
		),
	);
	if ( $site ) {
		$properties['summary']   = array( 'type' => 'string' );
		$properties['permalink'] = array( 'type' => 'string' );
		$properties['order']     = array( 'type' => 'integer' );
	} else {
		$properties['excerpt'] = array( 'type' => 'string' );
	}
	return array(
		'type'                 => 'object',
		'properties'           => $properties,
		'required'             => array_keys( $properties ),
		'additionalProperties' => false,
	);
}

/**
 * Read one post or site entry.
 *
 * @param string $post_type Expected post type.
 * @param int    $post_id Post ID.
 * @return array<string,mixed>|\WP_Error
 */
function mcp_site_tools_get( $post_type, $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post || $post->post_type !== $post_type ) {
		return new WP_Error( 'not_found', '没有找到要读取的内容' );
	}
	$categories = 'sites' === $post_type ? 'favorites' : 'category';
	$tags       = 'sites' === $post_type ? 'sitetag' : 'post_tag';
	$record     = array(
		'id'         => (int) $post->ID,
		'title'      => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
		'content'    => (string) $post->post_content,
		'status'     => $post->post_status,
		'slug'       => (string) $post->post_name,
		'url'        => 'sites' === $post_type ? (string) get_post_meta( $post->ID, '_sites_link', true ) : (string) get_permalink( $post ),
		'edit_url'   => (string) get_edit_post_link( $post->ID, 'raw' ),
		'categories' => mcp_site_tools_term_names( $post->ID, $categories ),
		'tags'       => mcp_site_tools_term_names( $post->ID, $tags ),
	);
	if ( 'sites' === $post_type ) {
		$record['summary']   = (string) get_post_meta( $post->ID, '_sites_sescribe', true );
		$record['permalink'] = (string) get_permalink( $post );
		$record['order']     = (int) get_post_meta( $post->ID, '_sites_order', true );
	} else {
		$record['excerpt'] = (string) $post->post_excerpt;
	}
	return $record;
}

/**
 * @param int    $post_id Post ID.
 * @param string $taxonomy Taxonomy name.
 * @return string[]
 */
function mcp_site_tools_term_names( $post_id, $taxonomy ) {
	$terms = get_the_terms( $post_id, $taxonomy );
	if ( ! is_array( $terms ) ) {
		return array();
	}
	$names = array();
	foreach ( $terms as $term ) {
		$names[] = html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' );
	}
	return $names;
}

/**
 * @param WP_Post $post Saved post.
 * @param bool    $site Whether this is a site entry.
 * @return array<string,mixed>
 */
function mcp_site_tools_saved_payload( $post, $site ) {
	$payload = array(
		'id'       => (int) $post->ID,
		'title'    => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
		'status'   => $post->post_status,
		'url'      => $site ? (string) get_post_meta( $post->ID, '_sites_link', true ) : (string) get_permalink( $post ),
		'edit_url' => (string) get_edit_post_link( $post->ID, 'raw' ),
	);
	if ( $site ) {
		$payload['permalink'] = (string) get_permalink( $post );
	}
	return $payload;
}
