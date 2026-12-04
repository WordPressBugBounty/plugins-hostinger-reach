<script setup lang="ts">
import { HLabel, HSkeletonLoader } from '@hostinger/hcomponents';
import { computed, onMounted, ref } from 'vue';

import { useReachUrls } from '@/composables/useReachUrls';
import type { BrandSettings, CampaignIdea } from '@/data/repositories/reachRepo';
import { reachRepo } from '@/data/repositories/reachRepo';
import { useGeneralDataStore } from '@/stores/generalDataStore';
import { translate } from '@/utils/translate';

const SKELETON_ROWS_COUNT = 3;
const BRAND_DETAIL_KEYS: Array<keyof BrandSettings> = ['about', 'sellingPoints', 'topics', 'keywords'];
const TOPIC_TRANSLATION_KEYS: Record<string, string> = {
	welcome: 'hostinger_reach_campaign_ideas_topic_welcome',
	sales: 'hostinger_reach_campaign_ideas_topic_sales',
	educational: 'hostinger_reach_campaign_ideas_topic_educational',
	ecomm: 'hostinger_reach_campaign_ideas_topic_ecomm',
	seasonal: 'hostinger_reach_campaign_ideas_topic_seasonal'
};

const generalStore = useGeneralDataStore();
const { reachCampaignHubLink, reachBrandSettingsLink, getReachCampaignIdeaLink } = useReachUrls();

const ideas = ref<CampaignIdea[]>([]);
const isLoading = ref(true);
const hasError = ref(false);
const hasBrandDetails = ref<boolean | null>(null);

const isVisible = computed(() => generalStore.isConnected && !hasError.value);
const isMissingBrandDetails = computed(() => hasBrandDetails.value === false);
const isEmpty = computed(() => !isLoading.value && !ideas.value.length);

const isValidIdea = (idea: CampaignIdea): boolean => !!idea?.uuid && !!idea.title?.trim() && !!idea.useCase?.trim();

const getTopicLabel = (topic?: string | null): string => {
	const translationKey = topic ? TOPIC_TRANSLATION_KEYS[topic] : undefined;

	return translationKey ? translate(translationKey) : '';
};

const hasAnyBrandDetails = (settings: BrandSettings): boolean =>
	BRAND_DETAIL_KEYS.some((key) => !!settings[key]?.length);

const loadCampaignIdeas = async () => {
	const [[ideasResponse, ideasError], [settingsResponse, settingsError]] = await Promise.all([
		reachRepo.getCampaignIdeas(),
		reachRepo.getSettings()
	]);

	const resources = ideasResponse?.resources;

	if (ideasError || !Array.isArray(resources)) {
		hasError.value = true;
		isLoading.value = false;

		return;
	}

	ideas.value = resources.filter(isValidIdea);

	if (!settingsError && settingsResponse?.data) {
		hasBrandDetails.value = hasAnyBrandDetails(settingsResponse.data);
	}

	isLoading.value = false;
};

onMounted(() => {
	if (!generalStore.isConnected) {
		return;
	}

	loadCampaignIdeas();
});
</script>

<template>
	<HCard v-if="isVisible" class="campaign-recommendations" padding="24px" border-radius="20px">
		<div class="campaign-recommendations__header">
			<HText as="h2" variant="heading-2">
				{{ translate('hostinger_reach_campaign_ideas_title') }}
			</HText>
			<HButton
				v-if="!isEmpty"
				:is-disabled="isLoading"
				variant="text"
				color="primary"
				size="small"
				icon-append="ic-arrow-up-right-square-16"
				target="_blank"
				:to="reachCampaignHubLink"
			>
				{{ translate('hostinger_reach_campaign_ideas_all_link') }}
			</HButton>
		</div>

		<div v-if="isMissingBrandDetails" class="campaign-recommendations__brand-details">
			<div class="campaign-recommendations__brand-details-icon">
				<HIcon name="ic-sparkles-24" color="primary--500" aria-hidden="true" />
			</div>
			<div class="campaign-recommendations__copy">
				<HText as="h3" variant="body-1-bold">
					{{ translate('hostinger_reach_campaign_ideas_brand_details_title') }}
				</HText>
				<HText as="p" variant="body-2" class="campaign-recommendations__secondary-text">
					{{ translate('hostinger_reach_campaign_ideas_brand_details_description') }}
				</HText>
			</div>
			<HButton
				variant="outline"
				color="neutral"
				size="small"
				icon-append="ic-arrow-up-right-square-16"
				target="_blank"
				class="campaign-recommendations__action"
				:to="reachBrandSettingsLink"
			>
				{{ translate('hostinger_reach_campaign_ideas_brand_details_link') }}
			</HButton>
		</div>

		<ul v-if="isLoading" class="campaign-recommendations__list" role="status" aria-live="polite">
			<li v-for="index in SKELETON_ROWS_COUNT" :key="index" class="campaign-recommendations__row">
				<HSkeletonLoader width="40px" height="40px" border-radius="sm" />
				<div class="campaign-recommendations__copy">
					<HSkeletonLoader width="60%" height="16px" border-radius="sm" />
					<HSkeletonLoader width="90%" height="14px" border-radius="sm" />
				</div>
				<HSkeletonLoader width="120px" height="20px" border-radius="sm" />
			</li>
		</ul>

		<ul v-else-if="ideas.length" class="campaign-recommendations__list">
			<li v-for="idea in ideas" :key="idea.uuid" class="campaign-recommendations__row">
				<div class="campaign-recommendations__row-icon">
					<HIcon name="ic-envelope-16" color="neutral--400" aria-hidden="true" />
				</div>
				<div class="campaign-recommendations__copy">
					<div class="campaign-recommendations__title">
						<HText as="h3" variant="body-2-bold">{{ idea.title }}</HText>
						<HLabel v-if="getTopicLabel(idea.topic)" color="grayLight" variant="contain">
							{{ getTopicLabel(idea.topic) }}
						</HLabel>
					</div>
					<HText as="p" variant="body-2" class="campaign-recommendations__secondary-text">
						{{ idea.useCase }}
					</HText>
				</div>
				<HButton
					variant="text"
					color="neutral"
					size="small"
					icon-append="ic-arrow-up-right-square-16"
					target="_blank"
					class="campaign-recommendations__action"
					:to="getReachCampaignIdeaLink(idea.uuid)"
				>
					{{ translate('hostinger_reach_campaign_ideas_create_campaign') }}
				</HButton>
			</li>
		</ul>

		<div v-else-if="!isMissingBrandDetails" class="campaign-recommendations__empty">
			<HIcon name="ic-sparkles-24" dimensions="48px" color="primary--500" aria-hidden="true" />
			<HText as="h3" variant="heading-2">
				{{ translate('hostinger_reach_campaign_ideas_empty_title') }}
			</HText>
			<HText as="p" variant="body-2" class="campaign-recommendations__secondary-text">
				{{ translate('hostinger_reach_campaign_ideas_empty_subtitle') }}
			</HText>
			<HButton
				variant="contain"
				color="neutral"
				size="small"
				icon-append="ic-arrow-up-right-square-16"
				target="_blank"
				class="campaign-recommendations__empty-action"
				:to="reachCampaignHubLink"
			>
				{{ translate('hostinger_reach_campaign_ideas_get_in_reach') }}
			</HButton>
		</div>
	</HCard>
</template>

<style scoped lang="scss">
.campaign-recommendations {
	display: flex;
	flex-direction: column;
	gap: 16px;
	width: 100%;
	border: 1px solid var(--neutral--200);

	&__header {
		display: flex;
		align-items: center;
		justify-content: space-between;
		gap: 8px;
	}

	&__brand-details {
		display: flex;
		align-items: center;
		gap: 16px;
		padding: 16px;
		border: 1px solid var(--neutral--200);
		border-radius: 12px;

		@media (max-width: 768px) {
			flex-wrap: wrap;
		}
	}

	&__brand-details-icon,
	&__row-icon {
		display: flex;
		flex: 0 0 40px;
		align-items: center;
		justify-content: center;
		height: 40px;
		border-radius: 8px;
	}

	&__brand-details-icon {
		background: var(--primary--50);
	}

	&__row-icon {
		background: var(--neutral--50);
	}

	&__list {
		margin: 0;
		padding: 0;
		list-style: none;
	}

	&__row {
		display: flex;
		align-items: center;
		gap: 12px;
		margin: 0;
		padding: 16px 0;

		& + & {
			border-top: 1px solid var(--neutral--200);
		}

		@media (max-width: 768px) {
			flex-wrap: wrap;
		}
	}

	&__title {
		display: flex;
		flex-wrap: wrap;
		align-items: center;
		gap: 8px;
	}

	&__copy {
		display: flex;
		flex: 1;
		flex-direction: column;
		gap: 4px;
		min-width: 0;
		overflow-wrap: anywhere;
	}

	&__secondary-text {
		color: var(--neutral--500);
	}

	&__action {
		flex-shrink: 0;
	}

	&__empty {
		display: flex;
		flex-direction: column;
		align-items: center;
		gap: 8px;
		padding: 24px;
		text-align: center;
		border: 1px solid var(--neutral--200);
		border-radius: 12px;
	}

	&__empty-action {
		margin-top: 8px;
	}
}
</style>
