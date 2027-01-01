<?php
/**
 * Kiểm tra DSC-MF-01/02: php Modules/Discuss/Tests/verify.php
 * Mặc định dùng SQLite trong bộ nhớ, KHÔNG đụng CSDL của bạn.
 * Chạy trên MySQL/PostgreSQL: đặt DSC_TEST_DB=mysql|pgsql và DSC_TEST_DATABASE=<CSDL TRỐNG riêng để thử>
 * (kèm DB_HOST, DB_PORT, DB_USERNAME, DB_PASSWORD). Script xóa sạch CSDL đó (migrate:fresh).
 */
$driver = getenv('DSC_TEST_DB') ?: 'sqlite';
$database = $driver === 'sqlite' ? ':memory:' : (string) getenv('DSC_TEST_DATABASE');
if ($database === '') {
    fwrite(STDERR, "Cần DSC_TEST_DATABASE (CSDL trống dành riêng cho test).\n");
    exit(2);
}
foreach (['APP_ENV' => 'testing', 'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)), 'DB_CONNECTION' => $driver,
    'DB_DATABASE' => $database, 'DB_URL' => '', 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync',
    'APP_CONFIG_CACHE' => sys_get_temp_dir().'/dsc-test-config-'.getmypid().'.php'] as $k => $v) {
    putenv("$k=$v");
    $_ENV[$k] = $_SERVER[$k] = $v;
}
require dirname(__DIR__, 3).'/vendor/autoload.php';
$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Artisan, Auth, DB, Event};
use Illuminate\Support\Str;
use Modules\Discuss\Events\MessageChanged;
use Spatie\Permission\Models\Permission;

if (config('database.connections.'.config('database.default').'.database') !== $database) {
    fwrite(STDERR, "Cấu hình CSDL không đúng CSDL test, dừng.\n");
    exit(2);
}
Artisan::call('migrate:fresh', ['--force' => true]);

$passed = 0;
$failed = [];
function check(bool $ok, string $label): void
{
    global $passed, $failed;
    $ok ? $passed++ : $failed[] = $label;
    echo ($ok ? '  ok   ' : '  FAIL ').$label."\n";
}
/** @return array{0:int,1:array} */
function call(?User $user, string $method, string $path, array $data = []): array
{
    global $app;
    Auth::forgetGuards();
    if ($user) {
        Auth::guard('web')->setUser($user->fresh());
    }
    $request = Request::create('/modules/discuss'.$path, $method, [], [], [],
        ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/json'], $data ? json_encode($data) : null);
    $response = $app->make(Illuminate\Contracts\Http\Kernel::class)->handle($request);

    return [$response->getStatusCode(), json_decode((string) $response->getContent(), true) ?? []];
}
function makeUser(string $name, bool $access = true, bool $super = false): User
{
    $u = User::create(['name' => $name, 'email' => Str::slug($name).'@test.invalid', 'password' => Str::random(30), 'is_super_admin' => $super]);
    if ($access) {
        $u->givePermissionTo('access Discuss');
    }

    return $u;
}
function send(User $u, int $channel, string $body, ?int $replyTo = null, ?string $key = null): array
{
    return call($u, 'POST', "/channels/$channel/messages", ['request_key' => $key ?? (string) Str::uuid(), 'body' => $body, 'reply_to_id' => $replyTo]);
}

Permission::firstOrCreate(['name' => 'access Discuss', 'guard_name' => 'web']);
$a = makeUser('Chu kenh');
$b = makeUser('Thanh vien');
$c = makeUser('Nguoi ngoai');
$noAccess = makeUser('Khong quyen', false);
$admin = makeUser('Super admin', false, true);
$events = [];
Event::listen(MessageChanged::class, function ($e) use (&$events) { $events[] = $e->action; });

echo "MF-01 / AC-01\n";
[$s, $r] = call($a, 'POST', '/channels', ['name' => 'Rieng', 'purpose' => 'Thu', 'privacy' => 'private', 'member_ids' => [$b->id]]);
check($s === 201, 'tạo kênh riêng');
$ch = $r['data']['id'];
[$s] = call($a, 'POST', '/channels', ['name' => 'Loi', 'purpose' => 'x', 'privacy' => 'private', 'member_ids' => [$b->id, $noAccess->id]]);
check($s === 422 && DB::table('discuss_channels')->count() === 1, 'MF01-T02 người mời không hợp lệ: 422, không tạo một phần');
[$s] = call($a, 'POST', "/channels/$ch/members", ['user_id' => 999999]);
check($s === 422, 'MF01-T02 thêm ID không tồn tại: 422');
check(call($b, 'GET', "/channels/$ch")[0] === 200, 'thành viên mở được kênh riêng');
check(call($c, 'GET', "/channels/$ch")[0] === 404, 'MF01-T01 người ngoài mở URL kênh riêng: 404');
check(call($c, 'GET', "/channels/$ch/messages")[0] === 404, 'MF01-T01 người ngoài đọc tin: 404');
check(call($admin, 'GET', "/channels/$ch")[0] === 404, 'G0-01 Super Admin không phải thành viên: 404');
check(call($noAccess, 'GET', "/channels/$ch")[0] === 403, 'không có access Discuss: 403');
check(call(null, 'GET', "/channels/$ch")[0] === 401, 'chưa đăng nhập: 401');
check(collect(call($c, 'GET', '/channels')[1]['data'])->isEmpty(), 'kênh riêng không hiện trong danh sách người ngoài');
check(call($b, 'POST', "/channels/$ch/members", ['user_id' => $c->id])[0] === 403, 'thành viên thường không thêm người');
check(call($c, 'POST', "/channels/$ch/join")[0] === 404, 'người ngoài không tự tham gia kênh riêng');

echo "MF-02 / AC-02\n";
$key = (string) Str::uuid();
[$s, $r] = send($a, $ch, 'Xin chào', null, $key);
check($s === 201, 'gửi tin');
$m1 = $r['data']['id'];
check($r['data']['sender_id'] === $a->id && $r['data']['body'] === 'Xin chào' && $r['data']['created_at'] && $r['data']['version'] === 1, 'MF02-T03 đủ tác giả, nội dung, thời điểm, version');
check(! array_key_exists('request_key', $r['data']) && ! array_key_exists('request_hash', $r['data']), 'không lộ request_key/hash');
[$s, $r] = send($a, $ch, 'Xin chào', null, $key);
check($s === 200 && $r['data']['id'] === $m1 && DB::table('discuss_messages')->count() === 1, 'MF02-T01/T02 gửi lại cùng mã: 200, đúng một tin');
[$s, $r] = send($a, $ch, 'Xin chào', null, strtoupper($key));
check($s === 200 && $r['data']['id'] === $m1, 'mã viết hoa vẫn là một yêu cầu');
check(send($a, $ch, 'Nội dung khác', null, $key)[0] === 409, 'cùng mã khác nội dung: 409');
check($events === ['sent'], 'sự kiện sent chỉ phát một lần');
[$s, $r] = send($b, $ch, 'Trả lời', $m1);
check($s === 201 && $r['data']['thread_root_id'] === $m1, 'MF02-T03 trả lời đúng luồng');
$m2 = $r['data']['id'];
[$s, $r] = send($a, $ch, 'Trả lời cấp hai', $m2);
check($r['data']['thread_root_id'] === $m1 && $r['data']['reply_to_id'] === $m2, 'trả lời lồng giữ tin gốc');
check(count(call($b, 'GET', "/messages/$m2/thread")[1]['data']) === 3, 'xem luồng đủ 3 tin');
check(send($c, $ch, 'lén')[0] === 404, 'người ngoài không gửi được');
check(call($c, 'GET', "/messages/$m1/thread")[0] === 404, 'người ngoài không mở luồng bằng ID tin');
[, $other] = call($c, 'POST', '/channels', ['name' => 'Khac', 'purpose' => 'x', 'privacy' => 'private']);
check(send($c, $other['data']['id'], 'x', $m1)[0] === 422, 'không trả lời tin của kênh khác');
check(send($a, $ch, str_repeat('a', 4001))[0] === 422, 'quá độ dài: 422');
check(send($a, $ch, '   ')[0] === 422, 'tin rỗng: 422');

echo "Sửa / thu hồi (RQ-CORE-02, G0-03)\n";
check(call($b, 'PATCH', "/messages/$m1", ['body' => 'hack', 'version' => 1])[0] === 403, 'MF02-T04 người khác không sửa được');
[$s, $r] = call($a, 'PATCH', "/messages/$m1", ['body' => 'Đã sửa', 'version' => 1]);
check($s === 200 && $r['data']['version'] === 2 && DB::table('discuss_message_revisions')->where('message_id', $m1)->value('body') === 'Xin chào', 'MF02-T04 sửa có lưu revision');
check(call($a, 'PATCH', "/messages/$m1", ['body' => 'cũ', 'version' => 1])[0] === 409, 'MF02-T05 version cũ: 409');
[$s, $r] = send($a, $ch, 'Xin chào', null, $key);
check($s === 200 && $r['data']['body'] === 'Đã sửa', 'retry sau khi sửa không tạo tin mới');
check(call($b, 'POST', "/messages/$m1/recall", ['version' => 2])[0] === 403, 'thành viên không thu hồi tin người khác');
[$s, $r] = call($a, 'POST', "/messages/$m2/recall", ['version' => 1]);
check($s === 200 && $r['data']['body'] === null && $r['data']['recalled'], 'chủ kênh thu hồi, nội dung bị che');
check(collect(call($b, 'GET', "/channels/$ch/messages")[1]['data'])->firstWhere('id', $m2)['body'] === null, 'danh sách không trả nội dung đã thu hồi');
check(call($b, 'PATCH', "/messages/$m2", ['body' => 'x', 'version' => 2])[0] === 409, 'không sửa tin đã thu hồi');

echo "Đã đọc, phân trang\n";
check(call($b, 'PUT', "/channels/$ch/read", ['message_id' => $m2])[0] === 204, 'đánh dấu đã đọc');
call($b, 'PUT', "/channels/$ch/read", ['message_id' => $m1]);
check((int) DB::table('discuss_channel_members')->where('channel_id', $ch)->where('user_id', $b->id)->value('last_read_message_id') === $m2, 'mốc đã đọc không lùi');
[, $p] = call($a, 'GET', "/channels/$ch/messages?limit=2");
check(count($p['data']) === 2 && $p['next_before'] === $p['data'][0]['id'], 'trang mới nhất');
[, $p2] = call($a, 'GET', "/channels/$ch/messages?limit=2&before={$p['next_before']}");
check(count($p2['data']) === 1 && $p2['next_before'] === null, 'trang cũ hơn');

echo "Thu hồi quyền thành viên (RQ-CORE-01, G0-02)\n";
$bKey = (string) Str::uuid();
[, $r] = send($b, $ch, 'Tin của B', null, $bKey);
$mb = $r['data']['id'];
$version = call($a, 'GET', "/channels/$ch")[1]['data']['version'];
check(call($a, 'DELETE', "/channels/$ch/members/{$b->id}", ['version' => $version + 5])[0] === 409, 'version kênh cũ: 409');
check(call($a, 'DELETE', "/channels/$ch/members/{$a->id}", ['version' => $version])[0] === 422, 'không xóa chủ kênh');
check(call($a, 'DELETE', "/channels/$ch/members/{$b->id}", ['version' => $version])[0] === 204, 'xóa thành viên');
check(call($b, 'GET', "/channels/$ch")[0] === 404, 'MF01-T04 link kênh cũ: 404');
check(call($b, 'GET', "/messages/$m1/thread")[0] === 404, 'MF01-T04 link luồng cũ: 404');
check(send($b, $ch, 'Tin của B', null, $bKey)[0] === 404, 'retry sau khi bị xóa không trả nội dung');
send($a, $ch, 'Trong lúc B vắng');
check(call($a, 'POST', "/channels/$ch/members", ['user_id' => $b->id])[0] === 201, 'mời lại');
check(call($b, 'GET', "/channels/$ch/messages")[1]['data'] === [], 'quay lại không thấy lịch sử cũ và khoảng vắng');
check(call($b, 'GET', "/messages/$mb/thread")[0] === 404 && send($b, $ch, 'Tin của B', null, $bKey)[0] === 404, 'quay lại không mở được tin cũ bằng ID');
send($a, $ch, 'Sau khi B quay lại', $m1);
$seen = call($b, 'GET', "/channels/$ch/messages")[1]['data'];
check(count($seen) === 1 && $seen[0]['body'] === 'Sau khi B quay lại', 'thấy tin sau khi quay lại');
check(count(call($b, 'GET', "/messages/{$seen[0]['id']}/thread")[1]['data']) === 1, 'luồng không lộ tin gốc bị ẩn');

echo "Privacy, chủ kênh, lưu trữ\n";
$version = call($a, 'GET', "/channels/$ch")[1]['data']['version'];
check(call($b, 'PATCH', "/channels/$ch/privacy", ['privacy' => 'public', 'reason' => 'x', 'version' => $version])[0] === 403, 'MF01-T03 không phải chủ: 403');
check(call($a, 'PATCH', "/channels/$ch/privacy", ['privacy' => 'public', 'version' => $version])[0] === 422, 'MF01-T03 thiếu lý do: 422');
check(call($a, 'PATCH', "/channels/$ch/privacy", ['privacy' => 'public', 'reason' => 'Mở cho lớp', 'version' => $version])[0] === 200, 'MF01-T03 chủ kênh đổi công khai');
$ev = DB::table('discuss_channel_events')->where('action', 'privacy_changed')->first();
check($ev && str_contains($ev->before, 'private') && str_contains($ev->after, 'public') && $ev->reason === 'Mở cho lớp', 'MF01-T03 có ghi nhận quyết định');
check(call($c, 'GET', "/channels/$ch/messages")[0] === 200, 'công khai: người có access đọc được');
check(send($c, $ch, 'chưa tham gia')[0] === 403, 'công khai: phải tham gia mới gửi');
check(call($c, 'POST', "/channels/$ch/join")[0] === 200 && send($c, $ch, 'đã tham gia')[0] === 201, 'tham gia rồi gửi được');
$version = call($a, 'GET', "/channels/$ch")[1]['data']['version'];
check(call($a, 'PATCH', "/channels/$ch/members/{$b->id}", ['role' => 'owner', 'version' => $version])[0] === 200, 'chuyển quyền chủ kênh');
check(DB::table('discuss_channel_members')->where('channel_id', $ch)->where('role', 'owner')->count() === 1
    && call($a, 'PATCH', "/channels/$ch/privacy", ['privacy' => 'private', 'reason' => 'x', 'version' => $version + 1])[0] === 403, 'chỉ còn một chủ kênh, chủ cũ mất quyền');
DB::table('discuss_channels')->where('id', $ch)->update(['status' => 'archived']); // MF-05 (Leader) sẽ có API lưu trữ
check(send($a, $ch, 'sau lưu trữ')[0] === 409, 'AC-05: kênh lưu trữ không nhận tin mới');
check(send($a, $ch, 'Xin chào', null, $key)[0] === 200, 'kênh lưu trữ vẫn xác nhận tin đã nhận');

echo "Tắt phân hệ, ID bất thường\n";
$huge = str_repeat('9', 25);
check(call($a, 'GET', "/channels/$huge")[0] === 404 && call($a, 'GET', "/messages/$huge/thread")[0] === 404, 'ID quá lớn: 404, không lỗi 500');
App\Models\SystemModule::updateOrCreate(['code' => 'Discuss'], ['label' => 'Thảo luận', 'enabled' => false]);
check(call($a, 'GET', "/channels/$ch")[0] === 404 && send($a, $ch, 'x')[0] === 404, 'tắt module chặn đọc và gửi');
App\Models\SystemModule::where('code', 'Discuss')->update(['enabled' => true]);

Artisan::call('migrate:rollback', ['--path' => 'Modules/Discuss/Database/Migrations', '--force' => true]);
check(! Illuminate\Support\Facades\Schema::hasTable('discuss_channels'), 'rollback trên CSDL thử');

echo "\n[$driver] đạt $passed, lỗi ".count($failed)."\n";
exit($failed ? 1 : 0);
