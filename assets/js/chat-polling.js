(function () {
  const chatBox = document.querySelector('.chat-messages[data-order-id]');
  if (!chatBox) return;

  const orderId = chatBox.dataset.orderId;
  let lastId = parseInt(chatBox.dataset.lastId || '0', 10);
  let isFetching = false;

  // Scroll otomatis ke pesan paling bawah saat halaman dibuka
  chatBox.scrollTop = chatBox.scrollHeight;

  function appendMessage(msg) {
    const emptyHint = chatBox.querySelector('.chat-empty-hint');
    if (emptyHint) {
      emptyHint.remove();
    }

    const row = document.createElement('div');
    row.className = 'chat-bubble-row ' + (msg.is_own ? 'chat-bubble-row--client' : 'chat-bubble-row--freelancer');

    const label = document.createElement('span');
    label.className = 'caption';
    label.textContent = msg.sender_name + ' (' + msg.role_label + ')';

    const bubble = document.createElement('div');
    bubble.className = 'chat-bubble';

    // Pecah baris baru secara aman tanpa innerHTML mentah (mencegah XSS)
    const lines = String(msg.message_text).split('\n');
    lines.forEach(function (line, index) {
      if (index > 0) {
        bubble.appendChild(document.createElement('br'));
      }
      bubble.appendChild(document.createTextNode(line));
    });

    row.appendChild(label);
    row.appendChild(bubble);
    chatBox.appendChild(row);
  }

  async function pollMessages() {
    if (isFetching) return;
    isFetching = true;

    try {
      const response = await fetch(
        '../pages/chat-messages.php?order_id=' + encodeURIComponent(orderId) + '&after_id=' + lastId,
        { credentials: 'same-origin' }
      );

      if (!response.ok) return;

      const data = await response.json();
      if (Array.isArray(data.messages) && data.messages.length > 0) {
        data.messages.forEach(function (msg) {
          if (msg.id > lastId) {
            appendMessage(msg);
            lastId = msg.id;
          }
        });
        chatBox.dataset.lastId = String(lastId);
        chatBox.scrollTop = chatBox.scrollHeight;
      }
    } catch (err) {
      // Abaikan sementara jika koneksi terputus sesaat, coba lagi di interval berikutnya
    } finally {
      isFetching = false;
    }
  }

  setInterval(pollMessages, 3000);
})();