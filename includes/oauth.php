<?php
function oauth_providers(): array {
    return [
        'google' => [
            'label' => 'Google',
            'client_id' => GOOGLE_CLIENT_ID,
            'client_secret' => GOOGLE_CLIENT_SECRET,
            'auth_url' => 'https://accounts.google.com/o/oauth2/v2/auth',
            'token_url' => 'https://oauth2.googleapis.com/token',
            'profile_url' => 'https://openidconnect.googleapis.com/v1/userinfo',
            'scope' => 'openid email profile',
        ],
    ];
}

function oauth_configured(string $provider): bool {
    $p = oauth_providers()[$provider] ?? null;
    return $p && $p['client_id'] !== '' && $p['client_secret'] !== '';
}

function oauth_redirect_uri(string $provider): string {
    return site_url('oauth/callback.php');
}

function oauth_authorize_url(string $provider): string {
    $p = oauth_providers()[$provider];
    $state = bin2hex(random_bytes(24));
    $_SESSION['oauth_state'] = ['value' => $state, 'provider' => $provider, 'created' => time()];
    $verifier = bin2hex(random_bytes(32));
    $_SESSION['oauth_state']['verifier'] = $verifier;
    $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
    return $p['auth_url'] . '?' . http_build_query([
        'client_id' => $p['client_id'],
        'redirect_uri' => oauth_redirect_uri($provider),
        'response_type' => 'code',
        'scope' => $p['scope'],
        'state' => $state,
        'code_challenge' => $challenge,
        'code_challenge_method' => 'S256',
        'prompt' => 'select_account',
    ]);
}

function oauth_http(string $url, ?array $post = null, ?string $bearer = null): ?array {
    $ch = curl_init($url);
    $headers = ['Accept: application/json'];
    if ($bearer !== null) $headers[] = 'Authorization: Bearer ' . $bearer;
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    if ($body === false) {
        error_log('HRMS OAuth HTTP error: ' . curl_error($ch));
        curl_close($ch);
        return null;
    }
    curl_close($ch);
    $json = json_decode((string)$body, true);
    if ($status >= 400 || !is_array($json)) {
        error_log('HRMS OAuth HTTP ' . $status . ' from ' . parse_url($url, PHP_URL_HOST));
        return null;
    }
    return $json;
}

function oauth_fetch_profile(string $provider, string $code, string $verifier): ?array {
    $p = oauth_providers()[$provider];
    $token = oauth_http($p['token_url'], [
        'client_id' => $p['client_id'],
        'client_secret' => $p['client_secret'],
        'code' => $code,
        'code_verifier' => $verifier,
        'grant_type' => 'authorization_code',
        'redirect_uri' => oauth_redirect_uri($provider),
    ]);
    $accessToken = $token['access_token'] ?? '';
    if ($accessToken === '') return null;

    $profile = oauth_http($p['profile_url'], null, $accessToken);
    if (!$profile) return null;

    $id = (string)($profile['sub'] ?? '');
    $verified = ($profile['email_verified'] ?? false) === true || ($profile['email_verified'] ?? '') === 'true';
    $email = strtolower(trim((string)($profile['email'] ?? '')));
    if ($id === '') return null;

    return [
        'id' => $id,
        'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '',
        'name' => trim((string)($profile['name'] ?? '')),
        'verified' => $verified,
    ];
}

function oauth_resolve_user(PDO $pdo, string $provider, array $profile): array {
    $select = 'SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id ';

    $stmt = $pdo->prepare($select . 'JOIN oauth_identities oi ON oi.user_id = u.id WHERE oi.provider = ? AND oi.provider_user_id = ? LIMIT 1');
    $stmt->execute([$provider, $profile['id']]);
    $user = $stmt->fetch();

    if (!$user) {
        if ($profile['email'] === '' || !$profile['verified']) {
            return ['status' => 'no_email'];
        }
        $stmt = $pdo->prepare($select . 'WHERE u.email = ? LIMIT 1');
        $stmt->execute([$profile['email']]);
        $user = $stmt->fetch();
        if ($user) {
            $linkSql = db_is_sqlite()
                ? 'INSERT OR IGNORE INTO oauth_identities (user_id, provider, provider_user_id) VALUES (?, ?, ?)'
                : 'INSERT IGNORE INTO oauth_identities (user_id, provider, provider_user_id) VALUES (?, ?, ?)';
            $pdo->prepare($linkSql)->execute([$user['id'], $provider, $profile['id']]);
        }
    }

    if (!$user) {
        // в портативной версии база локальная, поэтому новый аккаунт сразу активен
        $portable = getenv('HRMS_PORTABLE') === '1';
        if (!REGISTRATION_ENABLED) {
            return ['status' => 'disabled'];
        }
        $roleId = (int)$pdo->query("SELECT id FROM roles WHERE name = 'employee' LIMIT 1")->fetchColumn();
        $name = $profile['name'] !== '' ? $profile['name'] : strstr($profile['email'], '@', true);
        $pdo->beginTransaction();
        try {
            $pdo->prepare("INSERT INTO users (full_name, email, password, role_id, status) VALUES (?, ?, ?, ?, ?)")
                ->execute([$name, $profile['email'], password_hash(bin2hex(random_bytes(24)), PASSWORD_BCRYPT), $roleId, $portable ? 'active' : 'inactive']);
            $newId = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO oauth_identities (user_id, provider, provider_user_id) VALUES (?, ?, ?)')
                ->execute([$newId, $provider, $profile['id']]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('HRMS OAuth create user failed: ' . $e->getMessage());
            return ['status' => 'disabled'];
        }
        if (!$portable) {
            return ['status' => 'pending'];
        }
        $stmt = $pdo->prepare($select . 'WHERE u.id = ?');
        $stmt->execute([$newId]);
        $user = $stmt->fetch();
    }

    if ($user['status'] !== 'active') {
        return ['status' => 'pending'];
    }
    return ['status' => 'ok', 'user' => $user];
}
