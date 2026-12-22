(function () {
	const selector = '[data-reach-form]';
	const { src, profile, popups } = window.hostinger_reach_embed_data;

	function containsForm(node) {
		return (
			node instanceof Element &&
			(node.matches(selector) || node.querySelector(selector) !== null)
		);
	}

	function loadEmbed() {
		if (window.__reachEmbed && !profile) {
			return;
		}

		const script = document.createElement('script');
		script.src = src;

		if (profile) {
			script.dataset.reachProfile = profile;
			script.dataset.reachPopups = popups;
		}

		document.body.appendChild(script);
	}

	function start() {
		if (profile || document.querySelector(selector)) {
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
