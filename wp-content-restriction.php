<?php
/**
 * Plugin Name:       WP Content Restriction
 * Plugin URI:        https://github.com/Azanumer/wp-content-restriction
 * Description:       Restrict whole posts — or just part of a post with [restricted] — to chosen user roles. Everyone else sees a teaser and a login prompt. No membership plugin needed.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Azanumer
 * Author URI:        https://github.com/Azanumer
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-content-restriction
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'WCR_VERSION', '1.0.0' );
define( 'WCR_META_ROLES', '_wcr_roles' );
define( 'WCR_META_TEASER', '_wcr_teaser' );

/**
 * Does the current user hold at least one of the given roles?
 *
 * @param string[] $roles Role slugs.
 * @return bool
 */
function wcr_user_has_role( $roles ) {
    if ( empty( $roles ) ) {
        return true;
    }

    $user = wp_get_current_user();
    if ( 0 === $user->ID ) {
        return false;
    }

    return (bool) array_intersect( (array) $user->roles, $roles );
}

/**
 * Roles a post is restricted to (empty = unrestricted).
 *
 * @param int $post_id Post ID.
 * @return string[]
 */
function wcr_post_roles( $post_id ) {
    $roles = get_post_meta( $post_id, WCR_META_ROLES, true );
    if ( ! is_array( $roles ) ) {
        return array();
    }

    return array_values( array_filter( array_map( 'sanitize_key', $roles ) ) );
}

/**
 * Can the current user view this post?
 *
 * @param int $post_id Post ID.
 * @return bool
 */
function wcr_can_view_post( $post_id ) {
    $roles = wcr_post_roles( $post_id );
    if ( empty( $roles ) ) {
        return true;
    }

    // Administrators always see everything.
    if ( current_user_can( 'manage_options' ) ) {
        return true;
    }

    return wcr_user_has_role( $roles );
}

/**
 * Teaser shown to visitors who cannot view a restricted post.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function wcr_teaser_html( $post_id ) {
    $teaser = get_post_meta( $post_id, WCR_META_TEASER, true );
    if ( '' === trim( (string) $teaser ) ) {
        $teaser = __( 'This content is for members only.', 'wp-content-restriction' );
    }

    $login_url = wp_login_url( get_permalink( $post_id ) );

    return '<div class="wcr-restricted">'
        . '<p>' . esc_html( $teaser ) . '</p>'
        . '<p><a href="' . esc_url( $login_url ) . '">' . esc_html__( 'Log in to view this content', 'wp-content-restriction' ) . '</a></p>'
        . '</div>';
}

/**
 * Replace the content of restricted posts for visitors who cannot view them.
 *
 * @param string $content Post content.
 * @return string
 */
function wcr_filter_the_content( $content ) {
    if ( ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
        return $content;
    }

    $post_id = get_the_ID();
    if ( ! $post_id || wcr_can_view_post( $post_id ) ) {
        return $content;
    }

    return wcr_teaser_html( $post_id );
}
add_filter( 'the_content', 'wcr_filter_the_content', 5 );

/**
 * Hide restricted posts from archives and search for logged-out visitors.
 *
 * For logged-in users without the role, the single view shows the teaser
 * (the archive still lists the post, so they can discover it exists).
 *
 * @param WP_Query $query Query object.
 * @return void
 */
function wcr_filter_pre_get_posts( $query ) {
    if ( is_admin() || ! $query->is_main_query() || is_user_logged_in() ) {
        return;
    }
    if ( ! ( $query->is_archive() || $query->is_search() || $query->is_home() ) ) {
        return;
    }

    // Exclude any post that carries a roles restriction.
    $meta_query = (array) $query->get( 'meta_query' );
    $meta_query[] = array(
        'key'     => WCR_META_ROLES,
        'compare' => 'NOT EXISTS',
    );
    $query->set( 'meta_query', $meta_query );
}
add_action( 'pre_get_posts', 'wcr_filter_pre_get_posts' );

/**
 * [restricted] shortcode — show inner content only to the given roles.
 *
 * Usage: [restricted roles="subscriber,customer"]Members-only text.[/restricted]
 * No roles attribute = any logged-in user. Optional teaser attribute overrides
 * the default message for visitors who cannot see the content.
 *
 * @param array  $atts    Shortcode attributes.
 * @param string $content Enclosed content.
 * @return string
 */
function wcr_shortcode_restricted( $atts, $content = '' ) {
    $atts = shortcode_atts(
        array(
            'roles'  => '',
            'teaser' => '',
        ),
        $atts,
        'restricted'
    );

    $roles = array();
    if ( '' !== trim( $atts['roles'] ) ) {
        $roles = array_values( array_filter( array_map( 'sanitize_key', explode( ',', $atts['roles'] ) ) ) );
    }

    if ( empty( $roles ) ) {
        $allowed = is_user_logged_in();
    } else {
        $allowed = wcr_user_has_role( $roles );
    }

    if ( $allowed ) {
        return do_shortcode( $content );
    }

    $teaser = '' !== trim( $atts['teaser'] )
        ? $atts['teaser']
        : __( 'This section is for members only. Please log in to view it.', 'wp-content-restriction' );

    return '<div class="wcr-restricted"><p>' . esc_html( $teaser ) . '</p></div>';
}
add_shortcode( 'restricted', 'wcr_shortcode_restricted' );

/**
 * Add the restriction meta box to posts and pages.
 *
 * @return void
 */
function wcr_add_meta_box() {
    $post_types = apply_filters( 'wcr_post_types', array( 'post', 'page' ) );

    foreach ( $post_types as $post_type ) {
        add_meta_box(
            'wcr-restriction',
            __( 'Content Restriction', 'wp-content-restriction' ),
            'wcr_meta_box_html',
            $post_type,
            'side',
            'default'
        );
    }
}
add_action( 'add_meta_boxes', 'wcr_add_meta_box' );

/**
 * Render the restriction meta box.
 *
 * @param WP_Post $post Post object.
 * @return void
 */
function wcr_meta_box_html( $post ) {
    wp_nonce_field( 'wcr_save_meta', '_wcr_nonce' );

    $roles        = wcr_post_roles( $post->ID );
    $teaser       = get_post_meta( $post->ID, WCR_META_TEASER, true );
    $all_roles    = wp_roles()->roles;
    $editable     = get_editable_roles();
    ?>
    <p>
        <label for="wcr-roles"><?php esc_html_e( 'Restrict this post to these roles (leave empty for everyone):', 'wp-content-restriction' ); ?></label><br />
        <select id="wcr-roles" name="wcr_roles[]" multiple size="5" style="width:100%;">
            <?php foreach ( $all_roles as $slug => $role ) : ?>
                <?php if ( ! isset( $editable[ $slug ] ) && 'administrator' !== $slug ) {
                    continue;
                } ?>
                <option value="<?php echo esc_attr( $slug ); ?>" <?php selected( in_array( $slug, $roles, true ) ); ?>><?php echo esc_html( translate_user_role( $role['name'] ) ); ?></option>
            <?php endforeach; ?>
        </select>
    </p>
    <p>
        <label for="wcr-teaser"><?php esc_html_e( 'Teaser shown to visitors who cannot view this post:', 'wp-content-restriction' ); ?></label><br />
        <textarea id="wcr-teaser" name="wcr_teaser" rows="3" style="width:100%;"><?php echo esc_textarea( (string) $teaser ); ?></textarea>
    </p>
    <p class="description"><?php esc_html_e( 'Administrators always see the full post. Logged-out visitors never see restricted posts in archives or search.', 'wp-content-restriction' ); ?></p>
    <?php
}

/**
 * Save the restriction meta box.
 *
 * @param int $post_id Post ID.
 * @return void
 */
function wcr_save_meta_box( $post_id ) {
    if ( ! isset( $_POST['_wcr_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wcr_nonce'] ) ), 'wcr_save_meta' ) ) {
        return;
    }
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    $roles = array();
    if ( isset( $_POST['wcr_roles'] ) && is_array( $_POST['wcr_roles'] ) ) {
        $all_roles = array_keys( wp_roles()->roles );
        foreach ( $_POST['wcr_roles'] as $role ) {
            $role = sanitize_key( wp_unslash( $role ) );
            if ( in_array( $role, $all_roles, true ) ) {
                $roles[] = $role;
            }
        }
    }

    if ( empty( $roles ) ) {
        delete_post_meta( $post_id, WCR_META_ROLES );
    } else {
        update_post_meta( $post_id, WCR_META_ROLES, $roles );
    }

    $teaser = isset( $_POST['wcr_teaser'] ) ? sanitize_textarea_field( wp_unslash( $_POST['wcr_teaser'] ) ) : '';
    if ( '' === trim( $teaser ) ) {
        delete_post_meta( $post_id, WCR_META_TEASER );
    } else {
        update_post_meta( $post_id, WCR_META_TEASER, $teaser );
    }
}
add_action( 'save_post', 'wcr_save_meta_box' );
