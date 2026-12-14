#!/usr/bin/env php
<?php

use Google\Auth\OAuth2;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__.'/../vendor/autoload.php';

$options = getopt('', ['credentials:', 'redirect-uri:', 'help']);
$defaultRedirect = 'http://127.0.0.1:8765/oauth2callback';
if (isset($options['help'])) {
    fwrite(STDOUT, "Usage: php scripts/get-google-ads-refresh-token.php [--credentials=path] [--redirect-uri=uri]\n");
    fwrite(STDOUT, "For a Web OAuth client, register {$defaultRedirect} as an authorized redirect URI.\n");
    exit;
}

$path = $options['credentials'] ?? __DIR__.'/../credentials/google-ads-oauth.json';
$redirect = $options['redirect-uri'] ?? $defaultRedirect;
$uri = is_string($redirect) ? parse_url($redirect) : false;
if (($uri['scheme'] ?? null) !== 'http' || ! in_array($uri['host'] ?? null, ['127.0.0.1', 'localhost'], true)
    || ! isset($uri['port'], $uri['path']) || array_intersect(['user', 'pass', 'query', 'fragment'], array_keys($uri))) {
    fwrite(STDERR, "Use an HTTP loopback redirect URI with an explicit port and path.\n");
    exit(1);
}

try {
    $json = is_string($path) && is_readable($path) ? json_decode(file_get_contents($path), true) : null;
    $credentials = $json['installed'] ?? $json['web'] ?? [];
    if (empty($credentials['client_id']) || empty($credentials['client_secret'])) {
        throw new RuntimeException('OAuth Client ID and Secret are required in the credentials JSON.');
    }

    $listener = @stream_socket_server('tcp://127.0.0.1:'.$uri['port']);
    if (! $listener) {
        throw new RuntimeException('Could not bind the callback port on 127.0.0.1.');
    }

    $state = bin2hex(random_bytes(32));
    $verifier = bin2hex(random_bytes(32));
    $client = new OAuth2([
        'authorizationUri' => 'https://accounts.google.com/o/oauth2/v2/auth',
        'tokenCredentialUri' => 'https://oauth2.googleapis.com/token',
        'clientId' => $credentials['client_id'],
        'clientSecret' => $credentials['client_secret'],
        'redirectUri' => $redirect,
        'scope' => 'https://www.googleapis.com/auth/adwords',
        'state' => $state,
        'codeVerifier' => $verifier,
    ]);
    $url = $client->buildFullAuthorizationUri(['access_type' => 'offline', 'prompt' => 'consent']);

    fwrite(STDOUT, "Open the following URL in your local browser and finish Google consent:\n{$url}\n\n");
    fwrite(STDOUT, "Waiting up to five minutes for the browser callback at {$redirect}.\n");
    $deadline = time() + 300;
    $code = null;
    while (time() < $deadline && ($connection = @stream_socket_accept($listener, max(0, $deadline - time())))) {
        stream_set_timeout($connection, 3);
        preg_match('~^GET (\S+) HTTP/1\.[01]~', (string) fgets($connection, 8192), $match);
        $request = parse_url($match[1] ?? '');
        parse_str($request['query'] ?? '', $query);
        for ($i = 0; $i < 40; $i++) {
            $header = fgets($connection, 8192);
            if ($header === false || trim($header) === '') {
                break;
            }
        }
        $valid = ($request['path'] ?? null) === $uri['path'] && is_string($query['state'] ?? null)
            && hash_equals($state, $query['state']);
        $code = $valid && is_string($query['code'] ?? null) ? $query['code'] : null;
        $status = $code ? '200 OK' : '400 Bad Request';
        $message = $code ? 'Authorization received. Return to your terminal.' : 'This callback did not authorize the CLI.';
        fwrite($connection, "HTTP/1.1 {$status}\r\nContent-Type: text/plain; charset=utf-8\r\nCache-Control: no-store\r\nConnection: close\r\nContent-Length: ".strlen($message)."\r\n\r\n{$message}");
        fclose($connection);
        if ($valid) {
            break;
        }
    }
    fclose($listener);

    if (! $code) {
        throw new RuntimeException('Authorization was declined or timed out.');
    }
    try {
        $client->setCode($code);
        $token = $client->fetchAuthToken();
    } catch (Throwable) {
        throw new RuntimeException('Google could not exchange the authorization code.');
    }
    if (! is_string($token['refresh_token'] ?? null) || $token['refresh_token'] === '') {
        throw new RuntimeException('Google did not return a refresh token. Check the authorized redirect URI and grant offline access.');
    }

    fwrite(STDOUT, "GOOGLE_ADS_REFRESH_TOKEN={$token['refresh_token']}\n");
} catch (RuntimeException $error) {
    fwrite(STDERR, $error->getMessage()."\n");
    exit(1);
} catch (Throwable) {
    fwrite(STDERR, "Could not complete the Google Ads authorization flow.\n");
    exit(1);
}
