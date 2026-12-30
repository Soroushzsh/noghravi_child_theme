(function () {
	'use strict';

	const selector = '.ng-product-share';
	const initialized = new WeakSet();

	function initialize(share) {
		if (initialized.has(share)) {
			return;
		}

		const manual = share.querySelector('.ng-product-share__manual');
		const input = share.querySelector('.ng-product-share__url');
		const status = share.querySelector('.ng-product-share__status');
		const subject = share.getAttribute('data-ng-share-subject') || 'محصول';
		if (!manual || !input || !status) {
			return;
		}

		initialized.add(share);
		let request = 0;

		manual.hidden = true;
		share.querySelectorAll('[data-ng-share-intent]').forEach(function (button) {
			// A data attribute keeps the destination out of link speculation.
			button.addEventListener('click', function () {
				window.open(button.getAttribute('data-ng-share-intent'), '_blank', 'noopener,noreferrer');
			});
			button.hidden = false;
		});

		share.querySelectorAll('[data-ng-share-copy]').forEach(function (button) {
			button.addEventListener('click', async function () {
				const current = ++request;
				const app = button.getAttribute('data-ng-share-copy');
				const initialFocus = document.activeElement;
				let copied = false;

				status.textContent = '';
				try {
					if (window.isSecureContext && navigator.clipboard) {
						await navigator.clipboard.writeText(input.value);
						copied = true;
					}
				} catch (error) {
					// Denied or unavailable; use the selectable field below.
				}

				if (current !== request || !share.isConnected) {
					return;
				}

				if (!copied) {
					manual.hidden = false;
					// Don't take focus back if the user moved on during the clipboard request.
					if (document.activeElement === initialFocus) {
						input.focus();
						input.select();
						try {
							copied = typeof document.execCommand === 'function' && document.execCommand('copy');
						} catch (error) {
							// The selected link remains available for manual copying.
						}
					}
				}

				if (copied) {
					if (document.activeElement === input) {
						button.focus();
					}
					manual.hidden = true;
				}

				status.textContent = (copied ? 'پیوند ' + subject + ' کپی شد.' : 'پیوند ' + subject + ' را از کادر زیر کپی کنید.')
					+ (app ? ' سپس آن را در گفت‌وگوی دلخواه در ' + app + ' جای‌گذاری کنید.' : '');
			});
			button.hidden = false;
		});
	}

	document.querySelectorAll(selector).forEach(initialize);

	// YITH replaces wishlist markup after AJAX actions, with a fresh server-provided URL.
	const observer = new MutationObserver(function (mutations) {
		mutations.forEach(function (mutation) {
			mutation.addedNodes.forEach(function (node) {
				if (node.nodeType !== 1) {
					return;
				}
				if (node.matches(selector)) {
					initialize(node);
				} else {
					node.querySelectorAll(selector).forEach(initialize);
				}
			});
		});
	});
	observer.observe(document.body, { childList: true, subtree: true });
}());
