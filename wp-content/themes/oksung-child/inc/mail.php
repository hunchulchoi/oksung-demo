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

// ?part={slug} → CF7 part-name 필드 프리필
add_filter( 'wpcf7_form_tag', function ( $tag ) {
	if ( $tag->name === 'part-name' && isset( $_GET['part'] ) ) {
		$tag->values = [ sanitize_text_field( wp_unslash( $_GET['part'] ) ) ];
	}
	return $tag;
} );
