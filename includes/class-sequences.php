<?php
defined( 'ABSPATH' ) || exit;

/**
 * Image sequences: upload a ZIP of numbered frames (webp, jpg, png or avif),
 * store them under uploads/membrayn-motion/sequences/<id>/ and let the
 * Image Sequence widget pick one.
 *
 * Managed on Settings > Membrayn Motion.
 */
class Membrayn_Motion_Sequences {

	const OPTION     = 'membrayn_motion_sequences';
	const MAX_FRAMES = 500;
	const MAX_FRAME  = 5242880;   // 5 MB per frame.
	const MAX_TOTAL  = 209715200; // 200 MB per sequence.

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_post_membrayn_motion_upload_sequence', array( $this, 'handle_upload' ) );
		add_action( 'admin_post_membrayn_motion_delete_sequence', array( $this, 'handle_delete' ) );
		add_action( 'admin_notices', array( $this, 'notices' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Data                                                                */
	/* ------------------------------------------------------------------ */

	public static function all() {
		$all = get_option( self::OPTION, array() );
		return is_array( $all ) ? $all : array();
	}

	public static function get( $id ) {
		$all = self::all();
		return isset( $all[ $id ] ) ? $all[ $id ] : null;
	}

	public static function choices() {
		$choices = array( '' => __( 'Select a sequence', 'membrayn-motion' ) );
		foreach ( self::all() as $id => $meta ) {
			$choices[ $id ] = sprintf(
				/* translators: 1: sequence title, 2: number of frames */
				__( '%1$s (%2$d frames)', 'membrayn-motion' ),
				$meta['title'],
				(int) $meta['count']
			);
		}
		return $choices;
	}

	public static function base_dir() {
		$u = wp_upload_dir();
		return trailingslashit( $u['basedir'] ) . 'membrayn-motion/sequences';
	}

	public static function base_url( $id ) {
		$u = wp_upload_dir();
		return trailingslashit( set_url_scheme( $u['baseurl'] ) ) . 'membrayn-motion/sequences/' . rawurlencode( $id ) . '/';
	}

	/* ------------------------------------------------------------------ */
	/* Upload                                                              */
	/* ------------------------------------------------------------------ */

	public function handle_upload() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'membrayn-motion' ), 403 );
		}
		check_admin_referer( 'membrayn_motion_upload_sequence' );

		$result = $this->process_upload();
		if ( is_wp_error( $result ) ) {
			$args = array( 'mbm_msg' => 'error', 'mbm_err' => $result->get_error_message() );
		} else {
			$args = array( 'mbm_msg' => 'uploaded' );
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'options-general.php?page=membrayn-motion' ) ) );
		exit;
	}

	private function process_upload() {
		if ( ! class_exists( 'ZipArchive' ) ) {
			return new WP_Error( 'mbm_nozip', __( 'This server does not have the PHP Zip extension, so ZIP files cannot be opened. Ask your host to enable it.', 'membrayn-motion' ) );
		}

		if ( empty( $_FILES['sequence_zip'] ) || ! is_array( $_FILES['sequence_zip'] ) ) {
			return new WP_Error( 'mbm_nofile', __( 'Choose a ZIP file first.', 'membrayn-motion' ) );
		}

		$file = $_FILES['sequence_zip']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( UPLOAD_ERR_OK !== (int) $file['error'] ) {
			if ( in_array( (int) $file['error'], array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) ) {
				return new WP_Error(
					'mbm_toobig',
					sprintf(
						/* translators: %s: maximum upload size */
						__( 'That file is larger than this server allows (%s). Use fewer or smaller frames, or ask your host to raise the upload limit.', 'membrayn-motion' ),
						size_format( wp_max_upload_size() )
					)
				);
			}
			return new WP_Error( 'mbm_upload', __( 'The upload failed. Please try again.', 'membrayn-motion' ) );
		}

		$orig = sanitize_file_name( wp_unslash( $file['name'] ) );
		if ( 'zip' !== strtolower( pathinfo( $orig, PATHINFO_EXTENSION ) ) ) {
			return new WP_Error( 'mbm_notzip', __( 'The file must be a .zip.', 'membrayn-motion' ) );
		}

		$title = isset( $_POST['sequence_title'] ) ? sanitize_text_field( wp_unslash( $_POST['sequence_title'] ) ) : '';
		if ( '' === $title ) {
			$title = pathinfo( $orig, PATHINFO_FILENAME );
		}

		$zip = new ZipArchive();
		if ( true !== $zip->open( $file['tmp_name'] ) ) {
			return new WP_Error( 'mbm_badzip', __( 'That ZIP file could not be opened.', 'membrayn-motion' ) );
		}

		$frames = array();
		$total  = 0;
		for ( $i = 0; $i < $zip->numFiles; $i++ ) {
			$stat = $zip->statIndex( $i );
			$name = $stat['name'];
			if ( '/' === substr( $name, -1 ) || false !== strpos( $name, '__MACOSX' ) ) {
				continue;
			}
			$base = basename( $name );
			if ( '' === $base || '.' === $base[0] ) {
				continue;
			}
			if ( ! preg_match( '/^[A-Za-z0-9._ \-]+\.(webp|jpe?g|png|avif)$/i', $base, $m ) ) {
				continue; // Ignore anything that is not an allowed image.
			}
			if ( $stat['size'] > self::MAX_FRAME ) {
				$zip->close();
				return new WP_Error( 'mbm_framebig', sprintf( /* translators: %s: file name */ __( 'The frame %s is over 5 MB. Export smaller frames (for example 1280 pixels wide).', 'membrayn-motion' ), $base ) );
			}
			$ext      = strtolower( $m[1] );
			$ext      = 'jpeg' === $ext ? 'jpg' : $ext;
			$total   += $stat['size'];
			$frames[] = array( 'index' => $i, 'base' => $base, 'ext' => $ext );
		}

		$count = count( $frames );
		if ( $count < 2 ) {
			$zip->close();
			return new WP_Error( 'mbm_fewframes', __( 'No usable frames found. The ZIP needs at least 2 images (webp, jpg, png or avif).', 'membrayn-motion' ) );
		}
		if ( $count > self::MAX_FRAMES ) {
			$zip->close();
			return new WP_Error( 'mbm_manyframes', sprintf( /* translators: %d: frame limit */ __( 'Too many frames. The limit is %d per sequence.', 'membrayn-motion' ), self::MAX_FRAMES ) );
		}
		if ( $total > self::MAX_TOTAL ) {
			$zip->close();
			return new WP_Error( 'mbm_totalbig', __( 'The frames add up to more than 200 MB. Use fewer or smaller frames.', 'membrayn-motion' ) );
		}

		$exts = array_unique( wp_list_pluck( $frames, 'ext' ) );
		if ( count( $exts ) > 1 ) {
			$zip->close();
			return new WP_Error( 'mbm_mixed', __( 'All frames must use the same file type (for example all webp).', 'membrayn-motion' ) );
		}
		$ext = reset( $exts );

		usort(
			$frames,
			function ( $a, $b ) {
				return strnatcasecmp( $a['base'], $b['base'] );
			}
		);

		$id  = strtolower( sanitize_title( $title ) );
		$id  = ( '' === $id ? 'sequence' : substr( $id, 0, 40 ) ) . '-' . strtolower( wp_generate_password( 6, false, false ) );
		$dir = trailingslashit( self::base_dir() ) . $id;
		if ( ! wp_mkdir_p( $dir ) ) {
			$zip->close();
			return new WP_Error( 'mbm_mkdir', __( 'Could not create the folder for the frames. Check that your uploads folder is writable.', 'membrayn-motion' ) );
		}

		$allowed_mimes = array( 'image/webp', 'image/jpeg', 'image/png' );
		$width         = 0;
		$height        = 0;
		$bytes         = 0;
		$n             = 0;

		foreach ( $frames as $f ) {
			$data = $zip->getFromIndex( $f['index'] );
			if ( false === $data || '' === $data ) {
				$this->remove_dir( $dir );
				$zip->close();
				return new WP_Error( 'mbm_read', sprintf( /* translators: %s: file name */ __( 'Could not read %s from the ZIP.', 'membrayn-motion' ), $f['base'] ) );
			}

			$info = @getimagesizefromstring( $data ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			if ( 'avif' !== $ext && ( ! $info || ! in_array( $info['mime'], $allowed_mimes, true ) ) ) {
				$this->remove_dir( $dir );
				$zip->close();
				return new WP_Error( 'mbm_invalid', sprintf( /* translators: %s: file name */ __( '%s is not a valid image.', 'membrayn-motion' ), $f['base'] ) );
			}
			if ( 0 === $n && $info ) {
				$width  = (int) $info[0];
				$height = (int) $info[1];
			}

			$n++;
			$target = $dir . '/f' . sprintf( '%04d', $n ) . '.' . $ext;
			if ( false === file_put_contents( $target, $data ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
				$this->remove_dir( $dir );
				$zip->close();
				return new WP_Error( 'mbm_write', __( 'Could not save a frame. Check that your uploads folder is writable.', 'membrayn-motion' ) );
			}
			$bytes += strlen( $data );
		}
		$zip->close();

		file_put_contents( $dir . '/index.html', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions

		$all        = self::all();
		$all[ $id ] = array(
			'title'   => $title,
			'count'   => $n,
			'ext'     => $ext,
			'width'   => $width,
			'height'  => $height,
			'bytes'   => $bytes,
			'created' => time(),
		);
		update_option( self::OPTION, $all, false );

		return $id;
	}

	/* ------------------------------------------------------------------ */
	/* Delete                                                              */
	/* ------------------------------------------------------------------ */

	public function handle_delete() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'membrayn-motion' ), 403 );
		}
		check_admin_referer( 'membrayn_motion_delete_sequence' );

		$id  = isset( $_POST['sequence_id'] ) ? sanitize_key( wp_unslash( $_POST['sequence_id'] ) ) : '';
		$all = self::all();
		if ( $id && isset( $all[ $id ] ) ) {
			$this->remove_dir( trailingslashit( self::base_dir() ) . $id );
			unset( $all[ $id ] );
			update_option( self::OPTION, $all, false );
		}

		wp_safe_redirect( add_query_arg( 'mbm_msg', 'deleted', admin_url( 'options-general.php?page=membrayn-motion' ) ) );
		exit;
	}

	private function remove_dir( $dir ) {
		$base = realpath( self::base_dir() );
		$real = realpath( $dir );
		// Only ever delete inside our own sequences folder.
		if ( ! $base || ! $real || 0 !== strpos( $real, $base . DIRECTORY_SEPARATOR ) ) {
			return;
		}
		foreach ( (array) glob( $real . '/*' ) as $path ) {
			if ( is_file( $path ) ) {
				wp_delete_file( $path );
			}
		}
		@rmdir( $real ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
	}

	/* ------------------------------------------------------------------ */
	/* Admin UI                                                            */
	/* ------------------------------------------------------------------ */

	public function notices() {
		if ( ! isset( $_GET['page'] ) || 'membrayn-motion' !== $_GET['page'] || empty( $_GET['mbm_msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$msg = sanitize_key( wp_unslash( $_GET['mbm_msg'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'error' === $msg ) {
			$text = isset( $_GET['mbm_err'] ) ? sanitize_text_field( wp_unslash( $_GET['mbm_err'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $text ) . '</p></div>';
		} elseif ( 'uploaded' === $msg ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Image sequence uploaded. You can now choose it in the Image Sequence widget.', 'membrayn-motion' ) . '</p></div>';
		} elseif ( 'deleted' === $msg ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Image sequence deleted.', 'membrayn-motion' ) . '</p></div>';
		}
	}

	public static function render_admin_section() {
		$all = self::all();
		?>
		<hr>
		<h2><?php esc_html_e( 'Image sequences', 'membrayn-motion' ); ?></h2>
		<p><?php esc_html_e( 'Upload a ZIP of numbered frames (webp is best, jpg, png and avif also work). Frames are played in name order, so use names like frame_0001.webp. Then pick the sequence in the Image Sequence widget.', 'membrayn-motion' ); ?></p>
		<p class="description">
			<?php
			printf(
				/* translators: 1: upload size limit, 2: frame limit */
				esc_html__( 'Limits: %1$s per upload on this server, up to %2$d frames, 5 MB per frame. Make frames from a video with: ffmpeg -i in.mp4 -vf fps=30,scale=1280:-1 frame_%%04d.webp', 'membrayn-motion' ),
				esc_html( size_format( wp_max_upload_size() ) ),
				(int) self::MAX_FRAMES
			);
			?>
		</p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
			<input type="hidden" name="action" value="membrayn_motion_upload_sequence">
			<?php wp_nonce_field( 'membrayn_motion_upload_sequence' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="mbm-seq-title"><?php esc_html_e( 'Name', 'membrayn-motion' ); ?></label></th>
					<td><input id="mbm-seq-title" type="text" name="sequence_title" class="regular-text" placeholder="<?php esc_attr_e( 'e.g. Product spin', 'membrayn-motion' ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="mbm-seq-zip"><?php esc_html_e( 'ZIP file', 'membrayn-motion' ); ?></label></th>
					<td><input id="mbm-seq-zip" type="file" name="sequence_zip" accept=".zip,application/zip" required></td>
				</tr>
			</table>
			<?php submit_button( __( 'Upload sequence', 'membrayn-motion' ), 'secondary' ); ?>
		</form>

		<?php if ( $all ) : ?>
			<table class="widefat striped" style="max-width:760px">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Name', 'membrayn-motion' ); ?></th>
						<th><?php esc_html_e( 'Frames', 'membrayn-motion' ); ?></th>
						<th><?php esc_html_e( 'Size', 'membrayn-motion' ); ?></th>
						<th><?php esc_html_e( 'Dimensions', 'membrayn-motion' ); ?></th>
						<th></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $all as $id => $meta ) : ?>
					<tr>
						<td><?php echo esc_html( $meta['title'] ); ?></td>
						<td><?php echo (int) $meta['count']; ?> (<?php echo esc_html( strtoupper( $meta['ext'] ) ); ?>)</td>
						<td><?php echo esc_html( size_format( (int) $meta['bytes'] ) ); ?></td>
						<td><?php echo ! empty( $meta['width'] ) ? esc_html( (int) $meta['width'] . ' × ' . (int) $meta['height'] ) : '&ndash;'; ?></td>
						<td>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Delete this sequence and its frames?', 'membrayn-motion' ) ); ?>');">
								<input type="hidden" name="action" value="membrayn_motion_delete_sequence">
								<input type="hidden" name="sequence_id" value="<?php echo esc_attr( $id ); ?>">
								<?php wp_nonce_field( 'membrayn_motion_delete_sequence' ); ?>
								<button type="submit" class="button-link button-link-delete"><?php esc_html_e( 'Delete', 'membrayn-motion' ); ?></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
		<?php
	}
}
