<?php
/**
 * GitHub-hosted plugin updater.
 *
 * @package Brizy_Product_Image_Carousel
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class BPIC_Updater {
    private const REPO_URL = 'https://github.com/bigberryj/brizy-product-image-carousel/';
    private const SLUG     = 'brizy-product-image-carousel';

    public static function init(): void {
        add_action( 'plugins_loaded', array( __CLASS__, 'register_updater' ), 20 );
    }

    public static function register_updater(): void {
        $checker_file = BPIC_PLUGIN_DIR . 'vendor/yahnis-elsts/plugin-update-checker/plugin-update-checker.php';
        if ( is_readable( $checker_file ) ) {
            require_once $checker_file;
        }

        if ( ! class_exists( '\\YahnisElsts\\PluginUpdateChecker\\v5\\PucFactory' ) ) {
            return;
        }

        $update_checker = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
            self::REPO_URL,
            BPIC_PLUGIN_FILE,
            self::SLUG
        );

        // Prefer GitHub releases with the workflow-built WordPress ZIP package.
        if ( method_exists( $update_checker, 'getVcsApi' ) ) {
            $update_checker->getVcsApi()->enableReleaseAssets( '/brizy-product-image-carousel\.zip($|[?&#])/i' );
        }

        $update_checker->setBranch( 'main' );

        $token = self::github_token();
        if ( '' !== $token ) {
            $update_checker->setAuthentication( $token );
        }
    }

    private static function github_token(): string {
        if ( defined( 'BPIC_GITHUB_ACCESS_TOKEN' ) ) {
            return trim( (string) BPIC_GITHUB_ACCESS_TOKEN );
        }

        $token = getenv( 'BPIC_GITHUB_ACCESS_TOKEN' );
        return is_string( $token ) ? trim( $token ) : '';
    }
}

BPIC_Updater::init();
