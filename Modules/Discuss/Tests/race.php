<?php
/**
 * Kiểm tra đồng thời, chỉ chạy trên MySQL/PostgreSQL:
 *   DSC_TEST_DB=mysql DSC_TEST_DATABASE=<CSDL TRỐNG> php Modules/Discuss/Tests/race.php
 * (kèm DB_HOST, DB_PORT, DB_USERNAME, DB_PASSWORD). Script XÓA SẠCH CSDL đó.
 */
$driver = getenv('DSC_TEST_DB');
$database = (string) getenv('DSC_TEST_DATABASE');
if (! in_array($driver, ['mysql', 'pgsql'], true) || $database === '') {
    fwrite(STDERR, "Cần DSC_TEST_DB=mysql|pgsql và DSC_TEST_DATABASE (CSDL trống dành riêng cho test).\n");
    exit(2);
}
$key = getenv('APP_KEY') ?: 'base64:'.base64_encode(random_bytes(32));
foreach (['APP_ENV' => 'testing', 'APP_KEY' => $key, 'DB_CONNECTION' => $driver, 'DB_DATABASE' => $database, 'DB_URL' => '',
    'CACHE_STORE' => 'array', 'QUEUE_CONNECTION' => 'sync',
    'APP_CONFIG_CACHE' => sys_get_temp_dir().'/dsc-race-config.php'] as $k => $v) {
    putenv("$k=$v");
    $_ENV[$k] = $_SERVER[$k] = $v;
}
require dirname(__DIR__, 3).'/vendor/autoload.php';
$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\{Artisan, DB};
use Illuminate\Support\Str;
use Modules\Discuss\Services\{ChannelService, MessageService};
use Symfony\Component\HttpKernel\Exception\HttpException;

if (config("database.connections.$driver.database") !== $database) {
    fwrite(STDERR, "Cấu hình CSDL không đúng CSDL test, dừng.\n");
    exit(2);
}
$flag = sys_get_temp_dir().'/dsc-race-'.md5($database);
$role = $argv[1] ?? null;

// ---- Tiến trình con ----
if ($role === 'send') { // channel, request_key, thời điểm bắt đầu
    while (microtime(true) < (float) $argv[4]) {
        usleep(100);
    }
    try {
        [, $new] = app(MessageService::class)->send(User::find(1), (int) $argv[2], $argv[3], 'race', null);
        echo $new ? 'created' : 'replay';
    } catch (HttpException $e) {
        echo $e->getStatusCode();
    }
    exit;
}
if ($role === 'remove') { // xóa B rồi giữ khóa 2 giây trước khi commit
    DB::transaction(function () use ($flag) {
        app(ChannelService::class)->removeMember(User::find(1), 1, 2, 1);
        touch($flag);
        sleep(2);
    });
    exit;
}
if ($role === 'edit' || $role === 'recall') {
    $b = User::find(2);
    $b->can('access Discuss');
    while (! file_exists($flag)) {
        usleep(5000);
    }
    try {
        $role === 'edit' ? app(MessageService::class)->edit($b, 1, 'sửa sau khi bị xóa', 1) : app(MessageService::class)->recall($b, 1, 1);
        echo 'done';
    } catch (HttpException $e) {
        echo $e->getStatusCode();
    }
    exit;
}

// ---- Tiến trình chính ----
function setUpData(): void
{
    Artisan::call('migrate:fresh', ['--force' => true]);
    app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    Spatie\Permission\Models\Permission::create(['name' => 'access Discuss', 'guard_name' => 'web']);
    foreach (['a', 'b'] as $n) {
        User::create(['name' => $n, 'email' => "$n@test.invalid", 'password' => Str::random(30)])->givePermissionTo('access Discuss');
    }
    $channels = app(ChannelService::class);
    $channels->create(User::find(1), ['name' => '1', 'purpose' => 'p', 'privacy' => 'private', 'member_ids' => [2]]);
    $channels->create(User::find(1), ['name' => '2', 'purpose' => 'p', 'privacy' => 'private']);
    app(MessageService::class)->send(User::find(2), 1, (string) Str::uuid(), 'gốc', null);
}
function spawn(array $args): array
{
    $p = proc_open(array_merge([PHP_BINARY, __FILE__], $args), [1 => ['pipe', 'w']], $pipes);

    return [$p, $pipes[1]];
}
function result(array $child): string
{
    $out = stream_get_contents($child[1]);
    proc_close($child[0]);

    return trim(str_replace("\xEF\xBB\xBF", '', $out));
}
$failed = 0;
function check(bool $ok, string $label): void
{
    global $failed;
    $failed += $ok ? 0 : 1;
    echo ($ok ? '  ok   ' : '  FAIL ').$label."\n";
}

setUpData();
foreach (['cùng kênh' => false, 'hai kênh' => true] as $label => $cross) {
    $ok = true;
    for ($round = 0; $round < 5; $round++) {
        $before = DB::table('discuss_messages')->count();
        $uuid = (string) Str::uuid();
        $at = (string) (microtime(true) + 1.5);
        $children = [];
        for ($i = 0; $i < 8; $i++) {
            $children[] = spawn(['send', (string) ($cross ? $i % 2 + 1 : 1), $uuid, $at]);
        }
        $out = array_count_values(array_map('result', $children));
        $ok = $ok && ($out['created'] ?? 0) === 1 && DB::table('discuss_messages')->count() === $before + 1
            && array_sum(array_intersect_key($out, ['created' => 1, 'replay' => 1, '409' => 1])) === 8;
    }
    check($ok, "8 request cùng mã ($label), 5 lượt: mỗi lượt đúng 1 tin");
}
foreach (['edit' => 'sửa', 'recall' => 'thu hồi'] as $op => $label) {
    setUpData();
    @unlink($flag);
    $remove = spawn(['remove']);
    $act = spawn([$op]);
    result($remove);
    $code = result($act);
    check($code === '404' && (int) DB::table('discuss_messages')->where('id', 1)->value('version') === 1,
        "đang bị xóa khỏi kênh thì không $label được tin (nhận $code)");
}
@unlink($flag);
echo "\n[$driver] lỗi $failed\n";
exit($failed ? 1 : 0);
