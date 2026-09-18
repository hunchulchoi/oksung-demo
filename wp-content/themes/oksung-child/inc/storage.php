<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// WP Offload Media Lite → MinIO/S3 호환 endpoint

// SDK 클라이언트 인자 (hook명에 as3cf_ prefix 없음)
add_filter( 'aws_get_client_args', function ( $args ) {
	$endpoint = getenv( 'S3_ENDPOINT' );
	if ( $endpoint ) {
		$args['endpoint'] = $endpoint;
	}
	if ( empty( $args['region'] ) ) {
		$args['region'] = getenv( 'S3_REGION' ) ?: 'us-east-1';
	}
	return $args;
} );

// S3 서비스 클라이언트 — path-style (MinIO는 virtual-host 미지원)
add_filter( 'as3cf_aws_s3_client_args', function ( $args ) {
	if ( getenv( 'S3_FORCE_PATH_STYLE' ) === 'true' ) {
		$args['use_path_style_endpoint'] = true;
	}
	return $args;
} );

// 공개 URL: {endpoint}/{bucket}/{key} (path-style)
add_filter( 'as3cf_aws_s3_url_domain', function ( $domain ) {
	$endpoint = getenv( 'S3_PUBLIC_URL' ) ?: getenv( 'S3_ENDPOINT' );
	if ( $endpoint ) {
		$host = parse_url( $endpoint, PHP_URL_HOST );
		$port = parse_url( $endpoint, PHP_URL_PORT );
		if ( $host ) {
			$host_with_port = $port ? "{$host}:{$port}" : $host;
			return $host_with_port . '/' . getenv( 'S3_BUCKET' );
		}
	}
	return $domain;
} );
add_filter( 'as3cf_aws_s3_bucket_in_path', '__return_true' );
add_filter( 'as3cf_use_ssl', function () {
	$endpoint = getenv( 'S3_PUBLIC_URL' ) ?: getenv( 'S3_ENDPOINT' );
	if ( $endpoint ) {
		return parse_url( $endpoint, PHP_URL_SCHEME ) === 'https';
	}
	return true;
} );

