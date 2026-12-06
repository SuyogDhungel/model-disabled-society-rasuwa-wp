<?php
/**
 * NGO Essentials for Model Disabled Society Rasuwa (Namuna Apanga Samaj Rasuwa)
 *
 * - Enables accessible Word (.doc / .docx) and PDF document uploads
 * - Registers Resource Library (ngo_document) CPT + [ngo_documents] accessible list/table
 * - Enqueues Inter + Noto Sans Devanagari fonts for English & Nepali
 * - Fixed 1200x675 social share image + WhatsApp/Facebook og:image:secure_url
 * - Content paragraph normalizer + Backend Admin Accessibility & Document Guide
 *
 * @package Rasuwa_NGO_Essentials
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 1. Allow Word (.doc, .docx) uploads in Media Library alongside PDF.
 */
add_filter(
	'upload_mimes',
	function ( $mimes ) {
		$mimes['doc']  = 'application/msword';
		$mimes['docx'] = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
		return $mimes;
	}
);

/**
 * 2. Enqueue Inter + Noto Sans Devanagari for crisp bilingual EN/NE typography.
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style(
			'ngo-bilingual-fonts',
			'https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&family=Noto+Sans+Devanagari:wght@400;600;700&display=swap',
			array(),
			null
		);
	}
);

/**
 * 3. Fixed 1200x675 (16:9) social/editorial image size + WhatsApp/FB og:image:secure_url.
 */
add_action(
	'after_setup_theme',
	function () {
		add_image_size( 'ngo-social-1200x675', 1200, 675, true );
	}
);

add_filter(
	'the_seo_framework_og_image_args',
	function ( $args ) {
		$args['size'] = 'ngo-social-1200x675';
		return $args;
	}
);

add_action(
	'wp_head',
	function () {
		$tsf      = get_option( 'autodescription-settings', array() );
		$fallback = ! empty( $tsf['homepage_social_image_url'] ) ? $tsf['homepage_social_image_url'] : '';
		$img_url  = '';
		if ( is_singular() && has_post_thumbnail() ) {
			$img_url = get_the_post_thumbnail_url( get_queried_object_id(), 'ngo-social-1200x675' ) ?: get_the_post_thumbnail_url( get_queried_object_id(), 'full' );
		}
		if ( ! $img_url ) {
			$img_url = $fallback;
		}
		if ( $img_url ) {
			$secure_url = is_ssl() ? preg_replace( '#^http://#i', 'https://', $img_url ) : $img_url;
			echo '<meta property="og:image:secure_url" content="' . esc_url( $secure_url ) . '" />' . "\n";
		}
	},
	5
);

/**
 * 4. Register Resource Library (ngo_document) CPT + Taxonomies for Word/PDF publications.
 */
add_action(
	'init',
	function () {
		register_post_type(
			'ngo_document',
			array(
				'labels'       => array(
					'name'          => __( 'Documents & Publications', 'rasuwa-ngo' ),
					'singular_name' => __( 'Document', 'rasuwa-ngo' ),
					'add_new_item'  => __( 'Add New Document (PDF / Word)', 'rasuwa-ngo' ),
					'edit_item'     => __( 'Edit Document', 'rasuwa-ngo' ),
				),
				'public'       => true,
				'has_archive'  => true,
				'rewrite'      => array( 'slug' => 'documents' ),
				'menu_icon'    => 'dashicons-media-document',
				'show_in_rest' => true,
				'supports'     => array( 'title', 'editor', 'excerpt', 'custom-fields' ),
			)
		);

		register_taxonomy(
			'ngo_doc_type',
			'ngo_document',
			array(
				'label'        => __( 'Document Type', 'rasuwa-ngo' ),
				'public'       => true,
				'hierarchical' => true,
				'show_in_rest' => true,
				'rewrite'      => array( 'slug' => 'document-type' ),
			)
		);
	}
);

/**
 * Meta box for attaching PDF + Accessible Word (.docx) file URLs to each Document.
 */
add_action(
	'add_meta_boxes',
	function () {
		add_meta_box(
			'ngo_document_files',
			__( 'Document Files (PDF & Accessible Word Alternative)', 'rasuwa-ngo' ),
			function ( $post ) {
				wp_nonce_field( 'ngo_doc_files_save', 'ngo_doc_files_nonce' );
				$pdf_url  = get_post_meta( $post->ID, '_ngo_pdf_url', true );
				$docx_url = get_post_meta( $post->ID, '_ngo_docx_url', true );
				$doc_year = get_post_meta( $post->ID, '_ngo_doc_year', true );
				$doc_lang = get_post_meta( $post->ID, '_ngo_doc_lang', true ) ?: 'en';
				?>
				<p>
					<label for="ngo_doc_year"><strong><?php esc_html_e( 'Year (e.g. 2082 B.S. / 2026):', 'rasuwa-ngo' ); ?></strong></label><br>
					<input type="text" id="ngo_doc_year" name="ngo_doc_year" value="<?php echo esc_attr( $doc_year ); ?>" class="regular-text">
				</p>
				<p>
					<label for="ngo_doc_lang"><strong><?php esc_html_e( 'Document Language:', 'rasuwa-ngo' ); ?></strong></label><br>
					<select id="ngo_doc_lang" name="ngo_doc_lang">
						<option value="en" <?php selected( $doc_lang, 'en' ); ?>>English</option>
						<option value="ne" <?php selected( $doc_lang, 'ne' ); ?>>नेपाली (Nepali)</option>
						<option value="bilingual" <?php selected( $doc_lang, 'bilingual' ); ?>>Bilingual (EN / NE)</option>
					</select>
				</p>
				<p>
					<label for="ngo_pdf_url"><strong><?php esc_html_e( 'PDF File URL (upload via Media Library and paste URL):', 'rasuwa-ngo' ); ?></strong></label><br>
					<input type="url" id="ngo_pdf_url" name="ngo_pdf_url" value="<?php echo esc_attr( $pdf_url ); ?>" class="large-text">
				</p>
				<p>
					<label for="ngo_docx_url"><strong><?php esc_html_e( 'Accessible Word (.doc/.docx) URL (recommended whenever PDF is scanned):', 'rasuwa-ngo' ); ?></strong></label><br>
					<input type="url" id="ngo_docx_url" name="ngo_docx_url" value="<?php echo esc_attr( $docx_url ); ?>" class="large-text">
				</p>
				<?php
			},
			'ngo_document',
			'normal',
			'high'
		);
	}
);

add_action(
	'save_post_ngo_document',
	function ( $post_id ) {
		if ( ! isset( $_POST['ngo_doc_files_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ngo_doc_files_nonce'] ) ), 'ngo_doc_files_save' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, '_ngo_doc_year', sanitize_text_field( wp_unslash( $_POST['ngo_doc_year'] ?? '' ) ) );
		update_post_meta( $post_id, '_ngo_doc_lang', sanitize_text_field( wp_unslash( $_POST['ngo_doc_lang'] ?? 'en' ) ) );
		update_post_meta( $post_id, '_ngo_pdf_url', esc_url_raw( wp_unslash( $_POST['ngo_pdf_url'] ?? '' ) ) );
		update_post_meta( $post_id, '_ngo_docx_url', esc_url_raw( wp_unslash( $_POST['ngo_docx_url'] ?? '' ) ) );
	}
);

/**
 * 5. Accessible [ngo_documents] Shortcode for Resource Library page.
 */
add_shortcode(
	'ngo_documents',
	function () {
		$q = new WP_Query(
			array(
				'post_type'      => 'ngo_document',
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
		if ( ! $q->have_posts() ) {
			return '<p>' . esc_html__( 'No public documents have been uploaded yet. Staff can upload PDF and Word (.docx) publications under Documents & Publications in the admin panel.', 'rasuwa-ngo' ) . '</p>';
		}
		ob_start();
		echo '<div class="ngo-doc-list" role="region" aria-label="' . esc_attr__( 'Downloadable documents', 'rasuwa-ngo' ) . '">';
		while ( $q->have_posts() ) {
			$q->the_post();
			$id       = get_the_ID();
			$pdf_url  = get_post_meta( $id, '_ngo_pdf_url', true );
			$docx_url = get_post_meta( $id, '_ngo_docx_url', true );
			$year     = get_post_meta( $id, '_ngo_doc_year', true );
			$lang     = get_post_meta( $id, '_ngo_doc_lang', true ) ?: 'en';
			$types    = wp_get_post_terms( $id, 'ngo_doc_type', array( 'fields' => 'names' ) );
			echo '<article class="ngo-doc-item">';
			echo '<h3><a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a></h3>';
			echo '<p class="ngo-doc-meta">';
			if ( ! empty( $types ) && ! is_wp_error( $types ) ) {
				echo '<span>' . esc_html( implode( ', ', $types ) ) . '</span> &bull; ';
			}
			if ( $year ) {
				echo '<span>' . esc_html( $year ) . '</span> &bull; ';
			}
			echo '<span>' . esc_html( strtoupper( $lang ) ) . '</span>';
			echo '</p>';
			if ( has_excerpt() ) {
				echo '<p>' . esc_html( get_the_excerpt() ) . '</p>';
			}
			echo '<p class="ngo-doc-actions">';
			if ( $pdf_url ) {
				echo '<a class="button" href="' . esc_url( $pdf_url ) . '" download>' . esc_html( sprintf( __( 'Download %s (PDF)', 'rasuwa-ngo' ), get_the_title() ) ) . '</a> ';
			}
			if ( $docx_url ) {
				echo '<a class="button secondary" href="' . esc_url( $docx_url ) . '" download>' . esc_html( sprintf( __( 'Download %s (Accessible Word .docx)', 'rasuwa-ngo' ), get_the_title() ) ) . '</a>';
			}
			echo '</p>';
			echo '</article>';
		}
		echo '</div>';
		wp_reset_postdata();
		return ob_get_clean();
	}
);

/**
 * 5c. Accessible [ngo_notices] Shortcode for Homepage & Notices page.
 */
add_shortcode(
	'ngo_notices',
	function ( $atts ) {
		$atts = shortcode_atts( array( 'count' => 4 ), $atts );
		$cat  = get_category_by_slug( 'notices' );
		if ( ! $cat ) {
			return '<p>' . esc_html__( 'No notices published yet.', 'rasuwa-ngo' ) . '</p>';
		}
		$q = new WP_Query(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'cat'                 => $cat->term_id,
				'posts_per_page'      => absint( $atts['count'] ),
				'ignore_sticky_posts' => true,
			)
		);
		if ( ! $q->have_posts() ) {
			return '<p>' . esc_html__( 'No current notices or calls at this time.', 'rasuwa-ngo' ) . '</p>';
		}
		ob_start();
		echo '<ul class="ngo-notice-list">';
		while ( $q->have_posts() ) {
			$q->the_post();
			echo '<li><a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a> <span class="ngo-notice-date">(' . esc_html( get_the_date() ) . ')</span></li>';
		}
		echo '</ul>';
		wp_reset_postdata();
		return ob_get_clean();
	}
);

/**
 * 5b. Accessible [ngo_activities] Shortcode for Homepage & Activities Grid (guaranteed 16:9 photos).
 */
add_shortcode(
	'ngo_activities',
	function ( $atts ) {
		$atts = shortcode_atts( array( 'count' => 4 ), $atts );
		$q    = new WP_Query(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'posts_per_page'      => absint( $atts['count'] ),
				'ignore_sticky_posts' => true,
				'orderby'             => 'date',
				'order'               => 'DESC',
			)
		);
		if ( ! $q->have_posts() ) {
			return '<p>' . esc_html__( 'No activities published yet.', 'rasuwa-ngo' ) . '</p>';
		}
		ob_start();
		echo '<div class="ngo-activities-grid">';
		while ( $q->have_posts() ) {
			$q->the_post();
			$thumb = get_the_post_thumbnail( get_the_ID(), 'medium_large', array( 'class' => 'ngo-activity-img', 'loading' => 'lazy' ) );
			echo '<article class="ngo-activity-card">';
			if ( $thumb ) {
				echo '<a class="ngo-activity-thumb" href="' . esc_url( get_permalink() ) . '" tabindex="-1" aria-hidden="true">' . $thumb . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '<div class="ngo-activity-body">';
			echo '<span class="ngo-activity-date"><time datetime="' . esc_attr( get_the_date( DATE_W3C ) ) . '">' . esc_html( get_the_date() ) . '</time></span>';
			echo '<h3 class="ngo-activity-title"><a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a></h3>';
			if ( has_excerpt() ) {
				echo '<p class="ngo-activity-excerpt">' . esc_html( get_the_excerpt() ) . '</p>';
			}
			echo '</div></article>';
		}
		echo '</div>';
		wp_reset_postdata();
		return ob_get_clean();
	}
);

/**
 * 5c. Accessible [ngo_notices] Shortcode for Homepage & Notices page.
 */
add_shortcode(
	'ngo_notices',
	function ( $atts ) {
		$atts = shortcode_atts( array( 'count' => 4 ), $atts );
		$cat  = get_category_by_slug( 'notices' );
		if ( ! $cat ) {
			return '<p>' . esc_html__( 'No notices published yet.', 'rasuwa-ngo' ) . '</p>';
		}
		$q = new WP_Query(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'cat'                 => $cat->term_id,
				'posts_per_page'      => absint( $atts['count'] ),
				'ignore_sticky_posts' => true,
			)
		);
		if ( ! $q->have_posts() ) {
			return '<p>' . esc_html__( 'No current notices or calls at this time.', 'rasuwa-ngo' ) . '</p>';
		}
		ob_start();
		echo '<ul class="ngo-notice-list">';
		while ( $q->have_posts() ) {
			$q->the_post();
			echo '<li><a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a> <span class="ngo-notice-date">(' . esc_html( get_the_date() ) . ')</span></li>';
		}
		echo '</ul>';
		wp_reset_postdata();
		return ob_get_clean();
	}
);

/**
 * 6. Normalize messy/empty paragraphs for consistent article/page spacing.
 */
add_filter(
	'the_content',
	function ( $content ) {
		if ( is_admin() || empty( $content ) ) {
			return $content;
		}
		$content = preg_replace( '#<p>(?:\s|&nbsp;|<br\s*/?>)*</p>#i', '', $content );
		$content = preg_replace( '#(?:<br\s*/?>\s*){2,}#i', '</p><p>', $content );
		return $content;
	},
	20
);

/**
 * 7. Backend Admin Accessibility & NGO Document Guide.
 */
add_action(
	'wp_dashboard_setup',
	function () {
		wp_add_dashboard_widget(
			'ngo_a11y_admin_guide',
			__( 'NGO Accessibility & Document Upload Guide (WCAG 2.2 AA)', 'rasuwa-ngo' ),
			function () {
				?>
				<p><?php esc_html_e( 'Model Disabled Society Rasuwa (Namuna Apanga Samaj Rasuwa) — Admin Guide:', 'rasuwa-ngo' ); ?></p>
				<ul style="list-style:disc;padding-left:1.25rem;">
					<li><strong><?php esc_html_e( 'Word & PDF Documents:', 'rasuwa-ngo' ); ?></strong> <?php esc_html_e( 'Go to Documents & Publications -> Add New. Both .pdf and .doc/.docx uploads are enabled. Whenever uploading a scanned PDF, always attach an accessible Word (.docx) alternative.', 'rasuwa-ngo' ); ?></li>
					<li><strong><?php esc_html_e( 'Activity Photos:', 'rasuwa-ngo' ); ?></strong> <?php esc_html_e( 'Always enter descriptive Alternative Text in the Media Library for every fieldwork/activity photo.', 'rasuwa-ngo' ); ?></li>
					<li><strong><?php esc_html_e( 'Bilingual Pages (Polylang):', 'rasuwa-ngo' ); ?></strong> <?php esc_html_e( 'Use Languages -> Setup to manage English and नेपाली (Nepali) translations.', 'rasuwa-ngo' ); ?></li>
					<li><strong><?php esc_html_e( 'Keyboard Shortcuts:', 'rasuwa-ngo' ); ?></strong> <?php esc_html_e( 'Press Alt+Shift+H (Windows) or Control+Option+H (Mac) inside the Block Editor.', 'rasuwa-ngo' ); ?></li>
				</ul>
				<?php
			}
		);
	}
);

add_action(
	'admin_head',
	function () {
		echo '<style>
			#wpadminbar *:focus-visible, #adminmenu a:focus-visible, .wrap a:focus-visible, .wrap button:focus-visible, .wrap input:focus-visible, .wrap select:focus-visible, .wrap textarea:focus-visible {
				outline: 3px solid #b54708 !important;
				outline-offset: 2px !important;
			}
		</style>';
	}
);
