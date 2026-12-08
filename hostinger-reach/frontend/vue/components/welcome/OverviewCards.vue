<script setup lang="ts">
import { translate } from '@/utils/translate';

interface OverviewCard {
	id: string;
	icon: string;
	title: string;
	description: string;
}

const cards: OverviewCard[] = [
	{
		id: 'newsletters',
		icon: 'ic-at-24',
		title: translate('hostinger_reach_welcome_overview_newsletters_title'),
		description: translate('hostinger_reach_welcome_overview_newsletters_description')
	},
	{
		id: 'performance',
		icon: 'ic-magnifying-glass-ai-24',
		title: translate('hostinger_reach_welcome_overview_performance_title'),
		description: translate('hostinger_reach_welcome_overview_performance_description')
	},
	{
		id: 'inbox',
		icon: 'ic-inbox-24',
		title: translate('hostinger_reach_welcome_overview_inbox_title'),
		description: translate('hostinger_reach_welcome_overview_inbox_description')
	}
];
</script>

<template>
	<div class="overview-cards">
		<div v-for="card in cards" :key="card.id" class="overview-cards__card" :data-qa="`overview-card-${card.id}`">
			<div class="overview-cards__icon-area" aria-hidden="true">
				<span class="overview-cards__shadow"></span>
				<span class="overview-cards__tile" :class="`overview-cards__tile--${card.id}`">
					<HIcon :name="card.icon" color="h-fg-neutral-inverse-default" dimensions="17px" />
				</span>
			</div>
			<div class="overview-cards__text">
				<HText as="h3" variant="body-1-medium" color="h-fg-neutral-default" class="overview-cards__title">
					{{ card.title }}
				</HText>
				<HText as="p" variant="body-2" color="h-fg-neutral-secondary" class="overview-cards__description">
					{{ card.description }}
				</HText>
			</div>
		</div>
	</div>
</template>

<style scoped lang="scss">
.overview-cards {
	--overview-tile-newsletters: var(--h-color-blue-400);
	--overview-tile-performance: var(--h-color-success-400);
	--overview-tile-inbox: var(--h-color-primary-500);
	--overview-tile-shadow: rgba(29, 30, 32, 0.35);
	--overview-tile-highlight: var(--h-color-light-a25);
	--overview-tile-lowlight: rgba(0, 0, 0, 0.06);

	display: grid;
	grid-template-columns: repeat(3, minmax(0, 1fr));
	gap: var(--h-spacing-2xs);

	@media (max-width: 768px) {
		grid-template-columns: 1fr;
	}

	&__card {
		display: flex;
		flex-direction: column;
		gap: var(--h-spacing-sm);
		padding: var(--h-spacing-sm);
		background: var(--h-bg-neutral-default);
		border: 1px solid var(--h-stroke-default);
		border-radius: var(--h-border-radius-xl);

		@media (prefers-reduced-motion: no-preference) {
			&:hover {
				.overview-cards__tile {
					transform: translateY(-3px) rotate(0deg) scale(1.06);
				}

				.overview-cards__shadow {
					transform: scaleX(0.8);
					opacity: 0.55;
				}
			}
		}
	}

	&__icon-area {
		position: relative;
		width: 52px;
		height: 52px;
	}

	&__tile {
		position: absolute;
		top: 7px;
		left: 7px;
		display: flex;
		align-items: center;
		justify-content: center;
		width: 38px;
		height: 38px;
		border-radius: var(--h-border-radius-md);
		box-shadow:
			inset 0 2.5px 2.5px var(--overview-tile-highlight),
			inset 0 -3px 2px var(--overview-tile-lowlight);
		transform: rotate(-14.07deg);
		transition: transform 450ms cubic-bezier(0.34, 1.56, 0.64, 1);

		&--newsletters {
			background: var(--overview-tile-newsletters);
		}

		&--performance {
			background: var(--overview-tile-performance);
		}

		&--inbox {
			background: var(--overview-tile-inbox);
		}
	}

	&__shadow {
		position: absolute;
		bottom: 2px;
		left: 12px;
		width: 37px;
		height: 3px;
		background: var(--overview-tile-shadow);
		border-radius: 50%;
		filter: blur(3px);
		transition:
			transform 450ms cubic-bezier(0.22, 1, 0.36, 1),
			opacity 300ms ease;
	}

	&__text {
		display: flex;
		flex-direction: column;
		gap: var(--h-spacing-3xs);
	}

	&__title,
	&__description {
		margin: 0;
	}
}
</style>
