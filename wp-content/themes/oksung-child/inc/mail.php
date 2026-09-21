<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// 로컬 개발: mailpit SMTP. 프로덕션은 호스트 메일/SMTP 플러그인.
add_action( 'phpmailer_init', function ( $phpmailer ) {
	if ( wp_get_environment_type() !== 'local' ) {
		return;
	}
	$phpmailer->isSMTP();
	$phpmailer->Host        = 'mailpit';
	$phpmailer->Port        = 1025;
	$phpmailer->SMTPAuth    = false;
	$phpmailer->SMTPAutoTLS = false;
} );

// 공개 데모에서는 우회 요청이 와도 실제 메일을 발송하지 않는다.
add_filter( 'wpcf7_skip_mail', function ( $skip_mail ) {
	$demo_mode = filter_var( getenv( 'OKSUNG_DEMO_MODE' ), FILTER_VALIDATE_BOOLEAN );
	return $demo_mode ? true : $skip_mail;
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
