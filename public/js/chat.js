<<<<<<< Updated upstream
const messages = document.querySelector('#messages');
const status = document.querySelector('#status');
const form = document.querySelector('#chat-form');
const input = document.querySelector('#message-input');
const sendButton = document.querySelector('#send-button');
const createButton = document.querySelector('#create-button');

function appendMessage(role, text) {
    const item = document.createElement('div');
    item.className = `message ${role}`;
    item.textContent = text;
    messages.appendChild(item);
    messages.scrollTop = messages.scrollHeight;
}

async function sendMessage(message) {
    sendButton.disabled = true;
    input.disabled = true;
    status.textContent = 'AI đang xử lý...';

    try {
        const response = await fetch('../api/chat.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message })
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Không thể kết nối Chat AI.');
        }

        appendMessage('assistant', result.data.reply);
        if (result.data.is_complete) {
            createButton.style.display = 'inline-block';
            input.disabled = true;
        }
        status.textContent = '';
    } catch (error) {
        status.textContent = error.message;
    } finally {
        sendButton.disabled = false;
        if (createButton.style.display !== 'inline-block') {
            input.disabled = false;
        }
        input.focus();
    }
}

form.addEventListener('submit', event => {
    event.preventDefault();
    const message = input.value.trim();
    if (message === '') {
        status.textContent = 'Bạn hãy nhập câu trả lời.';
        return;
    }
    appendMessage('user', message);
    input.value = '';
    sendMessage(message);
});

createButton.addEventListener('click', async () => {
    createButton.disabled = true;
    status.textContent = 'Đang tạo CV...';
    try {
        const response = await fetch('../api/create-cv.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({})
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Không thể tạo CV.');
        }
        window.location.href = `preview.php?cv_id=${result.data.cv_id}`;
    } catch (error) {
        createButton.disabled = false;
        status.textContent = error.message;
    }
});

sendMessage('');
=======
(() => {
  'use strict';
  const messagesEl = document.getElementById('chatMessages');
  const form = document.getElementById('chatForm');
  const input = document.getElementById('chatInput');
  const sendButton = document.getElementById('sendButton');
  const resetButton = document.getElementById('resetChat');

  let history = [];
  let completedCv = null;
  let busy = false;

  function addMessage(text, who) {
    const row = document.createElement('div');
    row.className = `message-row ${who === 'user' ? 'user-row' : 'bot-row'}`;
    const avatar = document.createElement('div');
    avatar.className = who === 'user' ? 'message-avatar user-avatar' : 'message-avatar';
    avatar.textContent = who === 'user' ? 'Bạn' : '✦';
    const bubble = document.createElement('div');
    bubble.className = 'message-bubble';
    const p = document.createElement('p');
    p.textContent = text;
    bubble.appendChild(p);
    row.append(avatar, bubble);
    messagesEl.appendChild(row);
    messagesEl.scrollTop = messagesEl.scrollHeight;
    return row;
  }

  function showTyping() {
    const row = document.createElement('div');
    row.className = 'message-row bot-row typing-row';
    row.innerHTML = '<div class="message-avatar">✦</div><div class="message-bubble typing"><span></span><span></span><span></span></div>';
    messagesEl.appendChild(row);
    messagesEl.scrollTop = messagesEl.scrollHeight;
    return row;
  }

  function showCreateButton(cv) {
    completedCv = cv;
    const wrap = document.createElement('div');
    wrap.className = 'create-result';
    const title = document.createElement('strong');
    title.textContent = 'Thông tin CV đã sẵn sàng!';
    const desc = document.createElement('p');
    desc.textContent = 'Bạn có thể tạo CV từ thông tin vừa cung cấp. Sau khi lưu, website sẽ mở trang xem trước để bạn kiểm tra và chỉnh sửa.';
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'create-cv-button';
    btn.textContent = '✦ Tạo CV của tôi';
    btn.addEventListener('click', saveCv);
    wrap.append(title, desc, btn);
    messagesEl.appendChild(wrap);
    messagesEl.scrollTop = messagesEl.scrollHeight;
  }

  async function saveCv() {
    if (!completedCv) return;
    const button = document.querySelector('.create-cv-button');
    button.disabled = true;
    button.textContent = 'Đang tạo và lưu CV...';
    try {
      const payload = {
        title: completedCv.title || 'CV mới',
        template_id: Number(completedCv.template_id || 1),
        data: completedCv.data
      };
      const response = await fetch('../api/save-cv.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(payload)
      });
      const result = await response.json();
      if (!response.ok || !result.success) throw new Error(result.message || 'Không thể lưu CV.');
      window.location.href = result.redirect;
    } catch (error) {
      addMessage('Mình chưa lưu được CV: ' + error.message + '. Bạn hãy thử bấm tạo CV lại nhé.', 'bot');
      button.disabled = false;
      button.textContent = '✦ Thử tạo CV lại';
    }
  }

  async function sendMessage(message) {
    if (busy || !message.trim()) return;
    busy = true;
    sendButton.disabled = true;
    input.disabled = true;
    addMessage(message, 'user');
    const typing = showTyping();
    try {
      const response = await fetch('../api/chat.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({message, history})
      });
      const result = await response.json();
      if (!response.ok || !result.success) throw new Error(result.message || 'Không thể kết nối AI.');
      typing.remove();
      addMessage(result.reply, 'bot');
      history.push({role: 'user', text: message});
      history.push({role: 'model', text: result.reply});
      if (history.length > 20) history = history.slice(-20);
      if (result.ready && result.cv) showCreateButton(result.cv);
    } catch (error) {
      typing.remove();
      addMessage('Xin lỗi, mình chưa xử lý được tin nhắn này. ' + error.message, 'bot');
    } finally {
      busy = false;
      sendButton.disabled = false;
      input.disabled = false;
      input.focus();
    }
  }

  form.addEventListener('submit', event => {
    event.preventDefault();
    const message = input.value.trim();
    if (!message || busy) return;
    input.value = '';
    sendMessage(message);
  });

  input.addEventListener('keydown', event => {
    if (event.key === 'Enter' && !event.shiftKey) {
      event.preventDefault();
      form.requestSubmit();
    }
  });

  resetButton.addEventListener('click', () => {
    if (busy) return;
    history = [];
    completedCv = null;
    messagesEl.innerHTML = '';
    const row = document.createElement('div');
    row.className = 'message-row bot-row';
    row.innerHTML = '<div class="message-avatar">✦</div><div class="message-bubble"><strong>Bắt đầu cuộc trò chuyện mới!</strong><p>Bạn muốn ứng tuyển vị trí công việc nào?</p></div>';
    messagesEl.appendChild(row);
    input.focus();
  });
})();
>>>>>>> Stashed changes
