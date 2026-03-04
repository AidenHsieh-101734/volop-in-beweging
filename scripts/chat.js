(function(){
  const thread = document.getElementById('chatThread');
  if (!thread) return;
  const form = document.getElementById('chatForm');
  const input = document.getElementById('chatInput');
  const userId = parseInt(thread.dataset.userId, 10);
  const partnerId = parseInt(thread.dataset.partnerId, 10);
  const fetchUrl = thread.dataset.fetchUrl;

  const h = (s) => { const d = document.createElement('div'); d.textContent = s; return d.innerHTML; };
  const nl2br = (s) => h(s).replace(/\n/g, '<br>');

  const existing = thread.querySelectorAll('[data-id]');
  let lastId = 0;
  existing.forEach(el => { const id = parseInt(el.getAttribute('data-id')||'0',10); if (id>lastId) lastId=id; });

  const isNearBottom = () => {
    return thread.scrollHeight - thread.scrollTop - thread.clientHeight < 60;
  };
  const scrollToBottom = () => { thread.scrollTop = thread.scrollHeight; };

  function appendMessage(m){
    const mine = parseInt(m.sender_id) === userId;
    const bubble = document.createElement('div');
    bubble.className = 'bubble ' + (mine ? 'me' : 'them') + ' new';
    bubble.setAttribute('data-id', String(m.id));
    bubble.innerHTML = `<div class="small" style="opacity:.8;">${h(m.sender_name)} — ${h(m.created_at)}</div><div>${nl2br(m.message)}</div>`;
    thread.appendChild(bubble);
    if (window.anime){
      anime({ targets: bubble, translateY: [10,0], opacity:[0,1], duration: 280, easing:'easeOutQuad' });
    }
    setTimeout(()=> bubble.classList.remove('new'), 400);
  }

  async function fetchNew(){
    const nearBottom = isNearBottom();
    try{
      const res = await fetch(fetchUrl, { cache: 'no-store' });
      const data = await res.json();
      if (!data || !Array.isArray(data.messages)) return;
      const msgs = data.messages;
      let appended = false;
      for (const m of msgs){
        const id = parseInt(m.id);
        if (id > lastId){
          appendMessage(m);
          lastId = id;
          appended = true;
        }
      }
      const empty = document.getElementById('emptyMsg');
      if (appended && empty) empty.remove();
      if (appended && nearBottom) scrollToBottom();
    }catch(e){}
  }

  if (form) {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const formData = new FormData(form);
      try{
        await fetch('chat.php' + (partnerId ? ('?user_id='+partnerId) : ''), { method:'POST', headers:{'X-Requested-With':'XMLHttpRequest'}, body: formData });
        input.value = '';

        await fetchNew();
        setTimeout(fetchNew, 150);
      }catch(e){}
    });
  }

  if (input && form) {
    input.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        if (input.value.trim() !== '') {
          if (form.requestSubmit) {
            form.requestSubmit();
          } else {
            form.dispatchEvent(new Event('submit', {bubbles: true, cancelable: true}));
          }
        }
      }
    });
  }

  scrollToBottom();
  setInterval(fetchNew, 3000);
})();
