(function () {
	const selector = '[data-reach-form]';

	function containsForm(node) {
		return (
			node instanceof Element &&
			(node.matches(selector) || node.querySelector(selector) !== null)
		);
	}

	function loadEmbed() {
		if (window.__reachEmbed) {
			return;
		}

		const script = document.createElement('script');
		script.src = window.hostinger_reach_embed_data.src;
		document.body.appendChild(script);
	}

	function start() {
		if (document.querySelector(selector)) {
			loadEmbed();
			return;
		}

		const observer = new MutationObserver((mutations) => {
			const formAdded = mutations.some((mutation) =>
				Array.from(mutation.addedNodes).some(containsForm),
			);

			if (formAdded) {
				observer.disconnect();
				loadEmbed();
			}
		});

		observer.observe(document.body, { childList: true, subtree: true });
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
		return;
	}

	start();
})();
