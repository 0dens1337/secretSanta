const telegram = window.Telegram?.WebApp;
telegram?.ready();
telegram?.expand();

const container = document.querySelector('#draws');
const message = document.querySelector('#message');
const initData = telegram?.initData || '';
const escape = value => String(value ?? '').replace(/[&<>"']/g, character => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[character]);
const showError = text => { message.textContent = text; message.classList.remove('hidden'); };

async function request(path, options = {}) {
    const response = await fetch(path, {
        ...options,
        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Telegram-Init-Data': initData, 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
    });
    if (!response.ok) throw new Error(response.status === 401 ? 'Откройте приложение через Telegram-бота.' : response.status === 409 ? 'Регистрация уже закрыта.' : 'Не удалось выполнить запрос. Попробуйте ещё раз.');
    return response.json();
}

async function refresh() {
    try {
        const draws = await request('/api/draws');
        container.innerHTML = draws.length ? draws.map(draw => {
            const open = draw.status === 'open';
            const badge = draw.status === 'drawn' ? 'Жеребьёвка завершена' : open ? 'Идёт регистрация' : 'Регистрация завершена';
            return `<article class="flex flex-col gap-5 rounded-[1.75rem] border border-[#e8e4d9] bg-white/90 p-7 shadow-xl shadow-[#3c5141]/5 transition hover:-translate-y-1 hover:shadow-2xl">
                <div class="flex items-center justify-between gap-2"><span class="rounded-full ${open ? 'bg-[#e6f1e8] text-[#35604c]' : 'bg-[#f8eddf] text-[#8e6540]'} px-3 py-1.5 text-xs font-semibold">${badge}</span><span class="text-2xl">✳</span></div>
                <div><h3 class="font-serif text-3xl">${escape(draw.title)}</h3><p class="mt-2 text-sm leading-relaxed text-[#728477]">${escape(draw.description || 'Подарки, сюрпризы и хорошее настроение ждут вас!')}</p></div>
                <div class="flex flex-wrap gap-3 text-xs text-[#6b806f]"><span>◷ До ${escape(new Date(draw.deadline).toLocaleString('ru-RU', { dateStyle: 'medium', timeStyle: 'short' }))}</span><span>♧ Участников: ${draw.participants_count}</span></div>
                ${draw.recipient ? `<div class="rounded-2xl bg-[#eef3e9] p-5"><p class="text-xs font-bold tracking-wider text-[#718878] uppercase">Ваш получатель 🎁</p><p class="mt-2 font-serif text-2xl">${escape(draw.recipient.name)}</p><p class="mt-2 text-sm text-[#566a5b]">${draw.recipient.wish ? `Пожелание: ${escape(draw.recipient.wish)}` : 'Пожелание пока не указано'}</p></div>` : draw.joined ? `<div class="rounded-2xl bg-[#f7f1e7] p-4 text-sm text-[#877150]">${draw.status === 'insufficient' ? 'Недостаточно участников для жеребьёвки.' : 'Вы участвуете! Получатель откроется после жеребьёвки.'}</div>` : ''}
                ${open ? `<form data-draw="${draw.id}" class="mt-auto flex flex-col gap-3"><label class="text-xs font-semibold text-[#697d6e]" for="name-${draw.id}">Ваше имя</label><input id="name-${draw.id}" name="name" type="text" required maxlength="255" autocomplete="name" value="${escape(draw.name ?? draw.suggested_name)}" placeholder="Как к вам обращаться?" class="w-full rounded-xl border border-[#dce4d9] bg-[#fafbf8] px-4 py-3 text-sm outline-none focus:border-[#477058]"><label class="text-xs font-semibold text-[#697d6e]" for="wish-${draw.id}">Ваше пожелание <span class="font-normal">(необязательно)</span></label><textarea id="wish-${draw.id}" name="wish" maxlength="1000" rows="2" placeholder="Что порадует вас в подарок?" class="w-full resize-none rounded-xl border border-[#dce4d9] bg-[#fafbf8] px-4 py-3 text-sm outline-none focus:border-[#477058]">${escape(draw.wish || '')}</textarea><button class="rounded-xl bg-[#234735] px-5 py-3.5 text-sm font-semibold text-white transition hover:bg-[#39654b]">${draw.joined ? 'Сохранить изменения' : 'Участвовать →'}</button></form>` : ''}
            </article>`;
        }).join('') : '<div class="rounded-3xl border border-[#e8e4d9] bg-white p-8 text-[#708577]">Пока нет доступных розыгрышей. Загляните позже ✨</div>';
        container.querySelectorAll('form').forEach(form => form.addEventListener('submit', async event => {
            event.preventDefault();
            const name = form.querySelector('input[name="name"]').value.trim();
            if (!name) { showError('Укажите имя для участия.'); return; }
            const button = form.querySelector('button');
            button.disabled = true;
            try {
                await request(`/api/draws/${form.dataset.draw}/join`, { method: 'POST', body: JSON.stringify({ name, wish: form.querySelector('textarea').value }) });
                message.classList.add('hidden');
                await refresh();
            } catch (error) { showError(error.message); button.disabled = false; }
        }));
    } catch (error) { container.innerHTML = ''; showError(error.message); }
}
refresh();
