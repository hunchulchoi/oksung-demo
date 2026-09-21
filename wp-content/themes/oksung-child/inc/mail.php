<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// 명시적 SMTP 호스트가 있으면 환경 종류와 무관하게 사용한다.
// 로컬 개발은 별도 설정이 없어도 mailpit을 기본값으로 사용한다.
add_action( 'phpmailer_init', function ( $phpmailer ) {
	$host = getenv( 'OKSUNG_SMTP_HOST' );
	if ( ! $host && wp_get_environment_type() === 'local' ) {
		$host = 'mailpit';
	}
	if ( ! $host ) {
		return;
	}
	$phpmailer->isSMTP();
	$phpmailer->Host        = $host;
	$phpmailer->Port        = (int) ( getenv( 'OKSUNG_SMTP_PORT' ) ?: 1025 );
	$phpmailer->SMTPAuth    = false;
	$phpmailer->SMTPAutoTLS = false;
} );

// 기본 wordpress@localhost는 PHPMailer 주소 검증 실패 → 유효 도메인 대체
add_filter( 'wp_mail_from', function ( $from ) {
	$host = parse_url( home_url(), PHP_URL_HOST ) ?: 'localhost';
	if ( strpos( $host, '.' ) === false ) {
		$host .= '.localdomain';
	}
	return 'no-reply@' . $host;
} );

// /inquiry/?part={slug}: 'part'가 CPT query var와 충돌 → inquiry 페이지에서만 분리
add_filter( 'request', function ( $vars ) {
	$path = trim( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	if ( isset( $vars['part'] ) && $path === 'inquiry' ) {
		unset( $vars['part'], $vars['post_type'], $vars['name'] );
	}
	return $vars;
} );

// ?part={slug} → CF7 part-name 필드 프리필.
// CF7 6.1+는 필터에 배열을 전달하고, 이전 버전은 WPCF7_FormTag 객체를 전달한다.
add_filter( 'wpcf7_form_tag', function ( $tag ) {
	$name = is_array( $tag ) ? ( $tag['name'] ?? '' ) : ( $tag->name ?? '' );
	if ( 'part-name' !== $name || ! isset( $_GET['part'] ) ) {
		return $tag;
	}

	$value = sanitize_text_field( wp_unslash( $_GET['part'] ) );
	if ( is_array( $tag ) ) {
		$tag['raw_values'] = [ $value ];
		$tag['values']     = [ $value ];
		$tag['labels']     = [ $value ];
	} else {
		$tag->raw_values = [ $value ];
		$tag->values     = [ $value ];
		$tag->labels     = [ $value ];
	}

	return $tag;
} );
