<?php
declare(strict_types=1);

/**
 * Convota Global Helpers
 */

if (!function_exists('url')) {
    /**
     * Generate an absolute path URL including the base path (e.g. /convota/...)
     */
    function url(string $path = ''): string
    {
        return \Convota\App::baseUrl($path);
    }
}

if (!function_exists('full_url')) {
    /**
     * Generate a fully qualified URL including discovered scheme, host, and base path
     */
    function full_url(string $path = ''): string
    {
        return \Convota\App::fullUrl($path);
    }
}

if (!function_exists('redirect')) {
    /**
     * Send HTTP redirect header and terminate execution
     */
    function redirect(string $path): void
    {
        \Convota\App::redirectUrl($path);
    }
}

if (!function_exists('current_lang')) {
    /**
     * Return active UI language ('el' default, or 'en'), persisted in session.
     * Automatically falls back to 'el' when session is missing or timed out.
     */
    function current_lang(): string
    {
        $lang = $_SESSION['convota_lang'] ?? 'el';
        return ($lang === 'en') ? 'en' : 'el';
    }
}

if (!function_exists('t')) {
    /**
     * Bilingual translation helper (Greek default, English when session lang is 'en').
     */
    function t(string $el, string $en): string
    {
        return current_lang() === 'en' ? $en : $el;
    }
}

if (!function_exists('lang_switcher_html')) {
    /**
     * Render compact accessible EL/EN flag switcher (inline SVGs work on every OS/browser).
     */
    function lang_switcher_html(string $variant = 'nav'): string
    {
        $active = current_lang();
        $elUrl = htmlspecialchars(url('/lang?set=el'), ENT_QUOTES, 'UTF-8');
        $enUrl = htmlspecialchars(url('/lang?set=en'), ENT_QUOTES, 'UTF-8');
        $elActive = $active === 'el' ? ' is-active' : '';
        $enActive = $active === 'en' ? ' is-active' : '';
        $elAria = $active === 'el' ? ' aria-current="true"' : '';
        $enAria = $active === 'en' ? ' aria-current="true"' : '';
        $cls = 'lang-switcher lang-switcher--' . htmlspecialchars($variant, ENT_QUOTES, 'UTF-8');

        $flagGr = '<svg class="lang-flag" viewBox="0 0 27 18" width="20" height="13" aria-hidden="true">'
            . '<rect width="27" height="18" fill="#0d5eaf"/>'
            . '<rect y="2" width="27" height="2" fill="#fff"/>'
            . '<rect y="6" width="27" height="2" fill="#fff"/>'
            . '<rect y="10" width="27" height="2" fill="#fff"/>'
            . '<rect y="14" width="27" height="2" fill="#fff"/>'
            . '<rect width="10" height="10" fill="#0d5eaf"/>'
            . '<rect x="4" width="2" height="10" fill="#fff"/>'
            . '<rect y="4" width="10" height="2" fill="#fff"/>'
            . '</svg>';

        $flagEn = '<svg class="lang-flag" viewBox="0 0 27 18" width="20" height="13" aria-hidden="true">'
            . '<rect width="27" height="18" fill="#012169"/>'
            . '<path d="M0 0L27 18M27 0L0 18" stroke="#fff" stroke-width="3.2"/>'
            . '<path d="M0 0L27 18M27 0L0 18" stroke="#c8102e" stroke-width="1.6"/>'
            . '<path d="M13.5 0V18M0 9H27" stroke="#fff" stroke-width="5"/>'
            . '<path d="M13.5 0V18M0 9H27" stroke="#c8102e" stroke-width="2.8"/>'
            . '</svg>';

        $groupLabel = t('Επιλογή γλώσσας', 'Language selector');
        return '<div class="' . $cls . '" role="group" aria-label="' . htmlspecialchars($groupLabel, ENT_QUOTES, 'UTF-8') . '">'
            . '<a href="' . $elUrl . '" class="lang-btn' . $elActive . '" lang="el" hreflang="el" title="Ελληνικά"' . $elAria . '>' . $flagGr . '<span>EL</span></a>'
            . '<a href="' . $enUrl . '" class="lang-btn' . $enActive . '" lang="en" hreflang="en" title="English"' . $enAria . '>' . $flagEn . '<span>EN</span></a>'
            . '</div>';
    }
}

