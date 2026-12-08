<script setup lang="ts">
import { computed, ref } from 'vue';

import avatarImage from '@/assets/images/welcome/welcome-avatar-2.png';
import productImage from '@/assets/images/welcome/welcome-product-cups.jpg';
import VisualStage from '@/components/welcome/visuals/VisualStage.vue';
import { useTimeline, useVisualPlayback } from '@/composables/useVisualPlayback';
import { translate } from '@/utils/translate';

const REACH_LOGO_PATH =
	'm9.283 4.902 2.76-2.76 1.814 1.816-1.521 1.521h-1.802l-.012-.006-3.805-1.692V1h2.566zM3.664 10.521l1.814.005 3.805 1.693V15H6.717l-.001-3.9-2.758 2.757-1.815-1.815zM15 6.717H12.22l-1.697 3.816v1.804l1.52 1.52 1.815-1.815-2.759-2.759H15zM3.958 2.143l1.52 1.52v1.806L3.78 9.283H1V6.717h3.902l-2.76-2.759z';
const COMMAND = '/reach';
const EMAIL = 'anna@example.com';
const COMET_SEGMENTS = 20;
const COMET_SEGMENT_LENGTH = 1.8;
const COMET_STOPS: Array<[number, number[]]> = [
	[0, [63, 140, 255, 0]],
	[0.2, [63, 140, 255, 0.9]],
	[0.446, [123, 102, 255, 1]],
	[0.708, [227, 95, 216, 1]],
	[1, [227, 95, 216, 0]]
];

const colorAt = (position: number): string => {
	const nextIndex = Math.max(
		COMET_STOPS.findIndex(([stop]) => stop >= position),
		1
	);
	const [startStop, startColor] = COMET_STOPS[nextIndex - 1];
	const [endStop, endColor] = COMET_STOPS[nextIndex];
	const progress = (position - startStop) / (endStop - startStop || 1);
	const [red, green, blue, alpha] = startColor.map((value, index) => value + (endColor[index] - value) * progress);

	return `rgba(${red.toFixed(0)},${green.toFixed(0)},${blue.toFixed(0)},${alpha.toFixed(3)})`;
};

const cometSegments = Array.from({ length: COMET_SEGMENTS }, (_, index) => ({
	index,
	stroke: colorAt((index + 0.5) / COMET_SEGMENTS),
	offset: -index * COMET_SEGMENT_LENGTH
}));

const stageRef = ref<InstanceType<typeof VisualStage> | null>(null);
const stageElement = computed(() => stageRef.value?.stage ?? null);

const typedCommand = ref('');
const isMenuOn = ref(false);
const isMenuOff = ref(false);
const isBlockOn = ref(false);
const isToastOn = ref(false);
const typedEmail = ref('');
const isEmailCaretVisible = ref(false);
const isButtonPressed = ref(false);
const isSubscribed = ref(false);
const isCometRunning = ref(false);

const { at, clear } = useTimeline();

const reset = () => {
	clear();
	typedCommand.value = '';
	isMenuOn.value = false;
	isMenuOff.value = false;
	isBlockOn.value = false;
	isToastOn.value = false;
	typedEmail.value = '';
	isEmailCaretVisible.value = false;
	isButtonPressed.value = false;
	isSubscribed.value = false;
	isCometRunning.value = false;
};

const finish = () => {
	clear();
	typedCommand.value = COMMAND;
	isMenuOn.value = true;
	isMenuOff.value = true;
	isBlockOn.value = true;
	isToastOn.value = true;
	typedEmail.value = EMAIL;
	isEmailCaretVisible.value = false;
	isSubscribed.value = true;
};

const play = () => {
	reset();

	let time = 500;

	for (let index = 1; index <= COMMAND.length; index++) {
		const text = COMMAND.slice(0, index);

		at(time, () => {
			typedCommand.value = text;
		});
		time += 110;
	}

	at((time += 250), () => {
		isMenuOn.value = true;
	});
	at((time += 900), () => {
		isMenuOff.value = true;
	});
	at((time += 200), () => {
		isBlockOn.value = true;
		isCometRunning.value = true;
	});

	time += 1100;

	for (let index = 1; index <= EMAIL.length; index++) {
		const text = EMAIL.slice(0, index);

		at(time, () => {
			typedEmail.value = text;
			isEmailCaretVisible.value = true;
		});
		time += 45;
	}

	at((time += 250), () => {
		isButtonPressed.value = true;
		isEmailCaretVisible.value = false;
	});
	at((time += 160), () => {
		isButtonPressed.value = false;
	});
	at((time += 120), () => {
		isToastOn.value = true;
	});
	at(time + 750, () => {
		isCometRunning.value = false;
	});
	at((time += 280), () => {
		isSubscribed.value = true;
	});
};

useVisualPlayback(stageElement, { play, reset, finish });
</script>

<template>
	<VisualStage ref="stageRef">
		<div class="forms-visual">
			<div class="visual-surface forms-visual__field">
				<span class="visual-secondary">
					<HIcon name="ic-blocks-plus-16" />
				</span>
				<span v-if="typedCommand" class="forms-visual__typed" data-qa="forms-visual-command">
					{{ typedCommand }}
					<span v-if="!isMenuOff" class="visual-caret"></span>
				</span>
				<span v-else class="forms-visual__typed">
					<span class="visual-caret forms-visual__caret-start"></span>
					<span class="visual-muted">{{ translate('hostinger_reach_welcome_visual_block_placeholder') }}</span>
				</span>
			</div>

			<div
				class="visual-surface visual-enter visual-exit forms-visual__menu"
				:class="{ 'is-on': isMenuOn, 'is-off': isMenuOff }"
			>
				<div class="forms-visual__option forms-visual__option--active">
					<span class="visual-tile">
						<svg class="forms-visual__logo" viewBox="0 0 16 16" aria-hidden="true">
							<path fill="currentColor" :d="REACH_LOGO_PATH" />
						</svg>
					</span>
					<span class="visual-medium">{{ translate('hostinger_reach_welcome_visual_reach_form') }}</span>
					<span class="visual-meta">{{ translate('hostinger_reach_welcome_visual_signup_form') }}</span>
				</div>
				<div class="forms-visual__option">
					<span class="visual-tile">
						<svg class="forms-visual__logo" viewBox="0 0 16 16" aria-hidden="true">
							<path fill="currentColor" :d="REACH_LOGO_PATH" />
						</svg>
					</span>
					<span class="visual-medium">{{ translate('hostinger_reach_welcome_visual_reach_popup') }}</span>
					<span class="visual-meta">{{ translate('hostinger_reach_welcome_visual_shows_on_exit') }}</span>
				</div>
			</div>

			<div class="visual-surface visual-enter forms-visual__block" :class="{ 'is-on': isBlockOn }">
				<svg
					class="forms-visual__comet"
					:class="{ 'is-running': isCometRunning, 'is-done': isToastOn }"
					aria-hidden="true"
				>
					<g class="forms-visual__comet-glow">
						<rect
							v-for="segment in cometSegments"
							:key="`glow-${segment.index}`"
							x=".5"
							y=".5"
							rx="15.5"
							pathLength="100"
							:stroke="segment.stroke"
							:stroke-dasharray="`${COMET_SEGMENT_LENGTH} ${100 - COMET_SEGMENT_LENGTH}`"
							:style="{ '--comet-offset': segment.offset }"
						/>
					</g>
					<rect
						v-for="segment in cometSegments"
						:key="`line-${segment.index}`"
						x=".5"
						y=".5"
						rx="15.5"
						pathLength="100"
						:stroke="segment.stroke"
						:stroke-dasharray="`${COMET_SEGMENT_LENGTH} ${100 - COMET_SEGMENT_LENGTH}`"
						:style="{ '--comet-offset': segment.offset }"
					/>
				</svg>
				<img class="forms-visual__photo" :src="productImage" alt="" />
				<div class="forms-visual__column">
					<span class="visual-medium">{{ translate('hostinger_reach_welcome_visual_join_newsletter') }}</span>
					<div class="forms-visual__row">
						<div class="forms-visual__input">
							<span v-if="typedEmail" data-qa="forms-visual-email">
								{{ typedEmail }}
								<span v-if="isEmailCaretVisible" class="visual-caret"></span>
							</span>
							<span v-else class="visual-muted">
								{{ translate('hostinger_reach_welcome_visual_your_email') }}
							</span>
						</div>
						<div class="forms-visual__button" :class="{ 'is-pressed': isButtonPressed }">
							{{ translate('hostinger_reach_welcome_visual_subscribe') }}
						</div>
					</div>
				</div>
			</div>

			<div class="visual-surface visual-enter forms-visual__toast" :class="{ 'is-on': isToastOn }">
				<span class="forms-visual__avatar">
					<img :src="avatarImage" alt="" />
					<span class="forms-visual__status">
						<span v-if="isSubscribed" class="forms-visual__ok" data-qa="forms-visual-subscribed">
							<HIcon name="ic-checkmark-16" dimensions="8px" />
						</span>
						<span v-else class="visual-spin"></span>
					</span>
				</span>
				<span class="visual-medium">{{ translate('hostinger_reach_welcome_visual_new_subscriber') }}</span>
				<span class="visual-meta">{{ EMAIL }}</span>
			</div>
		</div>
	</VisualStage>
</template>

<style scoped lang="scss">
@property --comet-progress {
	syntax: '<number>';
	inherits: true;
	initial-value: 0;
}

.forms-visual {
	&__field {
		top: 25px;
		left: 76px;
		gap: 10px;
		width: 340px;
		height: 40px;
		padding: 0 14px;
	}

	&__typed {
		display: inline-flex;
		align-items: center;
	}

	&__caret-start {
		margin: 0 2px 0 0;
	}

	&__menu {
		top: 73px;
		left: 76px;
		flex-direction: column;
		align-items: stretch;
		gap: 2px;
		width: 340px;
		padding: 6px;
		pointer-events: none;
	}

	&__option {
		display: flex;
		align-items: center;
		gap: 10px;
		height: 36px;
		padding: 0 6px;
		border-radius: 10px;

		&--active {
			background: var(--visual-active);
		}
	}

	&__block {
		top: 73px;
		left: 76px;
		flex-direction: row;
		align-items: stretch;
		gap: 12px;
		width: 340px;
		height: 86px;
		padding: 12px;
	}

	&__logo {
		display: block;
		width: 16px;
		height: 16px;
	}

	&__photo {
		display: block;
		flex: none;
		width: 62px;
		height: 62px;
		border-radius: 10px;
		object-fit: cover;
	}

	&__column {
		display: flex;
		flex: 1;
		flex-direction: column;
		justify-content: center;
		gap: 8px;
		min-width: 0;
	}

	&__row {
		display: flex;
		gap: 4px;
	}

	&__input {
		display: flex;
		flex: 1;
		align-items: center;
		height: 32px;
		padding: 0 12px;
		overflow: hidden;
		font-size: 12px;
		white-space: nowrap;
		background: var(--visual-field);
		border-radius: 12px;
		box-shadow: inset 0 0 0 1px var(--visual-stroke);
	}

	&__button {
		display: flex;
		align-items: center;
		height: 32px;
		padding: 0 12px;
		font-size: 12px;
		font-weight: 500;
		color: var(--visual-button-text);
		background: var(--visual-button);
		border-radius: 12px;
		transition: transform 150ms ease;

		&.is-pressed {
			transform: scale(0.95);
		}
	}

	&__toast {
		top: 167px;
		left: 76px;
		gap: 8px;
		width: 340px;
		height: 32px;
		padding: 0 12px;
		border-radius: 12px;
	}

	&__avatar {
		position: relative;
		flex: none;
		width: 20px;
		height: 20px;

		img {
			display: block;
			width: 20px;
			height: 20px;
			border-radius: 50%;
			object-fit: cover;
		}
	}

	&__status {
		position: absolute;
		right: -4px;
		bottom: -4px;
		display: grid;
		place-items: center;
		width: 13px;
		height: 13px;
		background: var(--visual-surface);
		border-radius: 50%;

		.visual-spin {
			width: 9px;
			height: 9px;
			border-width: 1.2px;
		}
	}

	&__ok {
		display: grid;
		place-items: center;
		width: 11px;
		height: 11px;
		color: var(--visual-button-text);
		background: var(--visual-success);
		border-radius: 50%;
	}

	&__comet {
		position: absolute;
		inset: 0;
		width: 100%;
		height: 100%;
		overflow: visible;
		pointer-events: none;
		opacity: 0;
		transition: opacity 500ms ease;

		&.is-running {
			opacity: 1;
			animation: comet-orbit 2.4s linear infinite;
		}

		&.is-done {
			opacity: 0;
			transition: opacity 700ms ease;
		}

		rect {
			width: calc(100% - 1px);
			height: calc(100% - 1px);
			fill: none;
			stroke-width: 1;
			stroke-linecap: butt;
			stroke-dashoffset: calc((var(--comet-offset) - var(--comet-progress)) * 1px);
		}
	}

	&__comet-glow {
		opacity: 0.45;
		filter: blur(2px);

		rect {
			stroke-width: 2;
		}
	}

	@media (prefers-reduced-motion: reduce) {
		&__comet {
			display: none;
		}
	}
}

@keyframes comet-orbit {
	to {
		--comet-progress: 100;
	}
}
</style>
