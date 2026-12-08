import { onBeforeUnmount, onMounted, type Ref } from 'vue';

const PLAY_THRESHOLD = 0.9;

interface VisualPlaybackOptions {
	play: () => void;
	reset: () => void;
	finish: () => void;
}

const prefersReducedMotion = (): boolean =>
	typeof window !== 'undefined' &&
	typeof window.matchMedia === 'function' &&
	window.matchMedia('(prefers-reduced-motion: reduce)').matches;

export const useTimeline = () => {
	const timers: ReturnType<typeof setTimeout>[] = [];
	const frames: number[] = [];

	const at = (delay: number, callback: () => void) => {
		timers.push(setTimeout(callback, delay));
	};

	const frame = (callback: FrameRequestCallback) => {
		frames.push(requestAnimationFrame(callback));
	};

	const clear = () => {
		timers.splice(0).forEach((timer) => clearTimeout(timer));
		frames.splice(0).forEach((id) => cancelAnimationFrame(id));
	};

	onBeforeUnmount(clear);

	return { at, frame, clear };
};

export const useVisualPlayback = (target: Ref<HTMLElement | null>, options: VisualPlaybackOptions) => {
	let observer: IntersectionObserver | null = null;
	let isShown = false;

	const handleIntersection = (entries: IntersectionObserverEntry[]) => {
		entries.forEach((entry) => {
			if (entry.intersectionRatio >= PLAY_THRESHOLD && !isShown) {
				isShown = true;
				options.play();

				return;
			}

			if (!entry.isIntersecting && isShown) {
				isShown = false;
				options.reset();
			}
		});
	};

	onMounted(() => {
		if (prefersReducedMotion() || typeof IntersectionObserver === 'undefined' || !target.value) {
			options.finish();

			return;
		}

		options.reset();
		observer = new IntersectionObserver(handleIntersection, { threshold: [0, PLAY_THRESHOLD] });
		observer.observe(target.value);
	});

	onBeforeUnmount(() => {
		observer?.disconnect();
	});
};
