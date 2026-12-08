<script setup lang="ts">
import { onMounted, ref } from 'vue';

import FAQ from '@/components/FAQ.vue';
import Hero from '@/components/Hero.vue';
import GrowSubscribersSection from '@/components/welcome/GrowSubscribersSection.vue';
import OverviewCards from '@/components/welcome/OverviewCards.vue';
import WooCommerceSection from '@/components/welcome/WooCommerceSection.vue';
import { useModal } from '@/composables/useModal';
import { useToast } from '@/composables/useToast';
import { connectFaqData } from '@/data/faq';
import { reachRepo } from '@/data/repositories/reachRepo';
import { ModalName } from '@/types/enums/modalEnum';
import { translate } from '@/utils/translate';

const TRUSTED_AUTH_DOMAINS = /^https:\/\/auth\.hostinger\.(dev|com)/;

const { showError } = useToast();

const isConnectedToAnotherSite = ref(false);
const isButtonLoading = ref(false);
const { openModal } = useModal();
const domain = window.location.hostname;

const handleGetStarted = async () => {
	isButtonLoading.value = true;

	const [data, error] = await reachRepo.generateAuthUrl();

	isButtonLoading.value = false;

	if (error || !data) {
		showError(error?.message || translate('hostinger_reach_error_message'));

		return;
	}

	if (data.authUrl && TRUSTED_AUTH_DOMAINS.test(data.authUrl)) {
		window.location.href = data.authUrl;
	} else {
		showError(translate('hostinger_reach_error_message'));
	}
};

const openApiKeyModal = (apiKey: string = '') => {
	openModal(ModalName.REACH_API_KEY_MODAL, { apiKey }, { hasCloseButton: true, isXL: true });
};

onMounted(() => {
	const params = new URLSearchParams(window.location.search);
	const key = params.get('api_key');

	if (key !== null) {
		openApiKeyModal();
	}
});
</script>

<template>
	<div class="welcome-view">
		<div class="welcome-view__content">
			<div class="welcome-view__group">
				<Hero
					:is-connected-to-another-site="isConnectedToAnotherSite"
					:is-button-loading="isButtonLoading"
					:domain="domain"
					:on-get-started="handleGetStarted"
					:on-manual-api-key-click="() => openApiKeyModal()"
				/>
				<OverviewCards />
			</div>
			<GrowSubscribersSection />
			<WooCommerceSection />
			<FAQ :faq-data="connectFaqData" is-card />
		</div>
	</div>
</template>

<style scoped lang="scss">
.welcome-view {
	min-height: 100vh;
	padding: var(--h-spacing-lg) var(--h-spacing-lg) var(--h-spacing-xl);

	@media (max-width: 768px) {
		padding: var(--h-spacing-md) var(--h-spacing-sm) var(--h-spacing-xl);
	}

	&__content {
		display: flex;
		flex-direction: column;
		gap: var(--h-spacing-lg);
		max-width: 860px;
		margin: 0 auto;
	}

	&__group {
		display: flex;
		flex-direction: column;
		gap: var(--h-spacing-2xs);
	}
}
</style>
