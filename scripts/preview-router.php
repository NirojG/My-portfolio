<?php
// PHP development server router. Never serves backups or private configuration.
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
if ($path === '/original/' || $path === '/original/index.html') {
    header('Content-Type: text/html; charset=utf-8');
    readfile(dirname(__DIR__) . '/nirojgautam.com.np/index.html');
    return true;
}
if ($path === '/original/NG_CV.pdf') {
    header('Content-Type: application/pdf');
    readfile(dirname(__DIR__) . '/nirojgautam.com.np/NG_CV.pdf');
    return true;
}
if (strpos($path, '/original/') === 0 || strpos($path, '..') !== false || strpos($path, '/.') !== false) {
    http_response_code(404);
    return true;
}
if (strpos($path, '/demos/expenses') === 0) {
    header('Cross-Origin-Opener-Policy: same-origin');
    header('Cross-Origin-Embedder-Policy: credentialless');
    $base = dirname(__DIR__) . '/site';
    if ($path === '/demos/expenses' || $path === '/demos/expenses/') $path = '/demos/expenses/index.html';
    if (pathinfo($path, PATHINFO_EXTENSION) === '') {
        $candidate = $base . $path . '.html';
        if (is_file($candidate)) {
            header('Content-Type: text/html; charset=utf-8');
            readfile($candidate);
            return true;
        }
    }
    if (substr($path, -5) === '.wasm' && is_file($base . $path)) {
        header('Content-Type: application/wasm');
        readfile($base . $path);
        return true;
    }
    if ($path === '/demos/expenses/index.html') {
        header('Content-Type: text/html; charset=utf-8');
        readfile($base . $path);
        return true;
    }
}
return false;
