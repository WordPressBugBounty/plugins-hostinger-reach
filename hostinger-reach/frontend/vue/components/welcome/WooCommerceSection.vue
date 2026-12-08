<script setup lang="ts">
import aiStoreImage from '@/assets/images/welcome/welcome-woo-ai-store.webp';
import checkoutOptInImage from '@/assets/images/welcome/welcome-woo-checkout-opt-in.webp';
import emailAutomationsImage from '@/assets/images/welcome/welcome-woo-email-automations.webp';
import FeatureCard from '@/components/welcome/FeatureCard.vue';
import { translate } from '@/utils/translate';

interface WooCommerceCard {
	id: string;
	image: string;
	title: string;
	description: string;
	imagePosition?: string;
}

const cards: WooCommerceCard[] = [
	{
		id: 'checkout-opt-in',
		image: checkoutOptInImage,
		imagePosition: 'center 80%',
		title: translate('hostinger_reach_welcome_woo_checkout_title'),
		description: translate('hostinger_reach_welcome_woo_checkout_description')
	},
	{
		id: 'email-automations',
		image: emailAutomationsImage,
		title: translate('hostinger_reach_welcome_woo_automations_title'),
		description: translate('hostinger_reach_welcome_woo_automations_description')
	},
	{
		id: 'ai-store',
		image: aiStoreImage,
		title: translate('hostinger_reach_welcome_woo_ai_title'),
		description: translate('hostinger_reach_welcome_woo_ai_description')
	}
];
</script>

<template>
	<section class="welcome-section" aria-labelledby="woocommerce-heading">
		<HText
			id="woocommerce-heading"
			as="h2"
			variant="heading-2"
			color="h-fg-neutral-default"
			class="welcome-section__title"
		>
			{{ translate('hostinger_reach_welcome_woo_title') }}
		</HText>
		<div class="welcome-section__grid welcome-section__grid--three">
			<FeatureCard
				v-for="card in cards"
				:key="card.id"
				:image="card.image"
				:title="card.title"
				:description="card.description"
				:image-position="card.imagePosition"
				is-compact
				:data-qa="`woo-card-${card.id}`"
			/>
		</div>
	</section>
</template>

<style scoped lang="scss">
@use './welcome-section';
</style>
