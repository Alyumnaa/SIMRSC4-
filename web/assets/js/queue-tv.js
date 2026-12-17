'use strict';

(() => {
    const body = document.body;
    const endpoint = body.dataset.queuePoll;
    const number = document.getElementById('tv-number');
    const counter = document.getElementById('tv-counter');
    const recentList = document.getElementById('tv-recent-list');
    const sync = document.getElementById('tv-sync');
    const clock = document.getElementById('tv-clock');
    const refresh = document.getElementById('tv-refresh');
    const sound = document.getElementById('tv-sound');
    let active = false;
    let pending = false;
    let delay = 20000;
    let timer = null;
    let seenEvent = Math.max(0, ...Array.from(recentList ? recentList.querySelectorAll('[data-event-id]') : [], (item) => Number(item.dataset.eventId) || 0));

    function tickClock() {
        clock.textContent = new Intl.DateTimeFormat('id-ID', {
            timeZone: 'Asia/Jakarta', dateStyle: 'full', timeStyle: 'medium'
        }).format(new Date()) + ' WIB';
    }

    function announce(item) {
        if (!active || !item || !('speechSynthesis' in window)) return;
        const utterance = new SpeechSynthesisUtterance(item.ticket + (item.counter ? ', loket ' + item.counter : ''));
        utterance.lang = 'id-ID';
        window.speechSynthesis.speak(utterance);
    }

    function render(data) {
        const current = data.current;
        number.textContent = current ? current.ticket : '—';
        counter.textContent = current && current.counter ? 'LOKET ' + current.counter : 'MENUNGGU PANGGILAN';
        if (recentList) {
            recentList.replaceChildren();
            (data.recent || []).slice(0, 3).forEach((item) => {
                const row = document.createElement('li');
                row.dataset.eventId = String(item.event_id);
                const ticket = document.createElement('span');
                ticket.textContent = item.ticket;
                const desk = document.createElement('strong');
                desk.textContent = item.counter ? 'Loket ' + item.counter : '—';
                row.append(ticket, desk);
                recentList.append(row);
            });
        }
        const latest = (data.recent || []).reduce((value, item) => Math.max(value, Number(item.event_id) || 0), 0);
        if (latest > seenEvent) {
            const newest = (data.recent || []).find((item) => Number(item.event_id) === latest);
            seenEvent = latest;
            announce(newest);
        }
        sync.textContent = 'Sinkronisasi terakhir: ' + new Intl.DateTimeFormat('id-ID', {
            timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', second: '2-digit'
        }).format(new Date()) + ' WIB';
    }

    async function poll() {
        if (pending || document.hidden) return;
        pending = true;
        try {
            const response = await fetch(endpoint, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (!response.ok) throw new Error('HTTP ' + response.status);
            render(await response.json());
            delay = 20000;
        } catch (error) {
            sync.textContent = 'Gagal menyinkronkan antrean. Mencoba kembali…';
            delay = Math.min(120000, Math.max(30000, delay * 2));
        } finally {
            pending = false;
            window.clearTimeout(timer);
            timer = window.setTimeout(poll, delay);
        }
    }

    refresh.addEventListener('click', poll);
    if (sound) {
        sound.addEventListener('click', () => {
            active = true;
            sound.textContent = 'Suara Aktif';
            sound.setAttribute('aria-pressed', 'true');
            if ('speechSynthesis' in window) {
                window.speechSynthesis.cancel();
                const ready = new SpeechSynthesisUtterance('Suara antrian diaktifkan');
                ready.lang = 'id-ID';
                window.speechSynthesis.speak(ready);
            }
        });
    }
    document.addEventListener('visibilitychange', () => {
        window.clearTimeout(timer);
        if (!document.hidden) poll();
    });
    tickClock();
    window.setInterval(tickClock, 1000);
    poll();
})();
