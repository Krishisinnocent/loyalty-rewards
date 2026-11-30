<?php
/** Real HTTP requests against a temporary built-in server using the test database. */
declare(strict_types=1);

use App\Support\Config;

/** A tiny browser: keeps cookies, does not follow redirects. */
final class Browser
{
    private array $cookies = [];
    private string $base;

    public function __construct(string $base)
    {
        $this->base = $base;
    }

    /** @return array{status:int,body:string,headers:string} */
    public function request(string $path, ?array $form = null): array
    {
        $headers = [];
        if ($this->cookies !== []) {
            $headers[] = 'Cookie: ' . http_build_query($this->cookies, '', '; ');
        }
        if ($form !== null) {
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        }
        $body = file_get_contents($this->base . $path, false, stream_context_create(['http' => [
            'method' => $form === null ? 'GET' : 'POST',
            'header' => implode("\r\n", $headers),
            'content' => $form === null ? '' : http_build_query($form),
            'ignore_errors' => true,
            'follow_location' => 0,
            'timeout' => 10,
        ]]));
        foreach ($http_response_header as $line) {
            if (preg_match('/^Set-Cookie:\s*([^=]+)=([^;]*)/i', $line, $m)) {
                $this->cookies[$m[1]] = $m[2];
            }
        }
        preg_match('/\s(\d{3})/', $http_response_header[0], $status);
        return ['status' => (int) $status[1], 'body' => (string) $body, 'headers' => implode("\n", $http_response_header)];
    }

    public function session(): string
    {
        return $this->cookies['boxpoints'] ?? '';
    }

    public function token(string $page = '/login'): string
    {
        preg_match('/name="_token" value="([a-f0-9]{64})"/', $this->request($page)['body'], $m);
        return $m[1] ?? '';
    }

    public function signIn(string $email): array
    {
        return $this->request('/login', ['_token' => $this->token(), 'email' => $email, 'password' => 'password123']);
    }
}

/** Starts the server once and stops it when the tests finish. */
function web(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $address = stream_socket_get_name($socket, false);
    fclose($socket);
    $log = tempnam(sys_get_temp_dir(), 'bp');
    putenv('BOXPOINTS_TEST_DB=' . test_db_name());
    $process = proc_open(
        [PHP_BINARY, '-S', $address, '-t', BASE_PATH . '/public', BASE_PATH . '/public/router.php'],
        [1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']],
        $pipes
    );
    putenv('BOXPOINTS_TEST_DB');
    register_shutdown_function(static function () use ($process, $log): void {
        proc_terminate($process);
        proc_close($process);
        @unlink($log);
    });
    for ($i = 0; $i < 100; $i++) {
        if ($probe = @fsockopen('tcp://' . $address)) {
            fclose($probe);
            return $base = "http://$address";
        }
        usleep(50000);
    }
    throw new RuntimeException('The test web server did not start.');
}

test('web: pages send security headers and secure cookie flags', function (): void {
    reset_database();
    $response = (new Browser(web()))->request('/login');
    equals(200, $response['status']);
    foreach (['Content-Security-Policy', 'X-Frame-Options: DENY', 'X-Content-Type-Options: nosniff', 'HttpOnly', 'SameSite=Lax'] as $needle) {
        check(stripos($response['headers'], $needle) !== false, "Missing $needle");
    }
});

test('web: signed-out visitors and customers cannot open owner pages', function (): void {
    $db = reset_database();
    fixtures($db);
    $guest = new Browser(web());
    equals(303, $guest->request('/owner')['status']);
    $customer = new Browser(web());
    $customer->signIn('alice@test.local');
    foreach (require BASE_PATH . '/src/routes.php' as $route => [, , $who]) {
        if ($who !== 'owner') {
            continue;
        }
        [$method, $path] = explode(' ', $route);
        $form = $method === 'POST' ? ['_token' => $customer->token('/claim'), 'id' => '1'] : null;
        equals(403, $customer->request($path, $form)['status'], "$route as customer.");
    }
});

test('web: a form without a valid CSRF token changes nothing', function (): void {
    $db = reset_database();
    $f = fixtures($db);
    $browser = new Browser(web());
    $browser->signIn('alice@test.local');
    equals(419, $browser->request('/claim', ['code' => $f['codes'][0]])['status']);
    equals(419, $browser->request('/claim', ['code' => $f['codes'][0], '_token' => str_repeat('a', 64)])['status']);
    equals(0, (int) $db->value('SELECT COUNT(*) FROM claims'));
});

test('web: claiming works over HTTP, and a GET request never claims', function (): void {
    $db = reset_database();
    $f = fixtures($db);
    $browser = new Browser(web());
    $browser->signIn('alice@test.local');
    $browser->request('/claim?code=' . $f['codes'][0]);
    equals(0, (int) $db->value('SELECT COUNT(*) FROM claims'));
    equals(303, $browser->request('/claim', ['_token' => $browser->token('/claim'), 'code' => $f['codes'][0]])['status']);
    check(strpos($browser->request('/claim')['body'], '+100 points') !== false);
    equals(1, (int) $db->value('SELECT COUNT(*) FROM claims'));
});

test('web: signing in issues a new session ID', function (): void {
    $db = reset_database();
    fixtures($db);
    $browser = new Browser(web());
    $browser->request('/login');
    $before = $browser->session();
    $browser->signIn('alice@test.local');
    check($before !== '' && $browser->session() !== $before, 'Session ID did not change');
});

test('web: blocking a customer ends their session at once', function (): void {
    $db = reset_database();
    $f = fixtures($db);
    $browser = new Browser(web());
    $browser->signIn('alice@test.local');
    equals(200, $browser->request('/dashboard')['status']);
    $db->run("UPDATE users SET status = 'blocked' WHERE id = ?", [$f['alice']]);
    equals(303, $browser->request('/dashboard')['status']);
});

test('web: names containing HTML are shown as text', function (): void {
    $db = reset_database();
    $f = fixtures($db);
    $db->run("UPDATE users SET name = '<script>alert(1)</script>' WHERE id = ?", [$f['alice']]);
    $owner = new Browser(web());
    $owner->signIn('owner@test.local');
    $body = $owner->request('/owner/customers')['body'];
    check(strpos($body, '<script>alert(1)') === false, 'Unescaped HTML');
    check(strpos($body, '&lt;script&gt;alert(1)') !== false);
});

test('web: hostile input does not cause errors or leak data', function (): void {
    $db = reset_database();
    fixtures($db);
    $owner = new Browser(web());
    $owner->signIn('owner@test.local');
    $search = $owner->request('/owner/customers?q=' . rawurlencode("' OR '1'='1"));
    equals(200, $search['status']);
    check(strpos($search['body'], 'alice@test.local') === false, 'Injection returned rows');
    equals(200, $owner->request('/owner/customers?q[]=x&page=-5')['status']);
    equals(404, $owner->request('/owner/customer?id=999999')['status']);
    $guest = new Browser(web());
    equals(303, $guest->request('/login', ['_token' => $guest->token(), 'email' => ['x'], 'password' => ['y']])['status']);
});

test('web: secret and source files cannot be downloaded', function (): void {
    reset_database();
    $browser = new Browser(web());
    foreach (['/.env', '/../.env', '/%2e%2e/.env', '/storage/demo-accounts.txt', '/src/App.php', '/database/schema.sql'] as $path) {
        $response = $browser->request($path);
        equals(404, $response['status'], $path);
        check(strpos($response['body'], Config::get('APP_KEY')) === false, "Secret leaked by $path");
    }
});

test('web: CSV cells that look like formulas are neutralised', function (): void {
    equals("'=HYPERLINK(1)", \App\Support\Csv::safe('=HYPERLINK(1)'));
    equals("'@cmd", \App\Support\Csv::safe('@cmd'));
    equals('-50', \App\Support\Csv::safe(-50));
});
