(function () {
  'use strict';

  const form = document.getElementById('chatForm');
  const input = document.getElementById('chatInput');
  const messagesEl = document.getElementById('chatMessages');
  const sendButton = document.getElementById('sendButton');
  const resetButton = document.getElementById('resetChat');

  if (!form || !input || !messagesEl || !sendButton || !resetButton) {
    return;
  }

  const initialWelcome = messagesEl.innerHTML;
  let conversation = [];
  let sessionId = null;
  let currentStep = 'position';
  let collectedData = {};
  let busy = true;
  let completedCv = null;
  let avatarPath = '';

  const templates = [
    { id: 1, name: 'Modern', desc: 'Hai cột hiện đại', color: '#315c85' },
    { id: 2, name: 'Professional', desc: 'Doanh nghiệp, thanh lịch', color: '#203e5d' },
    { id: 3, name: 'Simple', desc: 'Tối giản, dễ đọc', color: '#333333' },
    { id: 4, name: 'Creative', desc: 'Sáng tạo, nổi bật', color: '#6544c7' },
    { id: 5, name: 'Student', desc: 'Sinh viên, dự án', color: '#138a72' },
    { id: 6, name: 'Executive', desc: 'Quản lý, cao cấp', color: '#b28b45' },
    { id: 7, name: 'Elegant', desc: 'Thanh lịch, tinh tế', color: '#9a526c' },
    { id: 8, name: 'ATS Friendly', desc: 'Thân thiện với ATS', color: '#222222' }
  ];

  function setBusy(value) {
    busy = value;
    sendButton.disabled = value || !sessionId;
    input.disabled = value || !sessionId;
    resetButton.disabled = value || !sessionId;
  }

  function addMessage(text, who) {
    const row = document.createElement('div');
    row.className = `message-row ${who === 'user' ? 'user-row' : 'bot-row'}`;

    const avatar = document.createElement('div');
    avatar.className = 'message-avatar';
    avatar.textContent = who === 'user' ? 'Bạn' : '✦';

    const bubble = document.createElement('div');
    bubble.className = 'message-bubble';
    bubble.textContent = text;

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

  function addCertificate(list, item) {
    const row = document.createElement('div');
    row.className = 'chat-cert-row';
    row.innerHTML = '<input placeholder="Tên chứng chỉ" aria-label="Tên chứng chỉ"><input placeholder="Đơn vị cấp" aria-label="Đơn vị cấp"><input placeholder="Năm cấp" aria-label="Năm cấp"><input placeholder="Mã chứng chỉ" aria-label="Mã chứng chỉ"><button type="button" aria-label="Xóa chứng chỉ">×</button>';

    const fields = row.querySelectorAll('input');
    fields[0].value = item.name || '';
    fields[1].value = item.issuer || '';
    fields[2].value = item.date || item.period || '';
    fields[3].value = item.credential_id || '';
    row.querySelector('button').addEventListener('click', () => row.remove());
    list.appendChild(row);
  }

  function showCreateButton(cv) {
    completedCv = cv;
    completedCv.data = completedCv.data || {};
    completedCv.data.personal = completedCv.data.personal || {};
    completedCv.data.certificates = completedCv.data.certificates || [];
    avatarPath = completedCv.data.personal.avatar || '';

    const wrap = document.createElement('section');
    wrap.className = 'create-result cv-finalize';

    const title = document.createElement('strong');
    title.textContent = 'Thông tin CV đã sẵn sàng!';

    const desc = document.createElement('p');
    desc.textContent = 'Trước khi tạo CV, hãy chọn bố cục, thêm ảnh đại diện và chứng chỉ nếu có. Bạn có thể bỏ qua những mục không cần.';

    const heading = document.createElement('h3');
    heading.textContent = '1. Chọn bố cục CV';

    const grid = document.createElement('div');
    grid.className = 'template-choice-grid';
    let selectedId = Number(completedCv.template_id || 1);

    templates.forEach((template) => {
      const card = document.createElement('button');
      card.type = 'button';
      card.className = `template-choice${template.id === selectedId ? ' selected' : ''}`;
      card.dataset.id = String(template.id);
      card.innerHTML = `<span class="template-swatch" style="--swatch:${template.color}"></span><b>${template.name}</b><small>${template.desc}</small>`;
      card.addEventListener('click', () => {
        selectedId = template.id;
        grid.querySelectorAll('.template-choice').forEach((item) => {
          item.classList.toggle('selected', item === card);
        });
      });
      grid.appendChild(card);
    });

    const avatarTitle = document.createElement('h3');
    avatarTitle.textContent = '2. Thêm ảnh đại diện (không bắt buộc)';

    const avatarRow = document.createElement('div');
    avatarRow.className = 'finalize-avatar-row';

    const avatarPreview = document.createElement('img');
    avatarPreview.alt = 'Ảnh đại diện';
    avatarPreview.className = 'finalize-avatar-preview';
    avatarPreview.src = avatarPath || '';
    avatarPreview.style.display = avatarPath ? 'block' : 'none';

    const avatarInput = document.createElement('input');
    avatarInput.type = 'file';
    avatarInput.accept = 'image/png,image/jpeg,image/webp';

    const avatarStatus = document.createElement('small');
    avatarStatus.textContent = 'JPG, PNG hoặc WEBP · Tối đa 3MB';

    avatarInput.addEventListener('change', async () => {
      const file = avatarInput.files[0];
      if (!file) {
        return;
      }
      if (file.size > 3 * 1024 * 1024) {
        avatarStatus.textContent = 'Ảnh vượt quá 3MB.';
        avatarInput.value = '';
        return;
      }

      const formData = new FormData();
      formData.append('avatar', file);
      formData.append('old_avatar', avatarPath);
      avatarStatus.textContent = 'Đang tải ảnh...';

      try {
        const response = await fetch('../api/upload-avatar.php', {
          method: 'POST',
          body: formData
        });
        const result = await readResponse(response);
        if (!response.ok || !result.success) {
          throw new Error(result.message || 'Không tải được ảnh.');
        }

        avatarPath = result.path;
        completedCv.data.personal.avatar = avatarPath;
        avatarPreview.src = avatarPath;
        avatarPreview.style.display = 'block';
        avatarStatus.textContent = 'Đã thêm ảnh đại diện.';
      } catch (error) {
        avatarStatus.textContent = error.message;
      }
    });

    const avatarControls = document.createElement('div');
    avatarControls.append(avatarInput, avatarStatus);
    avatarRow.append(avatarPreview, avatarControls);

    const certTitle = document.createElement('h3');
    certTitle.textContent = '3. Thêm chứng chỉ (nếu có)';

    const certList = document.createElement('div');
    certList.className = 'chat-cert-list';
    completedCv.data.certificates
      .filter((item) => item && Object.values(item).some((value) => String(value ?? '').trim() !== ''))
      .forEach((item) => addCertificate(certList, item));

    const addCert = document.createElement('button');
    addCert.type = 'button';
    addCert.className = 'add-certificate';
    addCert.textContent = '+ Thêm chứng chỉ';
    addCert.addEventListener('click', () => addCertificate(certList, {}));

    const save = document.createElement('button');
    save.type = 'button';
    save.className = 'create-cv-button';
    save.textContent = '✦ Hoàn tất và xem CV';
    save.addEventListener('click', () => {
      completedCv.template_id = selectedId;
      completedCv.data.personal.avatar = avatarPath;
      completedCv.data.certificates = Array.from(certList.querySelectorAll('.chat-cert-row'))
        .map((row) => {
          const values = [...row.querySelectorAll('input')].map((field) => field.value.trim());
          return {
            name: values[0],
            issuer: values[1],
            date: values[2],
            credential_id: values[3]
          };
        })
        .filter((item) => item.name || item.issuer || item.date || item.credential_id);
      saveCv(save);
    });

    wrap.append(title, desc, heading, grid, avatarTitle, avatarRow, certTitle, certList, addCert, save);
    messagesEl.appendChild(wrap);
    messagesEl.scrollTop = messagesEl.scrollHeight;
  }

  async function readResponse(response) {
    const text = await response.text();
    try {
      return JSON.parse(text);
    } catch (error) {
      throw new Error('Máy chủ trả dữ liệu không hợp lệ.');
    }
  }

  async function saveCv(button) {
    if (!completedCv || !sessionId) {
      return;
    }

    button.disabled = true;
    button.textContent = 'Đang tạo và lưu CV...';

    try {
      const payload = {
        title: completedCv.title || 'CV mới',
        template_id: Number(completedCv.template_id || 1),
        data: completedCv.data,
        chat_session_id: sessionId
      };
      const response = await fetch('../api/save-cv.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      const result = await readResponse(response);

      if (!response.ok || !result.success) {
        throw new Error(result.message || 'Không thể lưu CV.');
      }
      window.location.href = result.redirect;
    } catch (error) {
      addMessage(`Mình chưa lưu được CV: ${error.message}. Bạn có thể bấm hoàn tất lại.`, 'bot');
      button.disabled = false;
      button.textContent = '✦ Thử hoàn tất lại';
    }
  }

  function renderConversation() {
    messagesEl.innerHTML = initialWelcome;
    completedCv = null;

    if (conversation.length === 0) {
      return;
    }

    messagesEl.innerHTML = '';
    conversation.forEach((message) => {
      addMessage(message.text, message.role === 'user' ? 'user' : 'bot');
    });

    const lastMessage = conversation[conversation.length - 1];
    if (lastMessage.role === 'model' && lastMessage.ready === true && lastMessage.cv) {
      showCreateButton(lastMessage.cv);
    } else if (lastMessage.role === 'user') {
      input.value = lastMessage.text;
    }
  }

  function createRequestId() {
    if (window.crypto && typeof window.crypto.randomUUID === 'function') {
      return window.crypto.randomUUID();
    }
    return `${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 12)}`;
  }

  async function loadChatSession() {
    try {
      const response = await fetch('../api/chat-session.php');
      const result = await readResponse(response);
      if (!response.ok || !result.success) {
        throw new Error(result.message || 'Không thể tải cuộc trò chuyện.');
      }

      sessionId = Number(result.session_id);
      currentStep = result.current_step;
      conversation = result.chat_state.conversation;
      collectedData = result.chat_state.collected_data;
      renderConversation();
      setBusy(false);
    } catch (error) {
      addMessage(error.message, 'bot');
    }
  }

  async function sendMessage(message) {
    if (busy || !sessionId || !message.trim()) {
      return;
    }

    setBusy(true);
    const requestId = createRequestId();
    const lastMessage = conversation[conversation.length - 1];

    if (lastMessage && lastMessage.role === 'user' && lastMessage.text === message) {
      lastMessage.request_id = requestId;
    } else {
      conversation.push({ role: 'user', text: message, request_id: requestId });
      addMessage(message, 'user');
    }

    const typing = showTyping();

    try {
      const response = await fetch('../api/chat.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          session_id: sessionId,
          request_id: requestId,
          message
        })
      });
      const result = await readResponse(response);

      if (!response.ok || !result.success) {
        throw new Error(result.message || `Máy chủ trả lỗi HTTP ${response.status}.`);
      }
      if (typeof result.reply !== 'string' || !result.reply.trim()) {
        throw new Error('AI chưa trả về câu trả lời.');
      }

      const hasResponse = conversation.some((item) => (
        item.role === 'model' && item.request_id === result.request_id
      ));
      if (!hasResponse) {
        conversation.push({
          role: 'model',
          text: result.reply,
          request_id: result.request_id,
          ready: result.ready === true,
          cv: result.cv || null
        });
        addMessage(result.reply, 'bot');
      }

      currentStep = result.current_step;
      collectedData = result.collected_data;
      typing.remove();

      if (result.ready && result.cv) {
        showCreateButton(result.cv);
      }
    } catch (error) {
      typing.remove();
      addMessage(`Mình chưa gửi được tin nhắn đến AI. ${error.message} Nội dung bạn nhập vẫn được giữ lại.`, 'bot');
      if (!input.value.trim()) {
        input.value = message;
      }
    } finally {
      setBusy(false);
      input.focus();
    }
  }

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    const message = input.value.trim();
    if (!message || busy) {
      return;
    }
    input.value = '';
    sendMessage(message);
  });

  input.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && !event.shiftKey) {
      event.preventDefault();
      form.requestSubmit();
    }
  });

  resetButton.addEventListener('click', async () => {
    if (busy || !sessionId) {
      return;
    }
    const confirmed = window.confirm(
      'Cuộc trò chuyện đang làm sẽ bị xóa để bắt đầu mới. CV đã lưu sẽ không bị ảnh hưởng. Bạn có muốn tiếp tục không?'
    );
    if (!confirmed) {
      return;
    }

    setBusy(true);
    try {
      const response = await fetch('../api/chat-session.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'new', confirmed: true })
      });
      const result = await readResponse(response);
      if (!response.ok || !result.success) {
        throw new Error(result.message || 'Không thể tạo cuộc trò chuyện mới.');
      }

      sessionId = Number(result.session_id);
      currentStep = result.current_step;
      conversation = result.chat_state.conversation;
      collectedData = result.chat_state.collected_data;
      input.value = '';
      renderConversation();
    } catch (error) {
      addMessage(error.message, 'bot');
    } finally {
      setBusy(false);
      input.focus();
    }
  });

  setBusy(true);
  loadChatSession();
})();
