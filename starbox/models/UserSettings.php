<?php defined( 'ABSPATH' ) || die( 'Cheatin\' uh?' );

class ABH_Models_UserSettings {

	/**
	 * Add the image for gravatar
	 *
	 * @param array $file
	 *
	 * @return array [name (the name of the file), image (the path of the image), message (the returned message)]
	 *
	 */
	public function addImage( $file ) {
		$out = array( 'name' => '', 'gravatar' => '', 'message' => '' );

		//only the image types shown on the profile page: checked by content and by extension
		$mimes = array( 'jpg|jpeg|jpe' => 'image/jpeg', 'gif' => 'image/gif', 'png' => 'image/png' );
		$check = array( 'type' => false );
		if ( isset( $file['tmp_name'], $file['name'] ) && is_string( $file['tmp_name'] ) && is_string( $file['name'] ) && is_uploaded_file( $file['tmp_name'] ) ) {
			$check = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], $mimes );
			if ( ! @getimagesize( $file['tmp_name'] ) ) {
				$check['type'] = false;
			}
		}
		if ( empty( $check['type'] ) || ! in_array( $check['type'], $mimes, true ) ) {
			$out['message'] = __( 'File types: JPG, JPEG, GIF and PNG. Ideal image size is: 80x80', 'starbox' );
			ABH_Classes_Error::setError( $out['message'] );

			return $out;
		}

		$upload_dir_filter = function( $upload_dir ) {
			$upload_dir['path']    = rtrim( _ABH_GRAVATAR_DIR_, '/' );
			$upload_dir['url']     = rtrim( _ABH_GRAVATAR_URL_, '/' );
			$upload_dir['subdir']  = '';
			$upload_dir['basedir'] = $upload_dir['path'];
			$upload_dir['baseurl'] = $upload_dir['url'];

			return $upload_dir;
		};

		add_filter( 'upload_dir', $upload_dir_filter );
		$movefile = wp_handle_upload( $file, array( 'action' => 'update', 'mimes' => $mimes ) );
		remove_filter( 'upload_dir', $upload_dir_filter );

		if ( $movefile && ! isset( $movefile['error'] ) ) {

			$out['name']     = strtolower( basename( $movefile['file'] ) );
			$out['gravatar'] = $movefile['file'];

			$img = new Model_ABH_Image();
			/* Transform the image into icon */
			$img->openImage( $out['gravatar'] );

			//not a readable image: never leave the file in the public folder
			if ( $img->isError() ) {
				wp_delete_file( $movefile['file'] );
				$out['name']    = $out['gravatar'] = '';
				$out['message'] = __( 'File types: JPG, JPEG, GIF and PNG. Ideal image size is: 80x80', 'starbox' );
				ABH_Classes_Error::setError( $out['message'] );

				return $out;
			}

			$img->resizeImage( ABH_IMAGESIZE, ABH_IMAGESIZE );
			$img->saveImage();

			//the saved name is lowercase: keep a file with that name (the folder keeps its own letter case)
			$lower = trailingslashit( dirname( $out['gravatar'] ) ) . $out['name'];
			if ( $lower <> $out['gravatar'] ) {
				@copy( $out['gravatar'], $lower );
			}

			$out['message'] = __( "The gravatar has been updated.", _ABH_PLUGIN_NAME_ );

		} else {
			ABH_Classes_Error::setError( $movefile['error'] );
			$out['message'] = $movefile['error'];
		}

		return $out;
	}

}

/**
 * Upload the image to the server
 */
class Model_ABH_Image {

	var $imageType;
	var $imgH;
	var $image;
	var $quality = 100;
	var $error = false;

	public function isError() {
		return $this->error;
	}

	public function openImage( $image ) {
		$this->image = $image;

		if ( ! file_exists( $image ) ) {
			$this->error = true;

			return;
		}

		$imageData = @getimagesize( $image );

		if ( ! $imageData ) {
			$this->error = true;
		} else {
			$this->imageType = @image_type_to_mime_type( $imageData[2] );

			switch ( $this->imageType ) {
				case 'image/gif':
					if ( function_exists( 'imagecreatefromgif' ) ) {
						if ( $this->imgH = @imagecreatefromgif( $image ) ) {
							imagealphablending( $this->imgH, true );
						}
					}
					break;
				case 'image/png':
					if ( function_exists( 'imagecreatefrompng' ) ) {
						if ( $this->imgH = @imagecreatefrompng( $image ) ) {
							imagealphablending( $this->imgH, true );
						}
					}
					break;
				case 'image/jpg':
				case 'image/jpeg':
					if ( function_exists( 'imagecreatefromjpeg' ) ) {
						$this->imgH = @imagecreatefromjpeg( $image );
					}
					break;

				// CHANGED EXCEPTION TO RETURN FALSE
				default:
					$this->error = true;
			}

			//a broken image, or a server that can't read this type (then the uploaded image is used as it is)
			if ( ! $this->imgH ) {
				$this->imgH = null;
				if ( $this->canRead() ) {
					$this->error = true;
				}
			}
		}
	}

	/**
	 * Can this server read the current image type?
	 */
	private function canRead() {
		$functions = array( 'image/gif' => 'imagecreatefromgif', 'image/png' => 'imagecreatefrompng', 'image/jpg' => 'imagecreatefromjpeg', 'image/jpeg' => 'imagecreatefromjpeg' );

		return isset( $functions[ $this->imageType ] ) && function_exists( $functions[ $this->imageType ] );
	}

	public function saveImage() {
		if ( $this->error || ! $this->imgH ) {
			return false;
		}

		switch ( $this->imageType ) {
			case 'image/jpg':
			case 'image/jpeg':
				if ( function_exists( 'imagejpeg' ) ) {
					return @imagejpeg( $this->imgH, $this->image, $this->quality );
				}
				break;
			case 'image/gif':
				if ( function_exists( 'imagegif' ) ) {
					return @imagegif( $this->imgH, $this->image );
				}
				break;
			case 'image/png':
				if ( function_exists( 'imagepng' ) ) {
					return @imagepng( $this->imgH, $this->image );
				}
				break;
			default:
				if ( function_exists( 'imagejpeg' ) ) {
					return @imagejpeg( $this->imgH, $this->image );
				}
		}
		if ( PHP_VERSION_ID < 80000 && function_exists( 'imagedestroy' ) ) {
			@imagedestroy( $this->imgH );
		}

		return false;
	}

	public function resizeImage( $maxwidth, $maxheight, $preserveAspect = true ) {
		if ( ! function_exists( 'imagesx' ) ) {
			$this->error = true;

			return;
		}

		if ( $this->error || ! $this->imgH ) {
			return;
		}

		$width  = @imagesx( $this->imgH );
		$height = @imagesy( $this->imgH );

		if ( $width > $maxwidth && $height > $maxheight ) {
			$oldprop         = round( $width / $height, 2 );
			$newprop         = round( $maxwidth / $maxheight, 2 );
			$preserveAspectx = round( $width / $maxwidth, 2 );
			$preserveAspecty = round( $height / $maxheight, 2 );

			if ( $preserveAspect ) {
				if ( $preserveAspectx < $preserveAspecty ) {
					$newwidth  = $width / ( $height / $maxheight );
					$newheight = $maxheight;
				} else {
					$newwidth  = $maxwidth;
					$newheight = $height / ( $width / $maxwidth );
				}

				$newwidth  = max( 1, (int) $newwidth );
				$newheight = max( 1, (int) $newheight );
				$dest      = @imagecreatetruecolor( $newwidth, $newheight );
				$this->applyTransparency( $dest );
				// CHANGED EXCEPTION TO RETURN FALSE
				if ( @imagecopyresampled( $dest, $this->imgH, 0, 0, 0, 0, $newwidth, $newheight, $width, $height ) == false ) {
					$this->error = true;
				}
			} else {
				$dest = @imagecreatetruecolor( $maxwidth, $maxheight );
				$this->applyTransparency( $dest );
				// CHANGED EXCEPTION TO RETURN FALSE
				if ( @imagecopyresampled( $dest, $this->imgH, 0, 0, 0, 0, $maxwidth, $maxheight, $width, $height ) == false ) {
					$this->error = true;
				}
			}
			$this->imgH = $dest;
		}
	}

	public function applyTransparency( $imgH ) {
		if ( $this->imageType == 'image/png' || $this->imageType == 'image/gif' ) {
			imagealphablending( $imgH, false );
			$col = imagecolorallocatealpha( $imgH, 255, 255, 255, 127 );
			imagefilledrectangle( $imgH, 0, 0, 485, 500, $col );
			imagealphablending( $imgH, true );
		}
	}

	public function checkFunctions() {
		return function_exists( 'gd_info' );
	}

}