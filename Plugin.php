<?php

/**
 * Redirects non-administrators away from the Typecho admin directory.
 *
 * @package SunkenAdminGuard
 * @author YuiNijika
 * @link https://github.com/YuiNijika/SunkenBoat
 * @version 1.0.0
 * @since 1.2.0
 */

namespace TypechoPlugin\SunkenAdminGuard;

use Typecho\Plugin\PluginInterface;
use Typecho\Widget\Helper\Form;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class Plugin implements PluginInterface
{
    public static function activate()
    {
        \Typecho\Plugin::factory('admin/common.php')->begin = [self::class, 'guard'];
    }

    public static function deactivate()
    {
    }

    public static function config(Form $form)
    {
    }

    public static function personalConfig(Form $form)
    {
    }

    /**
     * Runs before Typecho initializes its admin menu. Menu construction calls
     * User::pass() for the current page, which would otherwise redirect an
     * anonymous visitor to admin/login.php before a later guard can run.
     */
    public static function guard(): void
    {
        if (!defined('__TYPECHO_ADMIN__') || !defined('__TYPECHO_ADMIN_DIR__')) {
            return;
        }

        $options = \Widget\Options::alloc();
        $requestPath = self::normalizePath(
            (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH)
        );
        $sitePath = self::normalizePath(
            (string) parse_url((string) $options->siteUrl, PHP_URL_PATH)
        );

        if (
            $sitePath !== '/'
            && (
                strcasecmp($requestPath, $sitePath) === 0
                || str_starts_with(strtolower($requestPath), strtolower($sitePath) . '/')
            )
        ) {
            $requestPath = self::normalizePath(substr($requestPath, strlen($sitePath)));
        }

        $adminPath = self::normalizePath((string) constant('__TYPECHO_ADMIN_DIR__'));
        if (
            strcasecmp($requestPath, $adminPath) !== 0
            && !str_starts_with(strtolower($requestPath), strtolower($adminPath) . '/')
        ) {
            return;
        }

        $user = \Widget\User::alloc();
        if ($user->hasLogin() && $user->pass('administrator', true)) {
            return;
        }

        $options->response->redirect((string) $options->siteUrl);
        exit;
    }

    private static function normalizePath(string $path): string
    {
        $segments = [];
        foreach (explode('/', rawurldecode($path)) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }

            if ($segment === '..') {
                array_pop($segments);
                continue;
            }

            $segments[] = $segment;
        }

        return '/' . implode('/', $segments);
    }
}
