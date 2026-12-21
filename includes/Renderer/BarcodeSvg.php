<?php
/**
 * Zero-dependency pure-PHP inline SVG generator for Code 128B barcodes and QR codes.
 * Designed for crisp 203 DPI thermal receipt & 4x6 packing slip scanning without external URLs.
 *
 * @package PrintFlow\Renderer
 */

declare(strict_types=1);

namespace PrintFlow\Renderer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class BarcodeSvg {

	/**
	 * ISO/IEC 15417 Code 128 bar/space width patterns (indices 0..106).
	 *
	 * @var array<int, string>
	 */
	private const CODE128_PATTERNS = array(
		'212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312',
		'132212', '221213', '221312', '231212', '112232', '122132', '122231', '113222',
		'123122', '123221', '223211', '221132', '221231', '213212', '223112', '312131',
		'311222', '321122', '321221', '312212', '322112', '322211', '212123', '212321',
		'232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
		'231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121',
		'313121', '211331', '231131', '213113', '213311', '213131', '311123', '311321',
		'331121', '312113', '312311', '332111', '314111', '221411', '431111', '111224',
		'111422', '121124', '121421', '141122', '141221', '112214', '112412', '122114',
		'122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
		'111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112',
		'421211', '212141', '214121', '412121', '111143', '111341', '131141', '114113',
		'114311', '411113', '411311', '113141', '114131', '311141', '411131', '211412',
		'211214', '211232', '2331112',
	);

	/**
	 * Render a Code 128B inline SVG barcode.
	 */
	public static function code128( string $text, int $height = 46 ): string {
		$clean = preg_replace( '/[^\x20-\x7E]/', '', $text ) ?? '';
		if ( '' === $clean ) {
			$clean = '0';
		}

		$codes    = array( 104 ); // Start Code B.
		$checksum = 104;
		$len      = strlen( $clean );

		for ( $i = 0; $i < $len; $i++ ) {
			$val      = ord( $clean[ $i ] ) - 32;
			$codes[]  = $val;
			$checksum += $val * ( $i + 1 );
		}

		$codes[] = $checksum % 103;
		$codes[] = 106; // Stop pattern.

		$quiet_zone = 10;
		$x          = $quiet_zone;
		$rects      = array();

		foreach ( $codes as $code ) {
			$pattern = self::CODE128_PATTERNS[ $code ] ?? '';
			$plen    = strlen( $pattern );
			for ( $j = 0; $j < $plen; $j++ ) {
				$w = (int) $pattern[ $j ];
				if ( 0 === ( $j % 2 ) ) {
					$rects[] = sprintf( '<rect x="%d" y="0" width="%d" height="%d"/>', $x, $w, $height );
				}
				$x += $w;
			}
		}

		$total_width = $x + $quiet_zone;

		return sprintf(
			'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" width="100%%" height="%d" preserveAspectRatio="xMidYMid meet" role="img" aria-label="Barcode %s" shape-rendering="crispEdges"><rect width="100%%" height="100%%" fill="#fff"/><g fill="#000">%s</g></svg>',
			$total_width,
			$height,
			$height,
			esc_attr( $clean ),
			implode( '', $rects )
		);
	}

	/**
	 * Render an ISO/IEC 18004 QR Code (Version 1-3, Byte mode, ECC Level M) as inline SVG.
	 */
	public static function qr( string $text, int $display_size = 96 ): string {
		$bytes = substr( $text, 0, 42 );
		if ( '' === $bytes ) {
			$bytes = '0';
		}

		$len = strlen( $bytes );
		if ( $len <= 14 ) {
			$size      = 21;
			$data_cw   = 16;
			$ecc_cw    = 10;
			$align_pos = array();
		} elseif ( $len <= 26 ) {
			$size      = 25;
			$data_cw   = 28;
			$ecc_cw    = 16;
			$align_pos = array( 18 );
		} else {
			$size      = 29;
			$data_cw   = 44;
			$ecc_cw    = 26;
			$align_pos = array( 22 );
		}

		$codewords = self::build_qr_codewords( $bytes, $data_cw, $ecc_cw );
		$matrix    = self::build_qr_matrix( $size, $align_pos, $codewords );

		$quiet  = 2;
		$vb     = $size + ( $quiet * 2 );
		$rects  = array();
		for ( $r = 0; $r < $size; $r++ ) {
			for ( $c = 0; $c < $size; $c++ ) {
				if ( 1 === $matrix[ $r ][ $c ] ) {
					$rects[] = sprintf( '<rect x="%d" y="%d" width="1" height="1"/>', $c + $quiet, $r + $quiet );
				}
			}
		}

		return sprintf(
			'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" width="%d" height="%d" role="img" aria-label="QR Code %s" shape-rendering="crispEdges"><rect width="100%%" height="100%%" fill="#fff"/><g fill="#000">%s</g></svg>',
			$vb,
			$vb,
			$display_size,
			$display_size,
			esc_attr( $bytes ),
			implode( '', $rects )
		);
	}

	/**
	 * Encode byte payload + Reed-Solomon ECC codewords over GF(256).
	 *
	 * @return array<int, int>
	 */
	private static function build_qr_codewords( string $bytes, int $data_cw, int $ecc_cw ): array {
		$bits = '0100'; // Byte mode indicator.
		$len  = strlen( $bytes );
		$bits .= str_pad( decbin( $len ), 8, '0', STR_PAD_LEFT );

		for ( $i = 0; $i < $len; $i++ ) {
			$bits .= str_pad( decbin( ord( $bytes[ $i ] ) ), 8, '0', STR_PAD_LEFT );
		}

		$capacity_bits = $data_cw * 8;
		$term_len      = min( 4, $capacity_bits - strlen( $bits ) );
		$bits          .= str_repeat( '0', $term_len );

		$rem = strlen( $bits ) % 8;
		if ( $rem > 0 ) {
			$bits .= str_repeat( '0', 8 - $rem );
		}

		$data = array();
		$blen = strlen( $bits );
		for ( $i = 0; $i < $blen; $i += 8 ) {
			$data[] = (int) bindec( substr( $bits, $i, 8 ) );
		}

		$pad_bytes = array( 0xEC, 0x11 );
		$pad_idx   = 0;
		while ( count( $data ) < $data_cw ) {
			$data[]  = $pad_bytes[ $pad_idx % 2 ];
			$pad_idx++;
		}

		$ecc = self::reed_solomon( $data, $ecc_cw );
		return array_merge( $data, $ecc );
	}

	/**
	 * Compute Reed-Solomon ECC bytes over GF(256) with primitive polynomial 0x11d.
	 *
	 * @param array<int, int> $data   Data codewords.
	 * @param int             $degree Number of ECC codewords.
	 * @return array<int, int>
	 */
	private static function reed_solomon( array $data, int $degree ): array {
		$gen = array( 1 );
		for ( $i = 0; $i < $degree; $i++ ) {
			$next = array_fill( 0, count( $gen ) + 1, 0 );
			$root = self::gf_pow( 2, $i );
			foreach ( $gen as $idx => $coeff ) {
				$next[ $idx ]     ^= $coeff;
				$next[ $idx + 1 ] ^= self::gf_mul( $coeff, $root );
			}
			$gen = $next;
		}

		$rem = array_fill( 0, $degree, 0 );
		foreach ( $data as $byte ) {
			$factor = $byte ^ array_shift( $rem );
			$rem[]  = 0;
			if ( 0 !== $factor ) {
				for ( $i = 0; $i < $degree; $i++ ) {
					$rem[ $i ] ^= self::gf_mul( $gen[ $i + 1 ], $factor );
				}
			}
		}

		return $rem;
	}

	private static function gf_mul( int $a, int $b ): int {
		$res = 0;
		for ( $i = 0; $i < 8; $i++ ) {
			if ( ( $b & 1 ) !== 0 ) {
				$res ^= $a;
			}
			$hi = ( $a & 0x80 ) !== 0;
			$a  = ( $a << 1 ) & 0xFF;
			if ( $hi ) {
				$a ^= 0x1D;
			}
			$b >>= 1;
		}
		return $res;
	}

	private static function gf_pow( int $base, int $exp ): int {
		$res = 1;
		for ( $i = 0; $i < $exp; $i++ ) {
			$res = self::gf_mul( $res, $base );
		}
		return $res;
	}

	/**
	 * Build QR matrix with finder/timing/alignment patterns, mask 0, and ECC-M format bits (0x5412).
	 *
	 * @param int             $size      Matrix dimension.
	 * @param array<int, int> $align_pos Alignment pattern center coordinates.
	 * @param array<int, int> $codewords Full data + ECC codewords.
	 * @return array<int, array<int, int>>
	 */
	private static function build_qr_matrix( int $size, array $align_pos, array $codewords ): array {
		$grid     = array_fill( 0, $size, array_fill( 0, $size, 0 ) );
		$reserved = array_fill( 0, $size, array_fill( 0, $size, false ) );

		// Finder patterns + separators.
		$finders = array(
			array( 0, 0 ),
			array( 0, $size - 7 ),
			array( $size - 7, 0 ),
		);
		foreach ( $finders as $pos ) {
			$r0 = $pos[0];
			$c0 = $pos[1];
			for ( $dr = -1; $dr <= 7; $dr++ ) {
				for ( $dc = -1; $dc <= 7; $dc++ ) {
					$r = $r0 + $dr;
					$c = $c0 + $dc;
					if ( $r < 0 || $r >= $size || $c < 0 || $c >= $size ) {
						continue;
					}
					$is_border = ( 0 === $dr || 6 === $dr || 0 === $dc || 6 === $dc ) && $dr >= 0 && $dr <= 6 && $dc >= 0 && $dc <= 6;
					$is_core   = ( $dr >= 2 && $dr <= 4 && $dc >= 2 && $dc <= 4 );
					$grid[ $r ][ $c ]     = ( $is_border || $is_core ) ? 1 : 0;
					$reserved[ $r ][ $c ] = true;
				}
			}
		}

		// Timing patterns.
		for ( $i = 8; $i < $size - 8; $i++ ) {
			$bit                  = ( 0 === ( $i % 2 ) ) ? 1 : 0;
			$grid[6][ $i ]        = $bit;
			$reserved[6][ $i ]    = true;
			$grid[ $i ][6]        = $bit;
			$reserved[ $i ][6]    = true;
		}

		// Alignment pattern (Version 2 & 3).
		foreach ( $align_pos as $center ) {
			for ( $dr = -2; $dr <= 2; $dr++ ) {
				for ( $dc = -2; $dc <= 2; $dc++ ) {
					$r                    = $center + $dr;
					$c                    = $center + $dc;
					$val                  = ( max( abs( $dr ), abs( $dc ) ) !== 1 ) ? 1 : 0;
					$grid[ $r ][ $c ]     = $val;
					$reserved[ $r ][ $c ] = true;
				}
			}
		}

		// Dark module.
		$grid[ $size - 8 ][8]     = 1;
		$reserved[ $size - 8 ][8] = true;

		// Reserve format information areas (will be written after data placement).
		for ( $i = 0; $i < 9; $i++ ) {
			if ( 6 !== $i ) {
				$reserved[8][ $i ] = true;
				$reserved[ $i ][8] = true;
			}
		}
		for ( $i = $size - 8; $i < $size; $i++ ) {
			$reserved[8][ $i ] = true;
			$reserved[ $i ][8] = true;
		}

		// Place data & ECC bits in standard upward/downward 2-column zigzag with Mask 0: (r + c) % 2 === 0.
		$bit_stream = array();
		foreach ( $codewords as $cw ) {
			for ( $b = 7; $b >= 0; $b-- ) {
				$bit_stream[] = ( $cw >> $b ) & 1;
			}
		}

		$bit_idx = 0;
		$upward  = true;
		for ( $col = $size - 1; $col > 0; $col -= 2 ) {
			if ( 6 === $col ) {
				$col--;
			}
			for ( $step = 0; $step < $size; $step++ ) {
				$r = $upward ? ( $size - 1 - $step ) : $step;
				for ( $offset = 0; $offset < 2; $offset++ ) {
					$c = $col - $offset;
					if ( $reserved[ $r ][ $c ] ) {
						continue;
					}
					$bit              = $bit_stream[ $bit_idx ] ?? 0;
					$bit_idx++;
					$masked           = ( 0 === ( ( $r + $c ) % 2 ) ) ? ( $bit ^ 1 ) : $bit;
					$grid[ $r ][ $c ] = $masked;
				}
			}
			$upward = ! $upward;
		}

		// Write 15-bit format information for ECC Level M (00) + Mask 0 (000) => 0x5412.
		$format = 0x5412;
		$coords_a = array(
			array( 8, 0 ), array( 8, 1 ), array( 8, 2 ), array( 8, 3 ), array( 8, 4 ), array( 8, 5 ), array( 8, 7 ), array( 8, 8 ),
			array( 7, 8 ), array( 5, 8 ), array( 4, 8 ), array( 3, 8 ), array( 2, 8 ), array( 1, 8 ), array( 0, 8 ),
		);
		$coords_b = array(
			array( $size - 1, 8 ), array( $size - 2, 8 ), array( $size - 3, 8 ), array( $size - 4, 8 ),
			array( $size - 5, 8 ), array( $size - 6, 8 ), array( $size - 7, 8 ), array( 8, $size - 8 ),
			array( 8, $size - 7 ), array( 8, $size - 6 ), array( 8, $size - 5 ), array( 8, $size - 4 ),
			array( 8, $size - 3 ), array( 8, $size - 2 ), array( 8, $size - 1 ),
		);

		for ( $i = 0; $i < 15; $i++ ) {
			$bit = ( $format >> ( 14 - $i ) ) & 1;
			$grid[ $coords_a[ $i ][0] ][ $coords_a[ $i ][1] ] = $bit;
			$grid[ $coords_b[ $i ][0] ][ $coords_b[ $i ][1] ] = $bit;
		}

		return $grid;
	}
}
