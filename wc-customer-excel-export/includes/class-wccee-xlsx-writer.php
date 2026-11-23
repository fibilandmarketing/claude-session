<?php
/**
 * سازنده فایل اکسل (xlsx) بدون نیاز به کتابخانه جانبی. فقط از ZipArchive استفاده می‌کند.
 */

defined( 'ABSPATH' ) || exit;

class WCCEE_Xlsx_Writer {

	const STYLE_DEFAULT = 0;
	const STYLE_HEADER  = 1;
	const STYLE_MONEY   = 2;
	const STYLE_TEXT    = 3;

	/**
	 * آیا سرور امکان ساخت xlsx را دارد؟
	 */
	public static function is_supported() {
		return class_exists( 'ZipArchive' );
	}

	/**
	 * ساخت فایل اکسل.
	 *
	 * @param string $path       مسیر فایل خروجی.
	 * @param string $sheet_name نام شیت.
	 * @param array  $columns    هر ستون: array( 'title' => '', 'width' => 20, 'type' => 'text|number|money' ).
	 * @param array  $rows       آرایه‌ای از ردیف‌ها (هر ردیف آرایه‌ای از مقادیر به ترتیب ستون‌ها).
	 * @return bool
	 */
	public static function write( $path, $sheet_name, array $columns, array $rows ) {
		$zip = new ZipArchive();
		if ( true !== $zip->open( $path, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
			return false;
		}

		$sheet_name = self::sheet_name( $sheet_name );
		$last_col   = self::col_letter( count( $columns ) );
		$last_row   = count( $rows ) + 1;

		$zip->addFromString( '[Content_Types].xml', self::content_types() );
		$zip->addFromString( '_rels/.rels', self::root_rels() );
		$zip->addFromString( 'xl/workbook.xml', self::workbook( $sheet_name, $last_col, $last_row ) );
		$zip->addFromString( 'xl/_rels/workbook.xml.rels', self::workbook_rels() );
		$zip->addFromString( 'xl/styles.xml', self::styles() );
		$zip->addFromString( 'xl/worksheets/sheet1.xml', self::sheet( $columns, $rows, $last_col, $last_row ) );

		return $zip->close();
	}

	private static function sheet( array $columns, array $rows, $last_col, $last_row ) {
		$x  = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
		$x .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
		$x .= '<dimension ref="A1:' . $last_col . $last_row . '"/>';
		$x .= '<sheetViews><sheetView workbookViewId="0" rightToLeft="1"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>';
		$x .= '<sheetFormatPr defaultRowHeight="18"/>';
		$x .= '<cols>';
		foreach ( array_values( $columns ) as $i => $col ) {
			$w  = isset( $col['width'] ) ? (float) $col['width'] : 18;
			$x .= '<col min="' . ( $i + 1 ) . '" max="' . ( $i + 1 ) . '" width="' . $w . '" customWidth="1"/>';
		}
		$x .= '</cols><sheetData>';

		// سرستون‌ها.
		$x .= '<row r="1" ht="24" customHeight="1">';
		foreach ( array_values( $columns ) as $i => $col ) {
			$x .= self::string_cell( self::col_letter( $i + 1 ) . '1', $col['title'], self::STYLE_HEADER );
		}
		$x .= '</row>';

		// داده‌ها.
		$types = array_map(
			function ( $c ) {
				return isset( $c['type'] ) ? $c['type'] : 'text';
			},
			array_values( $columns )
		);
		$r = 2;
		foreach ( $rows as $row ) {
			$x .= '<row r="' . $r . '">';
			foreach ( array_values( $row ) as $i => $value ) {
				$ref  = self::col_letter( $i + 1 ) . $r;
				$type = isset( $types[ $i ] ) ? $types[ $i ] : 'text';
				if ( ( 'number' === $type || 'money' === $type ) && is_numeric( $value ) ) {
					$style = ( 'money' === $type ) ? self::STYLE_MONEY : self::STYLE_DEFAULT;
					$x    .= '<c r="' . $ref . '" s="' . $style . '"><v>' . ( 0 + $value ) . '</v></c>';
				} else {
					$x .= self::string_cell( $ref, (string) $value, self::STYLE_TEXT );
				}
			}
			$x .= '</row>';
			++$r;
		}
		$x .= '</sheetData>';
		$x .= '<autoFilter ref="A1:' . $last_col . $last_row . '"/>';
		$x .= '</worksheet>';
		return $x;
	}

	private static function string_cell( $ref, $value, $style ) {
		return '<c r="' . $ref . '" t="inlineStr" s="' . (int) $style . '"><is><t xml:space="preserve">' . self::esc( $value ) . '</t></is></c>';
	}

	private static function esc( $value ) {
		// حذف کاراکترهای کنترلی که در XML مجاز نیستند.
		$value = preg_replace( '/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) $value );
		return htmlspecialchars( (string) $value, ENT_QUOTES | ENT_XML1, 'UTF-8' );
	}

	/**
	 * شماره ستون (از ۱) به حرف ستون اکسل: 1→A ، 27→AA
	 */
	public static function col_letter( $n ) {
		$s = '';
		while ( $n > 0 ) {
			$m = ( $n - 1 ) % 26;
			$s = chr( 65 + $m ) . $s;
			$n = intdiv( $n - $m - 1, 26 );
		}
		return $s;
	}

	private static function sheet_name( $name ) {
		$name = str_replace( array( '[', ']', ':', '*', '?', '/', '\\' ), ' ', (string) $name );
		$name = trim( $name );
		if ( function_exists( 'mb_substr' ) ) {
			$name = mb_substr( $name, 0, 31, 'UTF-8' );
		}
		return '' === $name ? 'Sheet1' : $name;
	}

	private static function content_types() {
		return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
			. '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
			. '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
			. '<Default Extension="xml" ContentType="application/xml"/>'
			. '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
			. '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
			. '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
			. '</Types>';
	}

	private static function root_rels() {
		return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
			. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
			. '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
			. '</Relationships>';
	}

	private static function workbook( $sheet_name, $last_col, $last_row ) {
		$quoted = "'" . str_replace( "'", "''", $sheet_name ) . "'";
		return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
			. '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
			. '<bookViews><workbookView/></bookViews>'
			. '<sheets><sheet name="' . self::esc( $sheet_name ) . '" sheetId="1" r:id="rId1"/></sheets>'
			. '<definedNames><definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">' . self::esc( $quoted ) . '!$A$1:$' . $last_col . '$' . $last_row . '</definedName></definedNames>'
			. '</workbook>';
	}

	private static function workbook_rels() {
		return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
			. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
			. '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
			. '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
			. '</Relationships>';
	}

	private static function styles() {
		return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
			. '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
			. '<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0"/></numFmts>'
			. '<fonts count="2">'
			. '<font><sz val="11"/><name val="Tahoma"/><family val="2"/></font>'
			. '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Tahoma"/><family val="2"/></font>'
			. '</fonts>'
			. '<fills count="3">'
			. '<fill><patternFill patternType="none"/></fill>'
			. '<fill><patternFill patternType="gray125"/></fill>'
			. '<fill><patternFill patternType="solid"><fgColor rgb="FF2F5597"/><bgColor indexed="64"/></patternFill></fill>'
			. '</fills>'
			. '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
			. '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
			. '<cellXfs count="4">'
			. '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
			. '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
			. '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
			. '<xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
			. '</cellXfs>'
			. '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
			. '</styleSheet>';
	}
}
