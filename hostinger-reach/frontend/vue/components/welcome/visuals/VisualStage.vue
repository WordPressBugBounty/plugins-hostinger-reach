<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';

const STAGE_WIDTH = 492;

/* [width, height, a, b, c, d, e, f]: the Reach eCommerce feature card background, layer for layer */
const BLOBS: { color: string; geometry: number[] }[] = [
	{ color: 'lilac', geometry: [1036.924, 670.913, 0.997, -0.078, -0.078, -0.997, -1082.635, 655.67] },
	{ color: 'mist', geometry: [741.671, 398.817, 0.997, -0.078, -0.078, -0.997, -842.697, 389.253] },
	{ color: 'deep', geometry: [551.736, 551.736, -0.965, -0.261, -0.261, 0.965, 945.785, 15.291] },
	{ color: 'violet', geometry: [517.046, 343.045, -0.965, -0.261, -0.261, 0.965, 874.381, 188.787] },
	{ color: 'lilac', geometry: [887.623, 574.312, -0.965, -0.261, -0.261, 0.965, 878.656, -107.797] },
	{ color: 'mist', geometry: [634.882, 341.393, -0.965, -0.261, -0.261, 0.965, 608.748, 38.301] }
];

const toMatrix = (a: number, b: number, c: number, d: number, e: number, f: number): string => {
	const firstNorm = Math.hypot(a, c);
	const secondNorm = Math.hypot(b, d);

	return `matrix(${a / firstNorm},${c / firstNorm},${b / secondNorm},${d / secondNorm},${e},${f})`;
};

const blobs = BLOBS.map(({ color, geometry: [width, height, a, b, c, d, e, f] }, index) => ({
	index,
	style: {
		width: `${width}px`,
		height: `${height}px`,
		background: `var(--visual-blob-${color})`,
		transform: toMatrix(a, b, c, d, e, f)
	}
}));

const glowTransform = toMatrix(0.945, -0.326, 0.326, 0.945, 17.816, -98.469);

const stage = ref<HTMLElement | null>(null);
const scale = ref(1);
let resizeObserver: ResizeObserver | null = null;

const updateScale = () => {
	if (!stage.value?.clientWidth) {
		return;
	}

	scale.value = stage.value.clientWidth / STAGE_WIDTH;
};

onMounted(() => {
	updateScale();

	if (typeof ResizeObserver === 'undefined' || !stage.value) {
		return;
	}

	resizeObserver = new ResizeObserver(updateScale);
	resizeObserver.observe(stage.value);
});

onBeforeUnmount(() => {
	resizeObserver?.disconnect();
});

defineExpose({ stage });
</script>

<template>
	<div ref="stage" class="visual-stage" aria-hidden="true">
		<div class="visual-stage__canvas" :style="{ transform: `scale(${scale})` }">
			<div class="visual-stage__bg">
				<div class="visual-stage__blobs">
					<div
						v-for="blob in blobs"
						:key="blob.index"
						class="visual-stage__blob"
						:class="`visual-stage__blob--${blob.index}`"
						:style="blob.style"
					></div>
					<svg
						class="visual-stage__shape"
						width="184.348"
						height="151.014"
						style="transform: matrix(1, 0, 0, -1, 285.617, 73.722)"
					>
						<path d="M 184.3478 0 L 0 151.0144 L 169.2765 148.1157 L 184.3478 0 Z" class="visual-stage__fill-pink" />
					</svg>
					<svg
						class="visual-stage__shape"
						width="498.086"
						height="450.625"
						style="transform: matrix(-1, 0, 0, -1, 670.086, 371.695)"
					>
						<path
							d="M 0 0.001 L 498.0855 0 L 306.6539 450.6252 L 0 450.6252 L 0 0.001 Z"
							class="visual-stage__fill-lilac"
						/>
					</svg>
				</div>
				<div class="visual-stage__veil"></div>
				<svg
					class="visual-stage__shape visual-stage__glow"
					width="434.64"
					height="310.132"
					:style="{ transform: glowTransform }"
				>
					<path
						d="M 434.64 210.8376 C 434.64 267.9087 377.7069 310.132 222.4888 310.132 C 54.1098 310.132 0 106.0329 0 48.9618 C 0 -8.1093 140.9219 0.4566 222.4888 0.4566 C 304.0557 0.4566 434.64 153.7665 434.64 210.8376 Z"
						class="visual-stage__fill-white"
					/>
				</svg>
			</div>
			<slot></slot>
		</div>
	</div>
</template>

<style scoped lang="scss">
.visual-stage {
	--visual-base: var(--h-color-primary-50);
	--visual-veil: rgba(245, 246, 255, 0.35);
	--visual-blob-violet: var(--h-color-primary-500);
	--visual-blob-lilac: #b0a3ff;
	--visual-blob-mist: #e7e3ff;
	--visual-blob-deep: var(--h-color-primary-600);
	--visual-pink: #e669ff;
	--visual-lilac: rgba(157, 151, 255, 0.62);
	--visual-white: rgba(255, 255, 255, 0.6);

	position: absolute;
	inset: 0;
	overflow: hidden;
	background: var(--visual-base);

	&__canvas {
		position: absolute;
		top: 0;
		left: 0;
		width: 492px;
		height: 224px;
		transform-origin: 0 0;
		font-family: 'DM Sans', sans-serif;
		font-size: 13px;
		font-weight: 400;
		line-height: 18px;
		color: var(--h-fg-neutral-default);
	}

	&__bg {
		position: absolute;
		inset: 0;
		overflow: hidden;
		will-change: transform;
	}

	&__blobs {
		position: absolute;
		inset: 0;
		filter: blur(65px);
	}

	&__blob {
		position: absolute;
		top: 0;
		left: 0;
		border-radius: 50%;
		transform-origin: 0 0;
	}

	&__shape {
		position: absolute;
		top: 0;
		left: 0;
		overflow: visible;
		transform-origin: 0 0;
	}

	&__fill-pink {
		fill: var(--visual-pink);
	}

	&__fill-lilac {
		fill: var(--visual-lilac);
	}

	&__fill-white {
		fill: var(--visual-white);
	}

	&__glow {
		filter: blur(33px);
	}

	&__veil {
		position: absolute;
		top: 0;
		left: 0;
		width: 492px;
		height: 224px;
		background: var(--visual-veil);
	}
}
</style>

<style lang="scss">
.visual-stage {
	--visual-surface: var(--h-color-neutral-0);
	--visual-field: var(--h-color-neutral-0);
	--visual-stroke: #dadce0;
	--visual-text: #1d1e20;
	--visual-text-secondary: #6d7081;
	--visual-text-muted: #a0a2b0;
	--visual-tile: #f2f3f6;
	--visual-active: #f2f3f6;
	--visual-button: #1d1e20;
	--visual-button-text: var(--h-color-neutral-0);
	--visual-success: #00b090;
	--visual-comet-blue: #3f8cff;
	--visual-comet-purple: var(--h-color-primary-500);
	--visual-comet-pink: #e35fd8;
	--visual-shadow: 0 1px 2px rgba(29, 30, 32, 0.06), 0 10px 24px -14px rgba(29, 30, 32, 0.18);

	.visual-surface {
		position: absolute;
		display: flex;
		align-items: center;
		background: var(--visual-surface);
		border-radius: 16px;
		box-shadow:
			inset 0 0 0 1px var(--visual-stroke),
			var(--visual-shadow);
	}

	.visual-enter {
		opacity: 0;
		transform: translateY(8px) scale(0.98);
		transition:
			opacity 350ms ease,
			transform 450ms cubic-bezier(0.22, 1, 0.36, 1);

		&.is-on {
			opacity: 1;
			transform: none;
		}
	}

	.visual-exit {
		transition:
			opacity 250ms ease,
			transform 300ms ease;

		&.is-off {
			opacity: 0;
			transform: translateY(-4px) scale(0.98);
		}
	}

	.visual-tile {
		display: grid;
		flex: none;
		place-items: center;
		width: 24px;
		height: 24px;
		border-radius: 8px;
		background: var(--visual-tile);
	}

	.visual-medium {
		font-weight: 500;
	}

	.visual-secondary {
		color: var(--visual-text-secondary);
	}

	.visual-muted {
		color: var(--visual-text-muted);
	}

	.visual-meta {
		margin-left: auto;
		font-size: 12px;
		color: var(--visual-text-secondary);
	}

	.visual-spin {
		display: inline-block;
		flex: none;
		width: 14px;
		height: 14px;
		border: 1.5px solid var(--visual-stroke);
		border-top-color: var(--visual-text-secondary);
		border-radius: 50%;
		animation: reach-visual-spin 0.8s linear infinite;
	}

	.visual-caret {
		display: inline-block;
		width: 1.5px;
		height: 15px;
		margin-left: 1px;
		vertical-align: -3px;
		background: var(--visual-text);
		animation: reach-visual-blink 1s steps(1) infinite;
	}

	@media (prefers-reduced-motion: reduce) {
		.visual-enter,
		.visual-exit {
			transition: none;
		}

		.visual-spin {
			animation: none;
		}
	}
}

@keyframes reach-visual-spin {
	to {
		transform: rotate(1turn);
	}
}

@keyframes reach-visual-blink {
	50% {
		opacity: 0;
	}
}
</style>
