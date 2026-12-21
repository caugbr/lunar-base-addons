/**
 * Lunar Base - Chat Rooms Floating Widget
 */
(function () {
  'use strict';

  const cfg = window.LUNAR_CHAT_CONFIG;
  if (!cfg) return;

  const storageKey = `lunar_chat_state_${cfg.userId}`;
  const el = (id) => document.getElementById(id);

  const root = el('lunar-chat-widget');
  const launcher = el('lunar-chat-launcher');
  const totalBadge = el('lunar-chat-total-badge');
  const panel = el('lunar-chat-panel');

  const viewRooms = el('lunar-chat-view-rooms');
  const roomsList = el('lunar-chat-rooms-list');

  const viewRoom = el('lunar-chat-view-room');
  const backBtn = el('lunar-chat-back-btn');
  const roomTitle = el('lunar-chat-room-title');
  const roomSubtitle = el('lunar-chat-room-subtitle');
  const notifyBtn = el('lunar-chat-notify-btn');
  const membersBtn = el('lunar-chat-members-btn');
  const membersDrawer = el('lunar-chat-members-drawer');
  const membersClose = el('lunar-chat-members-close');
  const membersList = el('lunar-chat-members-list');
  const lockBtn = el('lunar-chat-lock-btn');

  const pinnedBar = el('lunar-chat-pinned-bar');
  const pinnedJump = el('lunar-chat-pinned-jump');
  const pinnedAuthor = el('lunar-chat-pinned-author');
  const pinnedSnippet = el('lunar-chat-pinned-snippet');
  const unpinBtn = el('lunar-chat-unpin-btn');

  const messagesWrap = el('lunar-chat-messages');
  const messagesItems = el('lunar-chat-messages-items');
  const loadOlderBtn = el('lunar-chat-load-older');
  const newIndicator = el('lunar-chat-new-indicator');

  const mentionsBox = el('lunar-chat-mentions');

  const replyBar = el('lunar-chat-reply-bar');
  const replyAuthor = el('lunar-chat-reply-author');
  const replySnippet = el('lunar-chat-reply-snippet');
  const replyCancel = el('lunar-chat-reply-cancel');

  const attachmentBar = el('lunar-chat-attachment-bar');
  const attachmentPreview = el('lunar-chat-attachment-preview');
  const attachmentCancel = el('lunar-chat-attachment-cancel');
  const fileInput = el('lunar-chat-file-input');
  const attachBtn = el('lunar-chat-attach-btn');

  const form = el('lunar-chat-form');
  const input = el('lunar-chat-input');
  const sendBtn = el('lunar-chat-send-btn');
  const statusNotice = el('lunar-chat-status-notice');

  let state = loadState();
  let pollTimer = null;
  let lastMessageId = 0;
  let firstMessageId = 0;
  let replyToId = null;
  let currentRoomMeta = null;
  let roomMembers = [];
  let isFetching = false;

  // Anexo pendente
  let pendingAttachment = null;
  let pendingObjectUrl = null;

  // Controle de @menções
  let mentionMatches = [];
  let activeMentionIndex = 0;
  let activeMentionRange = null;

  // Som e título
  let audioCtx = null;
  let prevUnreadByRoom = null;
  let prevMentionByRoom = null;
  const baseTitle = document.title;

  // Lightbox / Slideshow
  let lightboxEl = null;
  let lightboxItems = [];
  let lightboxIndex = 0;
  let touchStartX = null;

  const notifyAudio = cfg.soundUrl ? new Audio(cfg.soundUrl) : null;
  if (notifyAudio) notifyAudio.volume = 0.5;

  const citationAudio = cfg.citationSoundUrl ? new Audio(cfg.citationSoundUrl) : null;
  if (citationAudio) citationAudio.volume = 0.65;

  function unlockAudio() {
    const AudioCtx = window.AudioContext || window.webkitAudioContext;
    if (AudioCtx) {
      if (!audioCtx) audioCtx = new AudioCtx();
      if (audioCtx.state === 'suspended') audioCtx.resume().catch(() => {});
    }
    if (notifyAudio && notifyAudio.readyState === 0) notifyAudio.load();
    if (citationAudio && citationAudio.readyState === 0) citationAudio.load();
  }

  function playAudioElement(audio) {
    if (!audio) return false;
    try {
      audio.currentTime = 0;
      audio.play().catch(() => {});
      return true;
    } catch {
      return false;
    }
  }

  function playNotificationSound() {
    if (playAudioElement(notifyAudio)) return;
    try {
      const AudioCtx = window.AudioContext || window.webkitAudioContext;
      if (!AudioCtx) return;
      if (!audioCtx) audioCtx = new AudioCtx();
      if (audioCtx.state === 'suspended') audioCtx.resume().catch(() => {});
      if (audioCtx.state !== 'running') return;

      const now = audioCtx.currentTime;
      [1046.5, 1318.5].forEach((freq, idx) => {
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        const start = now + idx * 0.075;
        osc.type = 'sine';
        osc.frequency.setValueAtTime(freq, start);
        gain.gain.setValueAtTime(0.0001, start);
        gain.gain.exponentialRampToValueAtTime(0.07, start + 0.015);
        gain.gain.exponentialRampToValueAtTime(0.0001, start + 0.18);
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.start(start);
        osc.stop(start + 0.19);
      });
    } catch {}
  }

  function playCitationSound() {
    if (playAudioElement(citationAudio)) return;
    playNotificationSound();
  }

  document.addEventListener('pointerdown', unlockAudio, { once: true, passive: true });
  document.addEventListener('keydown', unlockAudio, { once: true, passive: true });

  function loadState() {
    try {
      const raw = sessionStorage.getItem(storageKey);
      return raw ? JSON.parse(raw) : { isOpen: false, isMaximized: false, activeRoomUuid: null, drafts: {} };
    } catch {
      return { isOpen: false, isMaximized: false, activeRoomUuid: null, drafts: {} };
    }
  }

  function saveState() {
    try {
      sessionStorage.setItem(storageKey, JSON.stringify(state));
    } catch {}
  }

  function normalizeText(str) {
    return String(str || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
  }

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function escapeRegExp(str) {
    return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  }

  function formatBytes(bytes) {
    if (!bytes) return '0 KB';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
  }

  function highlightMentionsInPlainText(plainText) {
    let html = escapeHtml(plainText);
    if (!roomMembers.length) return html;

    const sorted = [...roomMembers].sort((a, b) => b.name.length - a.name.length);
    const pattern = sorted.map((m) => `@${escapeRegExp(escapeHtml(m.name))}`).join('|');
    if (!pattern) return html;

    const myNameNorm = normalizeText((roomMembers.find((m) => m.is_me) || {}).name || '');
    const regex = new RegExp(`(^|\\s)(${pattern})(?=\\s|$|[.,!?;:])`, 'gi');

    return html.replace(regex, (full, prefix, mentionToken) => {
      const isMe = myNameNorm && normalizeText(mentionToken.slice(1)) === myNameNorm;
      return `${prefix}<span class="lunar-chat-mention${isMe ? ' is-me' : ''}">${mentionToken}</span>`;
    });
  }

  function formatMessageBody(str) {
    const linkRegex = /(https?:\/\/[^\s<>"']+|www\.[^\s<>"']+\.[^\s<>"']+|[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})/g;
    const parts = String(str || '').split(linkRegex);

    return parts.map((part, idx) => {
      if (idx % 2 === 1) {
        const clean = part.replace(/[.,;!?)]+$/, '');
        const trail = part.slice(clean.length);
        const safeText = escapeHtml(clean);

        let href = safeText;
        let targetAttr = ' target="_blank" rel="noopener noreferrer nofollow"';

        if (/^www\./i.test(clean)) {
          href = `https://${safeText}`;
        } else if (!/^https?:\/\//i.test(clean)) {
          href = `mailto:${safeText}`;
          targetAttr = '';
        }

        return `<a href="${href}"${targetAttr}>${safeText}</a>${highlightMentionsInPlainText(trail)}`;
      }
      return highlightMentionsInPlainText(part);
    }).join('');
  }

  async function api(url, options = {}) {
    const isFormData = options.body instanceof FormData;
    const headers = {
      'Accept': 'application/json',
      'X-CSRF-TOKEN': cfg.csrf,
      ...(isFormData ? {} : { 'Content-Type': 'application/json' }),
      ...(options.headers || {}),
    };

    const res = await fetch(url, {
      credentials: 'same-origin',
      ...options,
      headers,
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
      throw new Error(data.message || 'Erro ao comunicar com o servidor.');
    }
    return data;
  }

  function isNearBottom() {
    return messagesWrap.scrollHeight - (messagesWrap.scrollTop + messagesWrap.clientHeight) < 60;
  }

  function scrollToBottom() {
    messagesWrap.scrollTop = messagesWrap.scrollHeight;
    newIndicator.hidden = true;
  }

  function updateTotalBadge(count) {
    if (count > 0) {
      const label = count > 99 ? '99+' : String(count);
      totalBadge.textContent = label;
      totalBadge.hidden = false;
      document.title = `(${label}) ${baseTitle}`;
    } else {
      totalBadge.hidden = true;
      document.title = baseTitle;
    }
  }

  function applyMaximizedState(isMax) {
    panel.classList.toggle('is-maximized', !!isMax);
    root.querySelectorAll('.js-chat-maximize').forEach((btn) => {
      const iconMax = btn.querySelector('.icon-maximize');
      const iconMin = btn.querySelector('.icon-minimize');
      if (iconMax && iconMin) {
        iconMax.style.display = isMax ? 'none' : '';
        iconMin.style.display = isMax ? '' : 'none';
      }
      btn.title = isMax ? 'Restaurar tamanho' : 'Maximizar';
    });
  }

  function toggleMaximize() {
    state.isMaximized = !state.isMaximized;
    saveState();
    applyMaximizedState(state.isMaximized);
  }

  function openWidget(skipAnimation = false) {
    state.isOpen = true;
    saveState();

    if (skipAnimation) {
      panel.classList.add('no-transition');
      launcher.classList.add('no-transition');
    }

    applyMaximizedState(state.isMaximized);
    launcher.classList.add('is-hidden');
    panel.classList.add('is-open');

    if (skipAnimation) {
      void panel.offsetWidth;
      panel.classList.remove('no-transition');
      launcher.classList.remove('no-transition');
    }

    if (state.activeRoomUuid) {
      showRoomView(state.activeRoomUuid);
    } else {
      showRoomsList();
    }

    schedulePolling();
  }

  function closeWidget() {
    state.isOpen = false;
    saveState();
    closeMentions();
    closeLightbox();
    panel.classList.remove('is-open');
    launcher.classList.remove('is-hidden');
    membersDrawer.hidden = true;
    schedulePolling();
    fetchSummary();
  }

  function showRoomsList() {
    state.activeRoomUuid = null;
    saveState();
    currentRoomMeta = null;
    roomMembers = [];
    closeMentions();
    closeLightbox();
    clearPendingAttachment();
    renderPinnedBar(null, false);
    membersDrawer.hidden = true;
    viewRoom.hidden = true;
    viewRooms.hidden = false;
    clearReply();
    fetchSummary();
    schedulePolling();
  }

  async function showRoomView(uuid) {
    state.activeRoomUuid = uuid;
    saveState();

    viewRooms.hidden = true;
    viewRoom.hidden = false;
    membersDrawer.hidden = true;
    closeMentions();
    closeLightbox();
    clearPendingAttachment();
    renderPinnedBar(null, false);
    messagesItems.innerHTML = '<div class="lunar-chat-empty">Carregando mensagens...</div>';
    lastMessageId = 0;
    firstMessageId = 0;
    loadOlderBtn.hidden = true;
    clearReply();

    input.value = (state.drafts && state.drafts[uuid]) ? state.drafts[uuid] : '';
    autoResizeInput();

    await fetchRoomMessages({ initial: true });
    schedulePolling();
  }

  // ===== Lightbox / Slideshow =====
  function ensureLightbox() {
    if (lightboxEl) return lightboxEl;

    const div = document.createElement('div');
    div.id = 'lunar-chat-lightbox';
    div.className = 'lunar-chat-lightbox';
    div.setAttribute('aria-hidden', 'true');
    div.innerHTML = `
      <div class="lunar-chat-lb-topbar">
        <div class="lunar-chat-lb-meta">
          <span class="lunar-chat-lb-counter"></span>
          <span class="lunar-chat-lb-caption"></span>
        </div>
        <div class="lunar-chat-lb-actions">
          <a href="#" class="lunar-chat-lb-btn js-lb-download" download>Baixar</a>
          <button type="button" class="lunar-chat-lb-btn lunar-chat-lb-close js-lb-close" title="Fechar (Esc)">×</button>
        </div>
      </div>
      <div class="lunar-chat-lb-stage">
        <button type="button" class="lunar-chat-lb-nav lunar-chat-lb-prev js-lb-prev" title="Anterior (←)">‹</button>
        <img src="" alt="" class="lunar-chat-lb-img">
        <button type="button" class="lunar-chat-lb-nav lunar-chat-lb-next js-lb-next" title="Próxima (→)">›</button>
      </div>
    `;

    document.body.appendChild(div);
    lightboxEl = div;

    div.querySelector('.js-lb-close').addEventListener('click', closeLightbox);
    div.querySelector('.js-lb-prev').addEventListener('click', () => stepLightbox(-1));
    div.querySelector('.js-lb-next').addEventListener('click', () => stepLightbox(1));

    // Fecha ao clicar fora da imagem e dos controles
    div.querySelector('.lunar-chat-lb-stage').addEventListener('click', (e) => {
      if (e.target === e.currentTarget) closeLightbox();
    });

    // Swipe no mobile
    const stage = div.querySelector('.lunar-chat-lb-stage');
    stage.addEventListener('touchstart', (e) => {
      if (e.touches.length === 1) touchStartX = e.touches[0].clientX;
    }, { passive: true });

    stage.addEventListener('touchend', (e) => {
      if (touchStartX === null || !e.changedTouches.length) return;
      const dx = e.changedTouches[0].clientX - touchStartX;
      touchStartX = null;
      if (Math.abs(dx) > 45) {
        stepLightbox(dx > 0 ? -1 : 1);
      }
    }, { passive: true });

    return lightboxEl;
  }

  function openLightbox(anchorEl) {
    const anchors = Array.from(messagesItems.querySelectorAll('.lunar-chat-att-image-wrap'));
    if (!anchors.length) return;

    lightboxItems = anchors.map((a) => {
      const msgEl = a.closest('.lunar-chat-msg');
      const authorEl = msgEl?.querySelector('.lunar-chat-msg-author');
      const timeEl = msgEl?.querySelector('.lunar-chat-msg-meta span');
      const author = msgEl?.classList.contains('is-mine') ? 'Você' : (authorEl?.textContent || '');
      const time = timeEl?.textContent || '';

      return {
        url: a.dataset.attUrl || a.getAttribute('href'),
        downloadUrl: a.dataset.attDownload || a.getAttribute('href'),
        name: a.dataset.attName || 'imagem',
        info: [author, time].filter(Boolean).join(' • '),
      };
    });

    lightboxIndex = Math.max(0, anchors.indexOf(anchorEl));

    ensureLightbox();
    updateLightboxView();
    lightboxEl.classList.add('is-open');
    lightboxEl.setAttribute('aria-hidden', 'false');
  }

  function updateLightboxView() {
    if (!lightboxEl || !lightboxItems.length) return;
    const item = lightboxItems[lightboxIndex];

    const img = lightboxEl.querySelector('.lunar-chat-lb-img');
    const counter = lightboxEl.querySelector('.lunar-chat-lb-counter');
    const caption = lightboxEl.querySelector('.lunar-chat-lb-caption');
    const download = lightboxEl.querySelector('.js-lb-download');

    img.src = item.url;
    img.alt = item.name;
    counter.textContent = `${lightboxIndex + 1} / ${lightboxItems.length}`;
    caption.textContent = item.info ? `${item.info} — ${item.name}` : item.name;
    download.href = item.downloadUrl;
    download.setAttribute('download', item.name);

    lightboxEl.classList.toggle('is-single', lightboxItems.length <= 1);
  }

  function stepLightbox(delta) {
    if (lightboxItems.length <= 1) return;
    lightboxIndex = (lightboxIndex + delta + lightboxItems.length) % lightboxItems.length;
    updateLightboxView();
  }

  function closeLightbox() {
    if (!lightboxEl) return;
    lightboxEl.classList.remove('is-open');
    lightboxEl.setAttribute('aria-hidden', 'true');
    const img = lightboxEl.querySelector('.lunar-chat-lb-img');
    if (img) img.src = '';
    lightboxItems = [];
  }

  async function fetchSummary() {
    if (isFetching) return;
    isFetching = true;
    try {
      const data = await api(cfg.endpoints.summary);
      const rooms = data.rooms || [];
      updateTotalBadge(data.total_unread || 0);

      if (prevUnreadByRoom !== null && prevMentionByRoom !== null) {
        const hasNewMention = rooms.some((r) => {
          const prevM = prevMentionByRoom[r.uuid] ?? 0;
          return r.notifications_enabled !== false && (r.unread_mention_count || 0) > prevM;
        });

        const hasNewInUnmutedRoom = rooms.some((r) => {
          const prev = prevUnreadByRoom[r.uuid] ?? 0;
          return r.notifications_enabled !== false && r.unread_count > prev;
        });

        if (hasNewMention) {
          playCitationSound();
        } else if (hasNewInUnmutedRoom) {
          playNotificationSound();
        }
      }

      prevUnreadByRoom = {};
      prevMentionByRoom = {};
      rooms.forEach((r) => {
        prevUnreadByRoom[r.uuid] = r.unread_count;
        prevMentionByRoom[r.uuid] = r.unread_mention_count || 0;
      });

      if (state.isOpen && !state.activeRoomUuid) {
        renderRoomsList(rooms);
      }
    } catch (err) {
      console.error(err);
    } finally {
      isFetching = false;
    }
  }

  function renderRoomsList(rooms) {
    if (!rooms.length) {
      roomsList.innerHTML = '<div class="lunar-chat-empty">Você ainda não participa de nenhuma sala.</div>';
      return;
    }

    roomsList.innerHTML = '';
    rooms.forEach((r) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'lunar-chat-room-item';
      btn.innerHTML = `
        <div class="lunar-chat-room-item-info">
          <div class="lunar-chat-room-item-top">
            <span class="lunar-chat-room-item-name">${r.is_locked ? '🔒 ' : ''}${escapeHtml(r.name)}</span>
            <span class="lunar-chat-room-item-time">${escapeHtml(r.last_message_time || '')}</span>
          </div>
          <div class="lunar-chat-room-item-preview">${escapeHtml(r.last_message_preview || 'Nenhuma mensagem ainda')}</div>
        </div>
        ${r.unread_count > 0 ? `<span class="lunar-chat-room-unread">${r.unread_count > 99 ? '99+' : r.unread_count}</span>` : ''}
      `;
      btn.addEventListener('click', () => showRoomView(r.uuid));
      roomsList.appendChild(btn);
    });
  }

  function renderPinnedBar(pinned, canModerate) {
    if (!pinned) {
      pinnedBar.hidden = true;
      pinnedBar.dataset.msgId = '';
      unpinBtn.hidden = true;
      return;
    }
    pinnedBar.dataset.msgId = pinned.id;
    pinnedAuthor.textContent = `Fixada (${pinned.author_name})`;
    pinnedSnippet.textContent = pinned.body;
    unpinBtn.hidden = !canModerate;
    pinnedBar.hidden = false;
  }

  async function fetchRoomMessages({ initial = false, beforeId = 0 } = {}) {
    if (!state.activeRoomUuid || isFetching) return;
    isFetching = true;

    try {
      let url = `${cfg.endpoints.roomBase}/${state.activeRoomUuid}/messages`;
      if (beforeId > 0) {
        url += `?before_id=${beforeId}`;
      } else if (!initial && lastMessageId > 0) {
        url += `?after_id=${lastMessageId}`;
      }

      const wasAtBottom = initial || isNearBottom();
      const prevScrollHeight = messagesWrap.scrollHeight;
      const data = await api(url);

      currentRoomMeta = data;
      if (Array.isArray(data.members) && data.members.length) {
        roomMembers = data.members;
      }

      if (prevUnreadByRoom && data.room) {
        prevUnreadByRoom[data.room.uuid] = 0;
        if (prevMentionByRoom) prevMentionByRoom[data.room.uuid] = 0;
        const remainingUnread = Object.values(prevUnreadByRoom).reduce((sum, n) => sum + n, 0);
        updateTotalBadge(remainingUnread);
      }

      roomTitle.textContent = data.room.name;
      roomSubtitle.textContent = data.room.is_locked
        ? 'Sala trancada'
        : (data.my_role === 'moderator' ? 'Moderador' : '');

      renderPinnedBar(data.pinned_message, data.my_role === 'moderator');
      updateNotifyIcon(data.notifications_enabled);
      updateComposerState(data);

      if (initial) {
        messagesItems.innerHTML = '';
        loadOlderBtn.hidden = !data.has_more;
        if (data.messages.length) {
          data.messages.forEach((m) => appendMessageNode(m));
          firstMessageId = data.messages[0].id;
          lastMessageId = data.messages[data.messages.length - 1].id;
        } else {
          messagesItems.innerHTML = '<div class="lunar-chat-empty">Nenhuma mensagem ainda. Diga oi!</div>';
        }
        scrollToBottom();
      } else if (beforeId > 0) {
        loadOlderBtn.hidden = !data.has_more;
        if (data.messages.length) {
          const frag = document.createDocumentFragment();
          data.messages.forEach((m) => frag.appendChild(buildMessageNode(m)));
          messagesItems.prepend(frag);
          firstMessageId = data.messages[0].id;
          messagesWrap.scrollTop = messagesWrap.scrollHeight - prevScrollHeight;
        }
      } else {
        if (Array.isArray(data.deleted_ids) && data.deleted_ids.length) {
          data.deleted_ids.forEach((id) => markMessageNodeDeleted(id));
        }
        if (data.messages.length) {
          const emptyEl = messagesItems.querySelector('.lunar-chat-empty');
          if (emptyEl) emptyEl.remove();

          let hasIncomingFromOther = false;
          let hasMentionToMe = false;

          data.messages.forEach((m) => {
            if (!messagesItems.querySelector(`[data-msg-id="${m.id}"]`)) {
              appendMessageNode(m);
              if (!m.is_mine && !m.is_deleted) {
                hasIncomingFromOther = true;
                if (m.mentions_me) hasMentionToMe = true;
              }
            }
          });
          lastMessageId = Math.max(lastMessageId, data.messages[data.messages.length - 1].id);

          if (data.notifications_enabled !== false) {
            if (hasMentionToMe) {
              playCitationSound();
            } else if (hasIncomingFromOther) {
              playNotificationSound();
            }
          }

          if (wasAtBottom) {
            scrollToBottom();
          } else {
            newIndicator.hidden = false;
          }
        }
      }
    } catch (err) {
      if (initial) showRoomsList();
      console.error(err);
    } finally {
      isFetching = false;
    }
  }

  function updateComposerState(data) {
    if (data.my_status === 'muted') {
      form.hidden = true;
      closeMentions();
      clearPendingAttachment();
      statusNotice.textContent = 'Você foi silenciado nesta sala.';
      statusNotice.hidden = false;
      return;
    }
    if (data.room.is_locked && data.my_role !== 'moderator') {
      form.hidden = true;
      closeMentions();
      clearPendingAttachment();
      statusNotice.textContent = 'Esta sala está trancada (somente leitura).';
      statusNotice.hidden = false;
      return;
    }
    statusNotice.hidden = true;
    form.hidden = false;
  }

  function updateNotifyIcon(enabled) {
    const onIcon = notifyBtn.querySelector('.icon-bell-on');
    const offIcon = notifyBtn.querySelector('.icon-bell-off');
    if (onIcon && offIcon) {
      onIcon.style.display = enabled ? '' : 'none';
      offIcon.style.display = enabled ? 'none' : '';
    }
  }

  function buildAttachmentHtml(att) {
    if (!att) return '';
    if (att.type === 'image') {
      return `
        <a href="${escapeHtml(att.url)}"
           data-att-url="${escapeHtml(att.url)}"
           data-att-download="${escapeHtml(att.download_url || att.url)}"
           data-att-name="${escapeHtml(att.name)}"
           class="lunar-chat-att-image-wrap"
           title="Ampliar imagem">
          <img src="${escapeHtml(att.url)}" alt="${escapeHtml(att.name)}" loading="lazy">
        </a>
      `;
    }
    return `
      <a href="${escapeHtml(att.download_url || att.url)}" class="lunar-chat-att-file" download>
        <span class="lunar-chat-att-file-badge">${escapeHtml(att.ext || 'FILE')}</span>
        <span class="lunar-chat-att-file-info">
          <strong>${escapeHtml(att.name)}</strong>
          <small>${formatBytes(att.size)} • Baixar</small>
        </span>
      </a>
    `;
  }

  function buildMessageNode(m) {
    const wrap = document.createElement('div');
    wrap.className = `lunar-chat-msg${m.is_mine ? ' is-mine' : ''}${m.is_deleted ? ' is-deleted' : ''}`;
    wrap.dataset.msgId = m.id;

    let quoteHtml = '';
    if (!m.is_deleted && m.reply_to) {
      quoteHtml = `
        <div class="lunar-chat-msg-quote" data-jump-id="${m.reply_to.id}">
          <strong>${escapeHtml(m.reply_to.author_name)}</strong>: ${escapeHtml(m.reply_to.body)}
        </div>
      `;
    }

    const authorHtml = !m.is_mine
      ? `<div class="lunar-chat-msg-author">${escapeHtml(m.author_name)}</div>`
      : '';

    const attHtml = !m.is_deleted && m.attachment ? buildAttachmentHtml(m.attachment) : '';
    const textHtml = !m.is_deleted && m.body
      ? `<div class="lunar-chat-msg-text">${formatMessageBody(m.body)}</div>`
      : '';

    const bodyHtml = m.is_deleted
      ? escapeHtml(m.deleted_label || 'Mensagem removida')
      : `${attHtml}${textHtml}`;

    const actionsHtml = !m.is_deleted
      ? `
        <button type="button" class="lunar-chat-msg-action js-reply-msg">Responder</button>
        ${m.can_pin ? `<button type="button" class="lunar-chat-msg-action js-pin-msg">${m.is_pinned ? 'Desafixar' : 'Fixar'}</button>` : ''}
        ${m.can_delete ? '<button type="button" class="lunar-chat-msg-action js-delete-msg">Apagar</button>' : ''}
      `
      : '';

    wrap.innerHTML = `
      ${authorHtml}
      <div class="lunar-chat-msg-bubble">
        ${quoteHtml}
        ${bodyHtml}
      </div>
      <div class="lunar-chat-msg-meta">
        <span>${escapeHtml(m.time)}</span>
        ${actionsHtml}
      </div>
    `;

    const replyBtn = wrap.querySelector('.js-reply-msg');
    if (replyBtn) replyBtn.addEventListener('click', () => setReply(m));

    const pinBtn = wrap.querySelector('.js-pin-msg');
    if (pinBtn) pinBtn.addEventListener('click', () => togglePinMessage(m.id));

    const deleteBtn = wrap.querySelector('.js-delete-msg');
    if (deleteBtn) deleteBtn.addEventListener('click', () => deleteMessage(m.id, wrap));

    const quoteEl = wrap.querySelector('.lunar-chat-msg-quote');
    if (quoteEl) {
      quoteEl.addEventListener('click', () => {
        const target = messagesItems.querySelector(`[data-msg-id="${quoteEl.dataset.jumpId}"]`);
        if (target) target.scrollIntoView({ behavior: 'smooth', block: 'center' });
      });
    }

    return wrap;
  }

  function appendMessageNode(m) {
    messagesItems.appendChild(buildMessageNode(m));
  }

  function markMessageNodeDeleted(id) {
    const node = messagesItems.querySelector(`[data-msg-id="${id}"]`);
    if (!node || node.classList.contains('is-deleted')) return;
    node.classList.add('is-deleted');
    const bubble = node.querySelector('.lunar-chat-msg-bubble');
    if (bubble) bubble.textContent = 'Mensagem removida';
    node.querySelectorAll('.lunar-chat-msg-action').forEach((b) => b.remove());
    if (pinnedBar.dataset.msgId && Number(pinnedBar.dataset.msgId) === Number(id)) {
      renderPinnedBar(null, false);
    }
  }

  // ===== Anexos & Ctrl+V =====
  function setPendingAttachment(file) {
    if (!file) return;
    const maxBytes = (cfg.maxAttachmentMb || 5) * 1024 * 1024;
    if (file.size > maxBytes) {
      alert(`O arquivo excede o limite de ${cfg.maxAttachmentMb || 5} MB.`);
      return;
    }

    clearPendingAttachment();
    pendingAttachment = file;

    const isImg = file.type && file.type.startsWith('image/');
    if (isImg) {
      pendingObjectUrl = URL.createObjectURL(file);
      attachmentPreview.innerHTML = `
        <img src="${pendingObjectUrl}" alt="Preview">
        <div class="lunar-chat-attachment-preview-meta">
          <strong>${escapeHtml(file.name || 'imagem.png')}</strong>
          <small>${formatBytes(file.size)}</small>
        </div>
      `;
    } else {
      attachmentPreview.innerHTML = `
        <span class="lunar-chat-att-file-badge">${escapeHtml((file.name.split('.').pop() || 'FILE').toUpperCase())}</span>
        <div class="lunar-chat-attachment-preview-meta">
          <strong>${escapeHtml(file.name)}</strong>
          <small>${formatBytes(file.size)}</small>
        </div>
      `;
    }

    attachmentBar.hidden = false;
    input.focus();
  }

  function clearPendingAttachment() {
    pendingAttachment = null;
    if (pendingObjectUrl) {
      URL.revokeObjectURL(pendingObjectUrl);
      pendingObjectUrl = null;
    }
    if (fileInput) fileInput.value = '';
    attachmentPreview.innerHTML = '';
    attachmentBar.hidden = true;
  }

  // ===== Fixar Mensagem =====
  async function togglePinMessage(messageId) {
    if (!state.activeRoomUuid) return;
    try {
      const data = await api(`${cfg.endpoints.roomBase}/${state.activeRoomUuid}/pin`, {
        method: 'PATCH',
        body: JSON.stringify({ message_id: messageId }),
      });

      renderPinnedBar(data.pinned_message, currentRoomMeta?.my_role === 'moderator');

      messagesItems.querySelectorAll('.lunar-chat-msg').forEach((node) => {
        const btn = node.querySelector('.js-pin-msg');
        if (!btn) return;
        const isNowPinned = data.pinned_message_id && Number(node.dataset.msgId) === Number(data.pinned_message_id);
        btn.textContent = isNowPinned ? 'Desafixar' : 'Fixar';
      });
    } catch (err) {
      alert(err.message);
    }
  }

  // ===== @Menções =====
  function checkMentionsTrigger() {
    if (!roomMembers.length || form.hidden) {
      closeMentions();
      return;
    }

    const cursorPos = input.selectionStart ?? input.value.length;
    const textBefore = input.value.slice(0, cursorPos);
    const match = textBefore.match(/(?:^|\s)@([^\s@]{0,30})$/);
    if (!match) {
      closeMentions();
      return;
    }

    const queryNorm = normalizeText(match[1]);
    const atStart = textBefore.length - match[1].length - 1;

    mentionMatches = roomMembers.filter((m) => {
      if (m.is_me) return false;
      if (!queryNorm) return true;
      return normalizeText(m.name).includes(queryNorm);
    });

    if (!mentionMatches.length) {
      closeMentions();
      return;
    }

    activeMentionRange = { start: atStart, end: cursorPos };
    activeMentionIndex = 0;
    renderMentions();
  }

  function renderMentions() {
    mentionsBox.innerHTML = '';
    mentionMatches.forEach((m, idx) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = `lunar-chat-mention-item${idx === activeMentionIndex ? ' is-active' : ''}`;
      btn.innerHTML = `
        <span>@${escapeHtml(m.name)}</span>
        ${m.role === 'moderator' ? '<span class="lunar-chat-mention-role">Moderador</span>' : ''}
      `;
      btn.addEventListener('mousedown', (e) => {
        e.preventDefault();
        applyMention(m);
      });
      mentionsBox.appendChild(btn);
    });
    mentionsBox.hidden = false;
  }

  function applyMention(member) {
    if (!member || !activeMentionRange) return;

    const before = input.value.slice(0, activeMentionRange.start);
    const after = input.value.slice(activeMentionRange.end);
    const inserted = `@${member.name} `;

    input.value = before + inserted + after;
    const newCursor = before.length + inserted.length;
    input.focus();
    input.setSelectionRange(newCursor, newCursor);

    if (state.activeRoomUuid) {
      state.drafts = state.drafts || {};
      state.drafts[state.activeRoomUuid] = input.value;
      saveState();
    }
    autoResizeInput();
    closeMentions();
  }

  function closeMentions() {
    mentionsBox.hidden = true;
    mentionsBox.innerHTML = '';
    mentionMatches = [];
    activeMentionIndex = 0;
    activeMentionRange = null;
  }

  function setReply(m) {
    replyToId = m.id;
    replyAuthor.textContent = `Respondendo a ${m.author_name}`;
    replySnippet.textContent = m.body || (m.attachment ? m.attachment.name : '');
    replyBar.hidden = false;
    input.focus();
  }

  function clearReply() {
    replyToId = null;
    replyBar.hidden = true;
    replyAuthor.textContent = '';
    replySnippet.textContent = '';
  }

  async function deleteMessage(id) {
    try {
      const res = await api(`${cfg.endpoints.messageDeleteBase}/${id}`, { method: 'DELETE' });
      markMessageNodeDeleted(id);
      if (res.pinned_message_id === null) {
        renderPinnedBar(null, false);
      }
    } catch (err) {
      alert(err.message);
    }
  }

  async function sendMessage(e) {
    if (e) e.preventDefault();
    if (!state.activeRoomUuid) return;

    const text = input.value.trim();
    if (!text && !pendingAttachment) return;

    closeMentions();
    sendBtn.disabled = true;

    try {
      let fetchBody;
      if (pendingAttachment) {
        const fd = new FormData();
        fd.append('body', text);
        if (replyToId) fd.append('reply_to_id', String(replyToId));
        fd.append('attachment', pendingAttachment, pendingAttachment.name || `imagem-${Date.now()}.png`);
        fetchBody = fd;
      } else {
        fetchBody = JSON.stringify({
          body: text,
          reply_to_id: replyToId,
        });
      }

      const data = await api(`${cfg.endpoints.roomBase}/${state.activeRoomUuid}/messages`, {
        method: 'POST',
        body: fetchBody,
      });

      const emptyEl = messagesItems.querySelector('.lunar-chat-empty');
      if (emptyEl) emptyEl.remove();

      appendMessageNode(data.message);
      lastMessageId = Math.max(lastMessageId, data.message.id);

      input.value = '';
      if (state.drafts) {
        delete state.drafts[state.activeRoomUuid];
        saveState();
      }
      autoResizeInput();
      clearPendingAttachment();
      clearReply();
      scrollToBottom();
    } catch (err) {
      alert(err.message);
    } finally {
      sendBtn.disabled = false;
      input.focus();
    }
  }

  async function openMembersDrawer() {
    if (!state.activeRoomUuid) return;
    closeMentions();
    membersDrawer.hidden = false;
    membersList.innerHTML = '<div class="lunar-chat-empty">Carregando...</div>';

    try {
      const data = await api(`${cfg.endpoints.roomBase}/${state.activeRoomUuid}/members`);
      if (data.can_moderate) {
        lockBtn.hidden = false;
        lockBtn.textContent = data.is_locked ? 'Destrancar sala' : 'Trancar sala';
      } else {
        lockBtn.hidden = true;
      }

      membersList.innerHTML = '';
      data.members.forEach((m) => {
        const row = document.createElement('div');
        row.className = 'lunar-chat-member-row';

        const badges = [];
        if (m.role === 'moderator') badges.push('Moderador');
        if (m.status === 'muted') badges.push('Silenciado');
        if (m.status === 'banned') badges.push('Banido');

        row.innerHTML = `
          <div>
            <strong>${escapeHtml(m.name)}</strong>${m.is_me ? ' (você)' : ''}
            ${badges.length ? `<br><small style="color:var(--chat-muted)">${badges.join(' • ')}</small>` : ''}
          </div>
          <div class="lunar-chat-member-actions"></div>
        `;

        if (data.can_moderate && !m.is_me) {
          const actions = row.querySelector('.lunar-chat-member-actions');
          const muteBtn = document.createElement('button');
          muteBtn.type = 'button';
          muteBtn.className = 'lunar-chat-mini-btn';
          muteBtn.textContent = m.status === 'muted' ? 'Ativar' : 'Silenciar';
          muteBtn.addEventListener('click', () =>
            moderateMember(m.user_id, { status: m.status === 'muted' ? 'active' : 'muted' })
          );

          const banBtn = document.createElement('button');
          banBtn.type = 'button';
          banBtn.className = 'lunar-chat-mini-btn danger';
          banBtn.textContent = m.status === 'banned' ? 'Desbanir' : 'Banir';
          banBtn.addEventListener('click', () =>
            moderateMember(m.user_id, { status: m.status === 'banned' ? 'active' : 'banned' })
          );

          actions.appendChild(muteBtn);
          actions.appendChild(banBtn);
        }

        membersList.appendChild(row);
      });
    } catch (err) {
      membersList.innerHTML = `<div class="lunar-chat-empty">${escapeHtml(err.message)}</div>`;
    }
  }

  async function moderateMember(userId, payload) {
    try {
      await api(`${cfg.endpoints.roomBase}/${state.activeRoomUuid}/members/${userId}`, {
        method: 'PATCH',
        body: JSON.stringify(payload),
      });
      openMembersDrawer();
    } catch (err) {
      alert(err.message);
    }
  }

  function autoResizeInput() {
    input.style.height = 'auto';
    input.style.height = `${Math.min(input.scrollHeight, 105)}px`;
  }

  function schedulePolling() {
    if (pollTimer) clearInterval(pollTimer);

    const interval = state.isOpen ? cfg.pollingOpenMs : cfg.pollingClosedMs;
    pollTimer = setInterval(() => {
      if (document.hidden) {
        fetchSummary();
        return;
      }

      if (state.isOpen && state.activeRoomUuid) {
        fetchRoomMessages({ initial: false });
      } else {
        fetchSummary();
      }
    }, interval);
  }

  // Eventos
  launcher.addEventListener('click', () => openWidget(false));
  root.querySelectorAll('.js-chat-minimize').forEach((b) => b.addEventListener('click', closeWidget));
  root.querySelectorAll('.js-chat-maximize').forEach((b) => b.addEventListener('click', toggleMaximize));
  backBtn.addEventListener('click', showRoomsList);
  loadOlderBtn.addEventListener('click', () => fetchRoomMessages({ beforeId: firstMessageId }));
  newIndicator.addEventListener('click', scrollToBottom);
  replyCancel.addEventListener('click', clearReply);
  attachmentCancel.addEventListener('click', clearPendingAttachment);
  form.addEventListener('submit', sendMessage);

  // Abrir lightbox ao clicar em qualquer imagem da conversa
  messagesItems.addEventListener('click', (e) => {
    const anchor = e.target.closest('.lunar-chat-att-image-wrap');
    if (!anchor) return;
    if (e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return;
    e.preventDefault();
    openLightbox(anchor);
  });

  // Navegação por teclado no lightbox
  document.addEventListener('keydown', (e) => {
    if (!lightboxEl || !lightboxEl.classList.contains('is-open')) return;
    if (e.key === 'Escape') {
      e.preventDefault();
      closeLightbox();
    } else if (e.key === 'ArrowLeft') {
      e.preventDefault();
      stepLightbox(-1);
    } else if (e.key === 'ArrowRight') {
      e.preventDefault();
      stepLightbox(1);
    }
  });

  if (attachBtn && fileInput) {
    attachBtn.addEventListener('click', () => fileInput.click());
    fileInput.addEventListener('change', () => {
      if (fileInput.files && fileInput.files[0]) {
        setPendingAttachment(fileInput.files[0]);
      }
    });
  }

  input.addEventListener('paste', (e) => {
    if (!cfg.allowImages) return;
    const items = e.clipboardData?.items;
    if (!items) return;

    for (const item of items) {
      if (item.type && item.type.startsWith('image/')) {
        const file = item.getAsFile();
        if (file) {
          e.preventDefault();
          const ext = (file.type.split('/')[1] || 'png').replace('jpeg', 'jpg');
          const namedFile = new File([file], `imagem-${Date.now()}.${ext}`, { type: file.type });
          setPendingAttachment(namedFile);
          break;
        }
      }
    }
  });

  pinnedJump.addEventListener('click', () => {
    const id = pinnedBar.dataset.msgId;
    if (!id) return;
    const target = messagesItems.querySelector(`[data-msg-id="${id}"]`);
    if (target) target.scrollIntoView({ behavior: 'smooth', block: 'center' });
  });

  unpinBtn.addEventListener('click', () => togglePinMessage(null));

  input.addEventListener('input', () => {
    autoResizeInput();
    checkMentionsTrigger();
    if (state.activeRoomUuid) {
      state.drafts = state.drafts || {};
      state.drafts[state.activeRoomUuid] = input.value;
      saveState();
    }
  });

  input.addEventListener('click', checkMentionsTrigger);

  input.addEventListener('keydown', (e) => {
    if (!mentionsBox.hidden && mentionMatches.length) {
      if (e.key === 'ArrowDown') {
        e.preventDefault();
        activeMentionIndex = (activeMentionIndex + 1) % mentionMatches.length;
        renderMentions();
        return;
      }
      if (e.key === 'ArrowUp') {
        e.preventDefault();
        activeMentionIndex = (activeMentionIndex - 1 + mentionMatches.length) % mentionMatches.length;
        renderMentions();
        return;
      }
      if (e.key === 'Enter' || e.key === 'Tab') {
        e.preventDefault();
        applyMention(mentionMatches[activeMentionIndex]);
        return;
      }
      if (e.key === 'Escape') {
        e.preventDefault();
        closeMentions();
        return;
      }
    }

    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      sendMessage();
    }
  });

  notifyBtn.addEventListener('click', async () => {
    if (!state.activeRoomUuid || !currentRoomMeta) return;
    try {
      const next = !currentRoomMeta.notifications_enabled;
      const res = await api(`${cfg.endpoints.roomBase}/${state.activeRoomUuid}/preferences`, {
        method: 'PATCH',
        body: JSON.stringify({ notifications_enabled: next }),
      });
      currentRoomMeta.notifications_enabled = res.notifications_enabled;
      updateNotifyIcon(res.notifications_enabled);
    } catch (err) {
      alert(err.message);
    }
  });

  membersBtn.addEventListener('click', openMembersDrawer);
  membersClose.addEventListener('click', () => { membersDrawer.hidden = true; });

  lockBtn.addEventListener('click', async () => {
    if (!state.activeRoomUuid) return;
    try {
      await api(`${cfg.endpoints.roomBase}/${state.activeRoomUuid}/lock`, { method: 'PATCH' });
      await openMembersDrawer();
      await fetchRoomMessages({ initial: false });
    } catch (err) {
      alert(err.message);
    }
  });

  messagesWrap.addEventListener('scroll', () => {
    if (isNearBottom()) newIndicator.hidden = true;
  });

  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) {
      if (state.isOpen && state.activeRoomUuid) {
        fetchRoomMessages({ initial: false });
      } else {
        fetchSummary();
      }
      schedulePolling();
    }
  });

  const params = new URLSearchParams(window.location.search);
  const openChatUuid = params.get('open_chat');
  if (openChatUuid) {
    state.isOpen = true;
    state.activeRoomUuid = openChatUuid;
    saveState();
  }

  if (state.isOpen) {
    openWidget(true);
  } else {
    fetchSummary();
    schedulePolling();
  }
})();
