(() => {
	'use strict';
	const form = document.querySelector('.ng-private');
	if (!form) return;
	const field = form.elements.code;
	const output = form.querySelector('output');
	const status = form.querySelector('small');
	const reveal = form.querySelector('[data-reveal]');
	const edit = form.querySelector('[data-edit]');
	const save = form.querySelector('[type=submit]');
	let generation = 0, timeout;
	function mask() {
		generation++;
		clearTimeout(timeout);
		timeout = undefined;
		field.value = '';
		field.hidden = field.disabled = save.hidden = true;
		reveal.hidden = output.hidden = false;
		reveal.disabled = edit.disabled = save.disabled = false;
		output.textContent = '••••••••••';
		edit.textContent = 'ویرایش';
		reveal.textContent = 'نمایش';
		status.textContent = '';
	}
	async function send(mode) {
		const request = ++generation;
		const data = new FormData(form);
		data.set('mode', mode);
		reveal.disabled = edit.disabled = save.disabled = true;
		try {
			// WordPress's hidden field named "action" shadows HTMLFormElement.action.
			const response = await fetch(form.getAttribute('action'), {method:'POST', body:data, credentials:'same-origin', cache:'no-store', redirect:'error'});
			const result = await response.json();
			if (request !== generation) return;
			if (!response.ok || !result.success) throw new Error();
			mask();
			if (mode === 'reveal') {
				output.textContent = result.data || 'ثبت نشده';
				reveal.textContent = 'پنهان کردن';
				timeout = setTimeout(mask, 20000);
			} else {
				status.textContent = 'کد ملی ذخیره شد.';
			}
		} catch {
			if (request !== generation) return;
			mask();
			status.textContent = 'درخواست انجام نشد. صفحه را بازخوانی و دوباره تلاش کنید.';
		}
	}
	form.hidden = false;
	reveal.addEventListener('click', () => timeout ? mask() : send('reveal'));
	edit.addEventListener('click', () => {
		const editing = !field.hidden;
		mask();
		if (editing) return;
		output.hidden = reveal.hidden = true;
		field.hidden = field.disabled = save.hidden = false;
		edit.textContent = 'انصراف';
		field.focus();
	});
	form.addEventListener('submit', event => {
		event.preventDefault();
		if (!field.disabled && !save.disabled) send('save');
	});
	window.addEventListener('pagehide', mask);
	document.addEventListener('visibilitychange', () => { if (document.hidden) mask(); });
})();
