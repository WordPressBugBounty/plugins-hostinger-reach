<script setup lang="ts">
import { computed, ref } from 'vue';

import contactForm7Logo from '@/assets/images/icons/contact-form-7.svg';
import wpFormsLogo from '@/assets/images/icons/wpforms-lite.svg';
import avatarOne from '@/assets/images/welcome/welcome-avatar-1.png';
import avatarThree from '@/assets/images/welcome/welcome-avatar-3.png';
import avatarFour from '@/assets/images/welcome/welcome-avatar-4.png';
import VisualStage from '@/components/welcome/visuals/VisualStage.vue';
import { useTimeline, useVisualPlayback } from '@/composables/useVisualPlayback';
import { translate } from '@/utils/translate';

const SyncState = {
	IDLE: 'idle',
	SYNCING: 'syncing',
	DONE: 'done'
} as const;

type SyncStateValue = (typeof SyncState)[keyof typeof SyncState];

interface PluginRow {
	name: string;
	logo: string | null;
	added: number;
	top: number;
}

const START_TOTAL = 1248;
const PORT_X = 284;
const PORT_Y = 112;
const LINE_START_X = 236;
const DRAW_DURATION = 820;
const ROW_INTERVAL = 980;
const COUNT_DURATION = 450;

const rows: PluginRow[] = [
	{ name: 'Contact Form 7', logo: contactForm7Logo, added: 14, top: 44 },
	{ name: 'WPForms', logo: wpFormsLogo, added: 9, top: 92 },
	{ name: 'Elementor', logo: null, added: 13, top: 140 }
];
const avatars = [avatarOne, avatarFour, avatarThree];
const totalAdded = rows.reduce((sum, row) => sum + row.added, 0);

const linePaths = rows.map((row) => {
	const centerY = row.top + 20;

	return `M ${LINE_START_X} ${centerY} C 262 ${centerY} 258 ${PORT_Y} ${PORT_X} ${PORT_Y}`;
});

const stageRef = ref<InstanceType<typeof VisualStage> | null>(null);
const stageElement = computed(() => stageRef.value?.stage ?? null);
const trailRefs = ref<SVGPathElement[]>([]);

const rowStates = ref<SyncStateValue[]>(rows.map(() => SyncState.IDLE));
const trailOffsets = ref<number[]>(rows.map(() => 100));
const settledTrails = ref<boolean[]>(rows.map(() => false));
const activeStarts = ref<boolean[]>(rows.map(() => false));
const heads = ref(rows.map(() => ({ x: 0, y: 0, opacity: 0 })));
const pulseKey = ref(0);
const isPulsing = ref(false);
const isTileHit = ref(false);
const isNumberBumped = ref(false);
const total = ref(START_TOTAL);
const deltaState = ref<SyncStateValue>(SyncState.IDLE);

const isPortOn = computed(() => rowStates.value.includes(SyncState.DONE));
const formattedTotal = computed(() => total.value.toLocaleString('en-US'));
const deltaText = computed(() => {
	if (deltaState.value === SyncState.SYNCING) {
		return translate('hostinger_reach_welcome_visual_syncing');
	}

	if (deltaState.value === SyncState.DONE) {
		return translate('hostinger_reach_welcome_visual_synced_from_forms').replace('%d', String(totalAdded));
	}

	return translate('hostinger_reach_welcome_visual_ready_to_sync');
});

const { at, frame, clear } = useTimeline();

const easeInOutCubic = (progress: number): number =>
	progress < 0.5 ? 4 * progress ** 3 : 1 - Math.pow(-2 * progress + 2, 3) / 2;

const reset = () => {
	clear();
	rowStates.value = rows.map(() => SyncState.IDLE);
	trailOffsets.value = rows.map(() => 100);
	settledTrails.value = rows.map(() => false);
	activeStarts.value = rows.map(() => false);
	heads.value = rows.map(() => ({ x: 0, y: 0, opacity: 0 }));
	isPulsing.value = false;
	isTileHit.value = false;
	isNumberBumped.value = false;
	total.value = START_TOTAL;
	deltaState.value = SyncState.IDLE;
};

const finish = () => {
	clear();
	rowStates.value = rows.map(() => SyncState.DONE);
	trailOffsets.value = rows.map(() => 0);
	settledTrails.value = rows.map(() => true);
	total.value = START_TOTAL + totalAdded;
	deltaState.value = SyncState.DONE;
};

const countTo = (target: number) => {
	const from = total.value;
	const startTime = performance.now();

	isNumberBumped.value = false;
	frame(() => {
		isNumberBumped.value = true;
	});

	const step = (now: number) => {
		const progress = Math.min(1, (now - startTime) / COUNT_DURATION);

		total.value = Math.round(from + (target - from) * progress);

		if (progress < 1) {
			frame(step);
		}
	};

	frame(step);
};

const arrive = (index: number) => {
	pulseKey.value += 1;
	isPulsing.value = true;
	isTileHit.value = true;
	at(450, () => {
		isTileHit.value = false;
	});

	rowStates.value[index] = SyncState.DONE;
	countTo(total.value + rows[index].added);
	at(500, () => {
		settledTrails.value[index] = true;
	});
};

const drawLine = (index: number) => {
	const path = trailRefs.value[index];

	rowStates.value[index] = SyncState.SYNCING;
	activeStarts.value[index] = true;
	at(1100, () => {
		activeStarts.value[index] = false;
	});

	if (!path || typeof path.getTotalLength !== 'function') {
		trailOffsets.value[index] = 0;
		arrive(index);

		return;
	}

	const length = path.getTotalLength();
	const startTime = performance.now();

	const step = (now: number) => {
		const progress = Math.min(1, (now - startTime) / DRAW_DURATION);
		const eased = easeInOutCubic(progress);
		const point = path.getPointAtLength(length * eased);

		trailOffsets.value[index] = 100 - 100 * eased;
		heads.value[index] = {
			x: point.x,
			y: point.y,
			opacity: progress > 0.92 ? (1 - progress) / 0.08 : 1
		};

		if (progress < 1) {
			frame(step);

			return;
		}

		heads.value[index] = { ...heads.value[index], opacity: 0 };
		arrive(index);
	};

	frame(step);
};

const play = () => {
	reset();

	let time = 250;

	at(time, () => {
		deltaState.value = SyncState.SYNCING;
	});
	time += 250;

	rows.forEach((_, index) => {
		at(time, () => drawLine(index));
		time += ROW_INTERVAL;
	});

	at(time + 80, () => {
		deltaState.value = SyncState.DONE;
	});
};

useVisualPlayback(stageElement, { play, reset, finish });
</script>

<template>
	<VisualStage ref="stageRef">
		<div class="plugins-visual">
			<svg class="plugins-visual__lines" aria-hidden="true">
				<defs>
					<linearGradient
						id="reach-welcome-comet-line"
						gradientUnits="userSpaceOnUse"
						:x1="LINE_START_X"
						y1="0"
						:x2="PORT_X"
						y2="0"
					>
						<stop offset="0" class="plugins-visual__stop-blue" />
						<stop offset=".55" class="plugins-visual__stop-purple" />
						<stop offset="1" class="plugins-visual__stop-pink" />
					</linearGradient>
				</defs>
				<path
					v-for="(path, index) in linePaths"
					:key="`trail-${index}`"
					ref="trailRefs"
					class="plugins-visual__trail"
					:class="{ 'is-settled': settledTrails[index] }"
					pathLength="100"
					:d="path"
					:style="{ strokeDashoffset: trailOffsets[index] }"
				/>
				<circle
					v-for="(row, index) in rows"
					:key="`start-${index}`"
					class="plugins-visual__start"
					:class="{ 'is-on': activeStarts[index] }"
					:cx="LINE_START_X"
					:cy="row.top + 20"
					r="3"
				/>
				<circle
					:key="pulseKey"
					class="plugins-visual__pulse"
					:class="{ 'is-pulsing': isPulsing }"
					:cx="PORT_X"
					:cy="PORT_Y"
					r="3"
				/>
				<circle class="plugins-visual__port" :class="{ 'is-on': isPortOn }" :cx="PORT_X" :cy="PORT_Y" r="3" />
				<g
					v-for="(head, index) in heads"
					:key="`head-${index}`"
					class="plugins-visual__head"
					:transform="`translate(${head.x} ${head.y})`"
					:style="{ opacity: head.opacity }"
				>
					<circle class="plugins-visual__halo" r="6" />
					<circle class="plugins-visual__core" r="2.2" />
				</g>
			</svg>

			<div
				v-for="(row, index) in rows"
				:key="row.name"
				class="visual-surface plugins-visual__row"
				:style="{ top: `${row.top}px` }"
				:data-qa="`plugins-visual-row-${index}`"
			>
				<img v-if="row.logo" class="plugins-visual__logo" :src="row.logo" alt="" />
				<svg v-else class="plugins-visual__logo" viewBox="0 0 21 21" aria-hidden="true">
					<rect width="21" height="21" class="plugins-visual__elementor-bg" />
					<rect x="6.3" y="5.6" width="2.3" height="9.8" class="plugins-visual__elementor-fg" />
					<rect x="10.3" y="5.6" width="4.4" height="2.3" class="plugins-visual__elementor-fg" />
					<rect x="10.3" y="9.35" width="4.4" height="2.3" class="plugins-visual__elementor-fg" />
					<rect x="10.3" y="13.1" width="4.4" height="2.3" class="plugins-visual__elementor-fg" />
				</svg>
				<span class="visual-medium">{{ row.name }}</span>
				<span
					class="plugins-visual__state"
					:class="{ 'is-idle': rowStates[index] === SyncState.IDLE }"
					:data-state="rowStates[index]"
				>
					<span v-if="rowStates[index] === SyncState.SYNCING" class="visual-spin"></span>
					<template v-else-if="rowStates[index] === SyncState.DONE">
						<HIcon name="ic-checkmark-16" dimensions="14px" />
						<span>+{{ row.added }}</span>
					</template>
					<HIcon v-else name="ic-sync-16" dimensions="14px" />
				</span>
			</div>

			<div class="visual-surface plugins-visual__tile" :class="{ 'is-hit': isTileHit }">
				<div class="plugins-visual__tile-title">{{ translate('hostinger_reach_welcome_visual_reach_contacts') }}</div>
				<div class="plugins-visual__number" :class="{ 'is-bumped': isNumberBumped }" data-qa="plugins-visual-total">
					{{ formattedTotal }}
				</div>
				<div class="plugins-visual__delta" :class="{ 'is-idle': deltaState === SyncState.IDLE }">
					{{ deltaText }}
				</div>
				<div class="plugins-visual__avatars">
					<img
						v-for="(avatar, index) in avatars"
						:key="avatar"
						:src="avatar"
						alt=""
						:class="{ 'is-on': rowStates[index] === SyncState.DONE }"
					/>
				</div>
			</div>
		</div>
	</VisualStage>
</template>

<style scoped lang="scss">
.plugins-visual {
	--plugins-elementor: #92003b;
	--plugins-tile-hit: rgba(123, 102, 255, 0.3);
	--plugins-tile-hit-glow: rgba(123, 102, 255, 0.07);
	--plugins-head-glow: rgba(227, 95, 216, 0.9);

	&__lines {
		position: absolute;
		top: 0;
		left: 0;
		width: 492px;
		height: 224px;
		overflow: visible;
	}

	&__stop-blue {
		stop-color: var(--visual-comet-blue);
	}

	&__stop-purple {
		stop-color: var(--visual-comet-purple);
	}

	&__stop-pink {
		stop-color: var(--visual-comet-pink);
	}

	&__trail {
		fill: none;
		stroke: url(#reach-welcome-comet-line);
		stroke-width: 1.5;
		stroke-linecap: round;
		stroke-dasharray: 100 100;
		transition: opacity 1200ms ease;

		&.is-settled {
			opacity: 0.5;
		}
	}

	&__start {
		fill: var(--visual-comet-blue);
		opacity: 0;
		transform: scale(0.4);
		transform-box: fill-box;
		transform-origin: center;
		transition:
			opacity 500ms ease,
			transform 400ms cubic-bezier(0.22, 1, 0.36, 1);

		&.is-on {
			opacity: 1;
			transform: none;
			transition:
				opacity 150ms ease,
				transform 300ms cubic-bezier(0.22, 1, 0.36, 1);
		}
	}

	&__port {
		fill: var(--visual-surface);
		stroke: var(--visual-stroke);
		stroke-width: 1;
		transition:
			fill 300ms ease,
			stroke 300ms ease;

		&.is-on {
			fill: var(--visual-comet-pink);
			stroke: var(--visual-comet-pink);
		}
	}

	&__pulse {
		fill: none;
		stroke: var(--visual-comet-pink);
		stroke-width: 1.2;
		opacity: 0;
		transform-box: fill-box;
		transform-origin: center;

		&.is-pulsing {
			animation: port-pulse 750ms cubic-bezier(0.22, 1, 0.36, 1);
		}
	}

	&__halo {
		fill: var(--visual-comet-pink);
		opacity: 0.45;
		filter: blur(3px);
	}

	&__core {
		fill: var(--visual-surface);
		filter: drop-shadow(0 0 2px var(--plugins-head-glow));
	}

	&__row {
		left: 36px;
		gap: 10px;
		width: 200px;
		height: 40px;
		padding: 0 12px;
	}

	&__logo {
		display: block;
		flex: none;
		width: 20px;
		height: 20px;
		overflow: hidden;
		border-radius: 6px;
	}

	&__elementor-bg {
		fill: var(--plugins-elementor);
	}

	&__elementor-fg {
		fill: var(--visual-surface);
	}

	&__state {
		display: flex;
		align-items: center;
		gap: 4px;
		margin-left: auto;
		font-size: 12px;
		color: var(--visual-success);
		transition: color 300ms ease;

		&.is-idle {
			color: var(--visual-text-muted);
		}
	}

	&__tile {
		top: 62px;
		left: 284px;
		flex-direction: column;
		align-items: flex-start;
		justify-content: center;
		gap: 2px;
		width: 172px;
		height: 100px;
		padding: 16px 18px;
		border-radius: 20px;
		transition: box-shadow 900ms ease;

		&.is-hit {
			box-shadow:
				inset 0 0 0 1px var(--plugins-tile-hit),
				0 0 0 4px var(--plugins-tile-hit-glow),
				var(--visual-shadow);
			transition: box-shadow 350ms ease;
		}
	}

	&__tile-title {
		font-size: 12px;
		line-height: 16px;
		color: var(--visual-text-secondary);
	}

	&__number {
		font-size: 28px;
		font-weight: 500;
		font-variant-numeric: tabular-nums;
		line-height: 36px;
		letter-spacing: -0.01em;

		&.is-bumped {
			animation: number-bump 420ms cubic-bezier(0.22, 1, 0.36, 1);
		}
	}

	&__delta {
		display: flex;
		align-items: center;
		gap: 4px;
		font-size: 12px;
		color: var(--visual-success);
		transition: color 300ms ease;

		&.is-idle {
			color: var(--visual-text-muted);
		}
	}

	&__avatars {
		position: absolute;
		top: 40px;
		right: 16px;
		display: flex;

		img {
			position: relative;
			width: 24px;
			height: 24px;
			margin-left: -6px;
			border-radius: 50%;
			object-fit: cover;
			box-shadow: 0 0 0 2px var(--visual-surface);
			opacity: 0;
			transform: translateX(-10px) scale(0.9);
			transition:
				opacity 300ms ease,
				transform 500ms cubic-bezier(0.22, 1, 0.36, 1);

			&:first-child {
				z-index: 3;
				margin-left: 0;
			}

			&:nth-child(2) {
				z-index: 2;
			}

			&:nth-child(3) {
				z-index: 1;
			}

			&.is-on {
				opacity: 1;
				transform: none;
			}
		}
	}

	@media (prefers-reduced-motion: reduce) {
		&__head,
		&__pulse {
			display: none;
		}

		&__avatars img {
			transition: none;
		}
	}
}

@keyframes port-pulse {
	0% {
		opacity: 0.9;
		transform: scale(1);
	}

	100% {
		opacity: 0;
		transform: scale(4.2);
	}
}

@keyframes number-bump {
	40% {
		transform: translateY(-2px);
	}
}
</style>
