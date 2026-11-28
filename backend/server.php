<?php

// Local artisan server: revalidate assets on every visit, without resending unchanged files.
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '');
$public = getcwd();
$file = realpath($public.$uri);
$method = $_SERVER['REQUEST_METHOD'];
if (in_array($method, ['GET', 'HEAD'], true) && $file && str_starts_with($file, $public.DIRECTORY_SEPARATOR)
    && is_file($file) && in_array(pathinfo($file, PATHINFO_EXTENSION), ['css', 'js'], true)) {
    $etag = '"'.md5_file($file).'"';
    header('Cache-Control: no-cache');
    header('ETag: '.$etag);
    $matches = preg_split('/\s*,\s*/', $_SERVER['HTTP_IF_NONE_MATCH'] ?? '');
    if (in_array($etag, array_map(fn ($tag) => preg_replace('/^W\//', '', $tag), $matches), true) || in_array('*', $matches, true)) {
        http_response_code(304);

        return;
    }
    header('Content-Type: '.(pathinfo($file, PATHINFO_EXTENSION) === 'css' ? 'text/css' : 'application/javascript').'; charset=UTF-8');
    header('Content-Length: '.filesize($file));
    if ($method === 'GET') {
        readfile($file);
    }

    return;
}

return require __DIR__.'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php';
