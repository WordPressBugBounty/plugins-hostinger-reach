<script setup lang="ts">
import { computed } from 'vue';

import reachBackgroundImage from '@/assets/images/backgrounds/reach-welcome-background.png';
import reachBackgroundImageMobile from '@/assets/images/backgrounds/reach-welcome-background-mobile.png';
import reachLogo from '@/assets/images/icons/reach-logo.svg';
import UpdateBanner from '@/components/UpdateBanner.vue';
import { useReachUrls } from '@/composables/useReachUrls';
import { translate } from '@/utils/translate';

const { reachBaseDomain } = useReachUrls();

const reachDashboardUrl = computed(() => `https://${reachBaseDomain.value}`);
const bannerStyle = { '--hero-background': `url(${reachBackgroundImage})` };

interface Props {
	isConnectedToAnotherSite?: boolean;
	isButtonLoading?: boolean;
	domain: string;
	onGetStarted: () => void;
	onManualApiKeyClick?: () => void;
}

const props = withDefaults(defineProps<Props>(), {
	isConnectedToAnotherSite: false,
	isButtonLoading: false,
	onManualApiKeyClick: () => {}
});
</script>

<template>
	<section class="hero" role="main" aria-labelledby="hero-heading">
		<header class="hero__header">
			<div class="hero__header-brand">
				<img :src="reachLogo" :alt="translate('hostinger_reach_header_logo_alt')" class="hero__header-logo" />
			</div>
			<HButton
				variant="outline"
				target="_blank"
				color="neutral"
				size="small"
				icon-append="ic-arrow-up-right-square-16"
				:to="reachDashboardUrl"
			>
				{{ translate('hostinger_reach_header_go_to_reach_button') }}
			</HButton>
		</header>

		<UpdateBanner />

		<div class="hero__banner" :style="bannerStyle">
			<img
				:src="reachBackgroundImageMobile"
				:alt="translate('hostinger_reach_hero_background_alt')"
				class="hero__mobile-art"
				loading="lazy"
			/>
			<div class="hero__content">
				<div class="hero__copy">
					<HText id="hero-heading" as="h1" variant="heading-2" color="h-fg-neutral-default" class="hero__title">
						{{ translate('hostinger_reach_welcome_view_title') }}
					</HText>
					<HText id="hero-description" as="p" variant="body-1" color="h-fg-neutral-secondary" class="hero__description">
						{{ translate('hostinger_reach_welcome_view_description') }}
					</HText>
				</div>
				<div v-if="!isConnectedToAnotherSite" class="hero__actions">
					<HButton
						size="small"
						:is-loading="props.isButtonLoading"
						aria-describedby="hero-description"
						:aria-label="translate('hostinger_reach_welcome_view_start_button')"
						@click="onGetStarted"
					>
						{{ translate('hostinger_reach_welcome_view_start_button') }}
					</HButton>
					<HButton variant="text" color="neutral" size="small" @click="onManualApiKeyClick">
						{{ translate('hostinger_reach_api_key_modal_link') }}
					</HButton>
				</div>
			</div>
			<div class="hero__domain" role="contentinfo" aria-label="Site information">
				<HIcon name="ic-globe-16" dimensions="20px" color="h-fg-neutral-default" aria-hidden="true" />
				<HText as="p" variant="body-2-medium" color="h-fg-neutral-default" class="hero__domain-text">
					{{ domain }}
				</HText>
			</div>
		</div>
	</section>
</template>

<style scoped lang="scss">
.hero {
	--hero-glass-top: rgba(255, 255, 255, 0.22);
	--hero-glass-bottom: rgba(255, 255, 255, 0.08);
	--hero-glass-ring: rgba(30, 24, 70, 0.07);
	--hero-glass-shadow: rgba(36, 30, 80, 0.08);

	display: flex;
	flex-direction: column;
	width: 100%;

	&__header,
	&__actions {
		:deep(.h-button-v2) {
			border-radius: var(--h-border-radius-md);
		}
	}

	&__header {
		display: flex;
		align-items: center;
		justify-content: space-between;
		gap: var(--h-spacing-sm);
		margin-bottom: var(--h-spacing-md);

		@media (max-width: 768px) {
			flex-direction: column;
			align-items: flex-start;

			:deep(.h-button-v2) {
				width: 100%;
			}
		}
	}

	&__header-brand {
		display: flex;
		align-items: center;
	}

	&__header-logo {
		width: auto;
		height: 28px;

		@media (max-width: 480px) {
			height: 20px;
		}
	}

	&__banner {
		position: relative;
		display: flex;
		flex-direction: column;
		min-height: 284px;
		overflow: hidden;
		background-color: var(--h-bg-neutral-default);
		background-image: var(--hero-background);
		background-repeat: no-repeat;
		background-position: right bottom;
		background-size: auto 100%;
		border: 1px solid var(--h-stroke-default);
		border-radius: var(--h-border-radius-xl);

		@media (max-width: 768px) {
			min-height: 0;
			background-image: none;
		}
	}

	&__mobile-art {
		display: none;
		width: 100%;
		height: auto;

		@media (max-width: 768px) {
			display: block;
		}
	}

	&__content {
		position: relative;
		z-index: 1;
		display: flex;
		flex-direction: column;
		align-items: flex-start;
		gap: var(--h-spacing-md);
		max-width: 393px;
		padding: var(--h-spacing-md) var(--h-spacing-md) var(--h-spacing-3xl);

		@media (max-width: 768px) {
			max-width: none;
			padding: var(--h-spacing-md-alt) var(--h-spacing-sm) var(--h-spacing-sm);
		}
	}

	&__copy {
		display: flex;
		flex-direction: column;
		gap: var(--h-spacing-xs);
	}

	&__title {
		margin: 0;
		font-weight: 500;
	}

	&__description {
		margin: 0;
	}

	&__actions {
		display: flex;
		flex-wrap: wrap;
		align-items: center;
		gap: var(--h-spacing-2xs);
	}

	&__domain {
		position: absolute;
		bottom: var(--h-spacing-2xs);
		left: var(--h-spacing-2xs);
		z-index: 1;
		display: flex;
		align-items: center;
		gap: var(--h-spacing-2xs);
		max-width: calc(100% - 2 * var(--h-spacing-2xs));
		height: 40px;
		padding: 0 var(--h-spacing-sm);
		background: linear-gradient(180deg, var(--hero-glass-top), var(--hero-glass-bottom));
		border-radius: var(--h-border-radius-lg);
		box-shadow:
			inset 0 0 0 1px var(--hero-glass-ring),
			0 2px 8px -2px var(--hero-glass-shadow);
		backdrop-filter: blur(24px) saturate(1.8);

		@media (max-width: 768px) {
			position: static;
			margin: 0 var(--h-spacing-2xs) var(--h-spacing-2xs);
		}
	}

	&__domain-text {
		margin: 0;
		overflow: hidden;
		text-overflow: ellipsis;
		white-space: nowrap;
	}
}
</style>
