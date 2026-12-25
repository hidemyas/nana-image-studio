(() => {
	'use strict';
	const form = document.querySelector('#wpai-settings form');
	if (!form) return;
	const rows = form.querySelector('#wpai-rows');
	const add = form.querySelector('#wpai-add');
	const test = form.querySelector('#wpai-test');
	const status = form.querySelector('#wpai-status');
	const source = form.querySelector('#wpai-source');
	const clear = form.querySelector('#wpai-clear');
	const key = form.elements.namedItem('key');
	const sync = () => {
		const items = [...rows.children];
		if (!rows.querySelector(':checked')) items[0].querySelector('input').checked = true;
		items.forEach((row,i) => {
			const radio = row.querySelector('input');
			radio.value = i;
			row.classList.toggle('wa-selected',radio.checked);
			row.querySelector('button').hidden = items.length === 1;
		});
		add.disabled = items.length >= 50;
		test.disabled = !!clear?.querySelector('input').checked;
	};
	add.hidden = test.hidden = false;
	add.onclick = () => {
		const row = rows.firstElementChild.cloneNode(true);
		row.querySelector('input').checked = false;
		const title = row.querySelector('input[type=text]');
		title.value = row.querySelector('textarea').value = '';
		rows.append(row);
		sync();
		title.focus();
		status.textContent = '';
	};
	rows.onclick = e => {
		if (e.target.closest('button') && rows.children.length > 1) {
			e.target.closest('article').remove();
			sync();
			status.textContent = '';
		}
	};
	form.oninput = () => {
		if (key && clear && key.value) clear.querySelector('input').checked = false;
		status.textContent = '';
		status.className = '';
		sync();
	};
	sync();
	async function submit(op) {
		const data = new FormData(form);
		data.set('action','nana_studio');
		data.set('op',op);
		const fields = form.querySelector('fieldset');
		const save = form.querySelector('[type=submit]');
		fields.disabled = save.disabled = true;
		status.textContent = '…';
		try {
			const response = await fetch(window.ajaxurl,{method:'POST',body:data});
			const result = await response.json().catch(()=>null);
			if (!result?.success) throw new Error(result?.data || status.dataset.error);
			if (op === 'settings') {
				if (key) {
					key.value = '';
					key.placeholder = result.data ? '••••••••••••' : 'Google AI Studio';
				}
				if (clear) {
					clear.hidden = result.data !== 'Nana Image Studio';
					clear.querySelector('input').checked = false;
				}
				source.textContent = result.data ? source.dataset.source+' · '+result.data : source.dataset.empty;
			}
			status.textContent = op==='settings' ? status.dataset.saved : status.dataset.tested;
			status.className = 'wa-ok';
		} catch (error) {
			status.textContent = error.message;
			status.className = 'wa-error';
		} finally {
			fields.disabled = save.disabled = false;
			sync();
		}
	}
	test.onclick = () => submit('test');
	if (window.ajaxurl) form.onsubmit = e => { e.preventDefault(); submit('settings'); };
})();

