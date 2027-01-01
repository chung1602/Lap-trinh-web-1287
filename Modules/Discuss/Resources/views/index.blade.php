@extends('layout')
@section('title', 'Thảo luận')
@section('content')
<style>
#dsc{display:grid;grid-template-columns:minmax(0,16rem) minmax(0,1fr);gap:1rem}
@media(max-width:700px){#dsc{grid-template-columns:1fr}}
#dsc .box{background:#fff;border:1px solid #e2e8f0;border-radius:.5rem;padding:.75rem;margin-bottom:1rem}
#dsc input,#dsc textarea,#dsc select{box-sizing:border-box;width:100%;border:1px solid #cbd5e1;border-radius:.375rem;padding:.4rem;margin:.2rem 0}
#dsc button{border:1px solid #cbd5e1;border-radius:.375rem;padding:.25rem .6rem;background:#fff;cursor:pointer}
#dsc button.primary{background:#4f46e5;border-color:#4f46e5;color:#fff}
#dsc .msg{border-bottom:1px solid #f1f5f9;padding:.5rem 0;overflow-wrap:anywhere;white-space:pre-wrap}
#dsc .meta{color:#64748b;font-size:.8rem}
#dsc .pending{color:#b45309}
#dsc [hidden]{display:none}
</style>
<h1 style="font-size:1.5rem;font-weight:700;margin-bottom:.5rem">Thảo luận</h1>
<p id="error" role="alert" style="color:#b91c1c"></p>
<div id="dsc">
  <aside>
    <div class="box"><strong>Kênh</strong><div id="channels"></div></div>
    <details class="box"><summary>Tạo kênh</summary>
      <form id="create">
        <input name="name" placeholder="Tên kênh" maxlength="150" required>
        <textarea name="purpose" placeholder="Mục đích" required></textarea>
        <select name="privacy"><option value="private">Riêng tư</option><option value="public">Công khai</option></select>
        <label>Thành viên (giữ Ctrl để chọn nhiều)<select name="member_ids" multiple size="5"></select></label>
        <button class="primary">Tạo</button>
      </form>
    </details>
  </aside>
  <section id="room" hidden>
    <div class="box">
      <strong id="title"></strong> <span class="meta" id="info"></span>
      <div id="purpose"></div>
      <button id="join" hidden>Tham gia kênh</button>
      <details id="manage"><summary>Thành viên</summary>
        <div id="members"></div>
        <div id="ownerTools">
          <select id="invite"></select><button id="add">Thêm thành viên</button>
          <div><button id="privacy"></button></div>
        </div>
      </details>
    </div>
    <div class="box" id="threadBox" hidden><button id="closeThread">Đóng luồng</button><div id="thread"></div></div>
    <div class="box">
      <button id="older" hidden>Tin cũ hơn</button>
      <div id="messages"></div>
      <div id="outbox"></div>
      <form id="send">
        <div class="meta" id="replying" hidden><span></span> <button type="button" id="cancelReply">Hủy trả lời</button></div>
        <textarea name="body" maxlength="{{ config('discuss_options.message_max_length') }}" placeholder="Nhập tin nhắn" required></textarea>
        <button class="primary">Gửi</button>
        <span class="meta">Giờ hiển thị theo <span id="tz"></span></span>
      </form>
    </div>
  </section>
</div>
<script>
(() => {
const base = @json(url('/modules/discuss'));
const csrf = @json(csrf_token());
const me = @json(auth()->id());
const $ = id => document.getElementById(id);
let people = [], channel = null, rows = [], older = null, replyTo = null, threadOf = null;

async function api(method, path, body) {
  const res = await fetch(base + path, {method, headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf}, body: body ? JSON.stringify(body) : undefined});
  const json = res.status === 204 ? {} : await res.json().catch(() => ({}));
  if (!res.ok) { const e = new Error(json.message || ('Lỗi ' + res.status)); e.status = res.status; throw e; }
  return json;
}
// Chỉ dùng textContent: nội dung người dùng nhập không bao giờ thành HTML.
function el(tag, text, attrs = {}) { const n = document.createElement(tag); if (text != null) n.textContent = text; Object.assign(n, attrs); return n; }
const button = (text, onclick) => el('button', text, {type: 'button', onclick: () => run(onclick)});
async function run(fn) {
  $('error').textContent = '';
  try { await fn(); }
  catch (e) {
    $('error').textContent = e.message;
    if (e.status === 404 && channel) { channel = null; $('room').hidden = true; loadChannels().catch(() => {}); }
  }
}

async function loadChannels() {
  const {data} = await api('GET', '/channels');
  $('channels').replaceChildren(...data.map(c => {
    const d = el('div');
    d.append(button((c.privacy === 'private' ? '🔒 ' : '# ') + c.name + (c.my_role ? '' : ' (chưa tham gia)'), () => open(c.id)));
    return d;
  }));
}
async function open(id) {
  channel = (await api('GET', '/channels/' + id)).data;
  rows = []; older = null; setReply(null); threadOf = null; $('threadBox').hidden = true;
  $('room').hidden = false;
  renderChannel();
  await refresh(); renderOutbox();
}
function renderChannel() {
  const c = channel, owner = c.my_role === 'owner';
  $('title').textContent = c.name;
  $('info').textContent = (c.privacy === 'private' ? 'Riêng tư' : 'Công khai') + (c.status === 'archived' ? ' · đã lưu trữ' : '');
  $('purpose').textContent = c.purpose;
  $('join').hidden = !!c.my_role;
  $('send').hidden = !c.my_role || c.status === 'archived';
  $('manage').hidden = !c.my_role;
  $('ownerTools').hidden = !owner;
  fillPeople($('invite'), c.members.map(m => m.user_id));
  $('privacy').textContent = c.privacy === 'private' ? 'Đổi sang công khai' : 'Đổi sang riêng tư';
  $('members').replaceChildren(...c.members.map(m => {
    const d = el('div', m.name + (m.role === 'owner' ? ' (chủ kênh) ' : ' '));
    if (owner && m.user_id !== me) d.append(
      button('Xóa', async () => { if (confirm('Xóa ' + m.name + '?')) { await api('DELETE', `/channels/${c.id}/members/${m.user_id}`, {version: c.version}); await open(c.id); } }),
      button('Chuyển quyền chủ', async () => { if (confirm('Chuyển quyền cho ' + m.name + '?')) { await api('PATCH', `/channels/${c.id}/members/${m.user_id}`, {role: 'owner', version: c.version}); await open(c.id); await loadChannels(); } }));
    return d;
  }));
}
function fillPeople(select, exclude) {
  select.replaceChildren(...people.filter(u => u.id !== me && !exclude.includes(u.id)).map(u => new Option(u.name, u.id)));
}
async function refresh() {
  if (!channel) return;
  const id = channel.id;
  const res = await api('GET', `/channels/${id}/messages`);
  if (!channel || channel.id !== id) return;
  const first = res.data.length ? res.data[0].id : Infinity;
  if (!rows.length) older = res.next_before;
  rows = rows.filter(m => m.id < first).concat(res.data);
  renderMessages();
  if (channel.my_role && rows.length) await api('PUT', `/channels/${id}/read`, {message_id: rows[rows.length - 1].id});
  if (threadOf) await showThread(threadOf);
}
function messageNode(m, inThread) {
  const d = el('div', null, {className: 'msg'});
  const when = new Date(m.created_at).toLocaleString('vi-VN');
  d.append(el('div', `${m.sender_name} · ${when}${m.reply_to_id ? ' · trả lời #' + m.reply_to_id : ''}${m.edited_at ? ' · đã sửa' : ''} · #${m.id}`, {className: 'meta'}));
  d.append(el('div', m.recalled ? '(Tin đã thu hồi)' : m.body));
  if (channel.my_role) {
    if (channel.status !== 'archived') d.append(button('Trả lời', () => setReply(m)));
    if (!m.recalled && m.sender_id === me && channel.status !== 'archived') d.append(button('Sửa', async () => {
      const body = prompt('Sửa tin', m.body); if (body === null || !body.trim()) return;
      await api('PATCH', '/messages/' + m.id, {body, version: m.version}); await reload();
    }));
    if (!m.recalled && (m.sender_id === me || channel.my_role === 'owner')) d.append(button('Thu hồi', async () => {
      if (!confirm('Thu hồi tin này?')) return;
      await api('POST', `/messages/${m.id}/recall`, {version: m.version}); await reload();
    }));
  }
  if (!inThread) d.append(button('Xem luồng', () => showThread(m.id)));
  return d;
}
// Sửa/thu hồi có thể nằm ở trang cũ: tải lại từ đầu.
async function reload() { rows = []; older = null; await refresh(); }
function renderMessages() {
  $('older').hidden = !older;
  $('messages').replaceChildren(...rows.map(m => messageNode(m, false)));
}
async function showThread(id) {
  const res = await api('GET', `/messages/${id}/thread`);
  threadOf = id; $('threadBox').hidden = false;
  $('thread').replaceChildren(...res.data.map(m => messageNode(m, true)));
}
function setReply(m) {
  replyTo = m ? m.id : null;
  $('replying').hidden = !m;
  $('replying').querySelector('span').textContent = m ? `Đang trả lời ${m.sender_name} (#${m.id})` : '';
}

// Tin chưa xác nhận giữ nguyên request_key, kể cả sau khi tải lại trang (DSC-AC-02).
const storeKey = () => `dsc-outbox-${me}-${channel.id}`;
let memory = {};
function outbox() { try { return JSON.parse(localStorage.getItem(storeKey())) || []; } catch { return memory[storeKey()] || []; } }
function saveOutbox(list) { memory[storeKey()] = list; try { localStorage.setItem(storeKey(), JSON.stringify(list)); } catch {} }
const sending = new Set();
function renderOutbox() {
  if (!channel) return;
  $('outbox').replaceChildren(...outbox().map(item => {
    const d = el('div', null, {className: 'msg pending'});
    d.append(el('div', sending.has(item.request_key) ? 'Đang gửi…' : 'Chưa xác nhận' + (item.error ? ': ' + item.error : ''), {className: 'meta'}), el('div', item.body));
    if (!sending.has(item.request_key)) d.append(
      button('Gửi lại', () => deliver(channel.id, item)),
      button('Bỏ', () => { saveOutbox(outbox().filter(x => x.request_key !== item.request_key)); renderOutbox(); }));
    return d;
  }));
}
async function deliver(channelId, item) {
  if (sending.has(item.request_key)) return;
  sending.add(item.request_key); renderOutbox();
  const key = storeKey();
  try {
    await api('POST', `/channels/${channelId}/messages`, {request_key: item.request_key, body: item.body, reply_to_id: item.reply_to_id});
    const list = (JSON.parse(localStorage.getItem(key) || 'null') || memory[key] || []).filter(x => x.request_key !== item.request_key);
    memory[key] = list; try { localStorage.setItem(key, JSON.stringify(list)); } catch {}
    await refresh();
  } catch (e) {
    if (channel && channel.id === channelId) saveOutbox(outbox().map(x => x.request_key === item.request_key ? {...x, error: e.message} : x));
    throw e;
  } finally { sending.delete(item.request_key); renderOutbox(); }
}
function uuid() {
  if (crypto.randomUUID) return crypto.randomUUID();
  // randomUUID chỉ có trên HTTPS/localhost.
  return '10000000-1000-4000-8000-100000000000'.replace(/[018]/g, c => (+c ^ crypto.getRandomValues(new Uint8Array(1))[0] & 15 >> +c / 4).toString(16));
}

$('send').onsubmit = e => {
  e.preventDefault();
  const body = e.target.body.value.trim(); if (!body) return;
  const item = {request_key: uuid(), body, reply_to_id: replyTo};
  saveOutbox([...outbox(), item]); e.target.body.value = ''; setReply(null);
  run(() => deliver(channel.id, item));
};
$('create').onsubmit = e => {
  e.preventDefault();
  const f = e.target;
  run(async () => {
    const res = await api('POST', '/channels', {name: f.elements.namedItem('name').value, purpose: f.purpose.value, privacy: f.privacy.value, member_ids: [...f.member_ids.selectedOptions].map(o => +o.value)});
    f.reset(); await loadChannels(); await open(res.data.id);
  });
};
$('cancelReply').onclick = () => setReply(null);
$('closeThread').onclick = () => { threadOf = null; $('threadBox').hidden = true; };
$('join').onclick = () => run(async () => { await api('POST', `/channels/${channel.id}/join`); await loadChannels(); await open(channel.id); });
$('add').onclick = () => run(async () => { await api('POST', `/channels/${channel.id}/members`, {user_id: +$('invite').value}); await open(channel.id); });
$('privacy').onclick = () => run(async () => {
  const next = channel.privacy === 'private' ? 'public' : 'private';
  const reason = prompt(next === 'public' ? 'Mọi người dùng Discuss sẽ đọc được lịch sử. Lý do đổi:' : 'Lý do đổi:');
  if (!reason || !reason.trim()) return;
  await api('PATCH', `/channels/${channel.id}/privacy`, {privacy: next, reason, version: channel.version});
  await open(channel.id); await loadChannels();
});
$('older').onclick = () => run(async () => {
  const res = await api('GET', `/channels/${channel.id}/messages?before=${older}`);
  rows = res.data.concat(rows); older = res.next_before; renderMessages();
});
$('tz').textContent = Intl.DateTimeFormat().resolvedOptions().timeZone;
run(async () => {
  people = (await api('GET', '/users')).data;
  fillPeople($('create').elements.namedItem('member_ids'), []);
  await loadChannels();
});
setInterval(() => { if (channel && !document.hidden) run(refresh); }, 8000);
})();
</script>
@endsection
