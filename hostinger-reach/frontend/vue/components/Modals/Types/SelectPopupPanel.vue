<script lang="ts" setup>
import {
	HButton,
	HHyperlink,
	HIcon,
	HIconButton,
	HInput,
	HLabel,
	HSkeletonLoader,
	HText
} from '@hostinger/hcomponents';
import { storeToRefs } from 'pinia';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

import SelectFormEmptyState from '@/components/Modals/Types/SelectFormEmptyState.vue';
import { useModal } from '@/composables';
import { useAmplitudeEvent } from '@/composables/useAmplitudeEvent';
import { useReachUrls } from '@/composables/useReachUrls';
import { useToast } from '@/composables/useToast';
import { useBuilderFormsStore, usePopupsStore } from '@/stores';
import { ModalName } from '@/types/enums';
import { AMPLITUDE_EVENT, POPUP_UPGRADE_EVENT_PROPERTIES } from '@/types/enums/amplitudeEnum';
import type { BuilderPopup } from '@/types/models';
import { getPopupLimitText, getPopupVariantLabel, isPopupLimitedToOtherSites } from '@/utils/popups';
import { translate } from '@/utils/translate';

const { closeModal, openModal } = useModal();
const { showError } = useToast();
const { sendAmplitudeEvent } = useAmplitudeEvent();
const { reachFormsCreateLink, reachPlanUpgradeLink } = useReachUrls();

const popupsStore = usePopupsStore();
const { allPopups, popups, isPopupsAvailable, isLoading, isLoaded, hasLoadError } = storeToRefs(popupsStore);
const { previewImageUrl } = useBuilderFormsStore();

const selectedPopupId = ref('');
const searchQuery = ref('');
const failedPreviews = ref<Set<string>>(new Set());
const isAdding = ref(false);
const hasOpenedUpgrade = ref(false);

const markPreviewFailed = (uuid: string) => {
	failedPreviews.value = new Set(failedPreviews.value).add(uuid);
};

const isLimited = (popup: BuilderPopup) => isPopupLimitedToOtherSites(popup.websites, window.location.hostname);

const getPopupRank = (popup: BuilderPopup) => {
	if (isLimited(popup)) return 2;

	return popupsStore.isPopupAdded(popup.uuid) ? 1 : 0;
};

const filteredPopups = computed(() => {
	const query = searchQuery.value.trim().toLowerCase();
	const matching = query ? popups.value.filter((popup) => popup.name.toLowerCase().includes(query)) : popups.value;

	return [...matching].sort((a, b) => getPopupRank(a) - getPopupRank(b));
});

const isLoadingPopups = computed(() => isLoading.value || !isLoaded.value);
const isLocked = computed(() => isLoaded.value && !isPopupsAvailable.value);
const hasNoPopups = computed(() => isLoaded.value && allPopups.value.length === 0);
const isLoadFailed = computed(() => hasNoPopups.value && hasLoadError.value);
const isEmpty = computed(() => hasNoPopups.value && !hasLoadError.value);
const hasNoActivePopups = computed(() => allPopups.value.length > 0 && popups.value.length === 0);
const hasEmptyState = computed(() => isLocked.value || isLoadFailed.value || isEmpty.value || hasNoActivePopups.value);

watch(
	isLocked,
	(locked) => {
		if (locked) sendAmplitudeEvent(AMPLITUDE_EVENT.POPUP_SHOW, POPUP_UPGRADE_EVENT_PROPERTIES);
	},
	{ immediate: true }
);

const selectedPopup = computed(() => popups.value.find((popup) => popup.uuid === selectedPopupId.value));
const canAddSelected = computed(() => !!selectedPopup.value && !popupsStore.isPopupAdded(selectedPopup.value.uuid));

const selectFirst = (list: BuilderPopup[]) => {
	selectedPopupId.value = list.find((popup) => !isLimited(popup))?.uuid ?? '';
};

watch(filteredPopups, (list) => {
	if (!list.some((popup) => popup.uuid === selectedPopupId.value)) {
		selectFirst(list);
	}
});

const handleSelect = (popup: BuilderPopup) => {
	if (isLimited(popup)) return;

	selectedPopupId.value = popup.uuid;
};

const handleRefresh = async () => {
	await popupsStore.loadPopups(true);

	if (hasLoadError.value && allPopups.value.length > 0) {
		showError(translate('hostinger_reach_error_message'));
	}

	selectFirst(filteredPopups.value);
};

const handleAdd = async () => {
	const popup = selectedPopup.value;

	if (!popup || !canAddSelected.value || isAdding.value) return;

	isAdding.value = true;

	const isAdded = await popupsStore.addPopup(popup.uuid);
	isAdding.value = false;

	if (!isAdded) {
		showError(translate('hostinger_reach_error_message'));

		return;
	}

	closeModal();
	openModal(
		ModalName.POPUP_ADDED_MODAL,
		{ data: { popup, previewUrl: previewImageUrl(popup.uuid) } },
		{ hasCloseButton: true, isMD: true }
	);
};

const handleUpgradeClick = () => {
	hasOpenedUpgrade.value = true;
	sendAmplitudeEvent(AMPLITUDE_EVENT.POPUP_CLICK, POPUP_UPGRADE_EVENT_PROPERTIES);
};

const handleVisibilityChange = () => {
	if (document.visibilityState === 'visible' && hasOpenedUpgrade.value && isLocked.value) {
		handleRefresh();
	}
};

onMounted(async () => {
	document.addEventListener('visibilitychange', handleVisibilityChange);
	await popupsStore.loadPopups(isLocked.value);
	selectFirst(filteredPopups.value);
});

onBeforeUnmount(() => {
	document.removeEventListener('visibilitychange', handleVisibilityChange);
});
</script>

<template>
	<div
		class="select-popup-panel__content"
		:class="{ 'select-popup-panel__content--empty': !isLoadingPopups && hasEmptyState }"
	>
		<SelectFormEmptyState
			v-if="!isLoadingPopups && isLocked"
			icon="ic-lightning-16"
			:title="translate('hostinger_reach_select_popup_locked_title')"
			:subtitle="translate('hostinger_reach_select_popup_locked_subtitle')"
			:action-text="translate('hostinger_reach_select_popup_locked_button')"
			:action-link="reachPlanUpgradeLink"
			:has-action-icon="false"
			:has-refresh="false"
			@action="handleUpgradeClick"
		/>

		<SelectFormEmptyState
			v-else-if="!isLoadingPopups && isLoadFailed"
			icon="ic-browser-window-16"
			:title="translate('hostinger_reach_select_popup_error_title')"
			:subtitle="translate('hostinger_reach_select_popup_error_subtitle')"
			:has-action="false"
			@refresh="handleRefresh"
		/>

		<SelectFormEmptyState
			v-else-if="!isLoadingPopups && hasNoActivePopups"
			icon="ic-browser-window-16"
			:title="translate('hostinger_reach_select_popup_inactive_title')"
			:subtitle="translate('hostinger_reach_select_popup_inactive_subtitle')"
			:action-text="translate('hostinger_reach_header_go_to_reach_button')"
			:has-action-icon="false"
			@refresh="handleRefresh"
		/>

		<SelectFormEmptyState
			v-else-if="!isLoadingPopups && isEmpty"
			icon="ic-browser-window-16"
			:title="translate('hostinger_reach_select_popup_empty_title')"
			:subtitle="translate('hostinger_reach_select_popup_empty_subtitle')"
			:action-link="reachFormsCreateLink"
			@refresh="handleRefresh"
		/>

		<div v-else class="select-popup-panel__list">
			<div class="select-popup-panel__list-popups">
				<template v-if="isLoadingPopups">
					<div class="select-popup-panel__grid">
						<div v-for="n in 4" :key="`skeleton-${n}`" class="select-popup-panel__item">
							<div class="select-popup-panel__item-header">
								<HSkeletonLoader width="60%" height="24px" border-radius="sm" />
								<HSkeletonLoader width="30%" height="24px" border-radius="sm" />
							</div>
							<div class="select-popup-panel__thumb">
								<HSkeletonLoader width="100%" height="100%" border-radius="lg" />
							</div>
						</div>
					</div>
				</template>

				<template v-else>
					<div class="select-popup-panel__search">
						<HInput
							v-model="searchQuery"
							size="small"
							icon-prepend="ic-search-16"
							:show-clear-icon="true"
							:remove-bottom-padding="true"
							:placeholder="translate('hostinger_reach_select_form_modal_search_placeholder')"
						/>
					</div>

					<div v-if="filteredPopups.length > 0" class="select-popup-panel__grid">
						<button
							v-for="popup in filteredPopups"
							:key="popup.uuid"
							type="button"
							class="select-popup-panel__item"
							:class="{
								'select-popup-panel__item--selected': popup.uuid === selectedPopupId,
								'select-popup-panel__item--limited': isLimited(popup)
							}"
							:disabled="isLimited(popup)"
							@click="handleSelect(popup)"
						>
							<div class="select-popup-panel__item-header">
								<HText variant="body-1-bold" as="span" class="select-popup-panel__name">
									{{ popup.name }}
								</HText>
								<div class="select-popup-panel__labels">
									<HLabel
										v-if="popupsStore.isPopupAdded(popup.uuid)"
										class="select-popup-panel__added-label"
										variant="contain"
										color="success"
									>
										{{ translate('hostinger_reach_select_popup_added_label') }}
									</HLabel>
									<HLabel variant="contain" color="primary">
										{{ getPopupVariantLabel(popup.variant) }}
									</HLabel>
								</div>
							</div>

							<div class="select-popup-panel__thumb">
								<img
									v-if="!failedPreviews.has(popup.uuid)"
									class="select-popup-panel__image"
									:src="previewImageUrl(popup.uuid)"
									:alt="popup.name"
									loading="lazy"
									@error="markPreviewFailed(popup.uuid)"
								/>
								<HIcon v-else name="ic-image-24" color="neutral--400" />
								<HText v-if="isLimited(popup)" as="span" variant="body-3" class="select-popup-panel__limited-text">
									{{ getPopupLimitText(popup.websites) }}
								</HText>
							</div>
						</button>
					</div>

					<HText v-else as="p" variant="body-2" class="select-popup-panel__no-results">
						{{ translate('hostinger_reach_select_form_modal_no_results') }}
					</HText>
				</template>
			</div>

			<div class="select-popup-panel__list-preview">
				<HSkeletonLoader v-if="isLoadingPopups" width="100%" height="100%" border-radius="md" />

				<div v-else-if="selectedPopup" class="select-popup-panel__preview">
					<div class="select-popup-panel__preview-image-wrapper">
						<img
							v-if="!failedPreviews.has(selectedPopup.uuid)"
							class="select-popup-panel__preview-image"
							:src="previewImageUrl(selectedPopup.uuid)"
							:alt="selectedPopup.name"
							@error="markPreviewFailed(selectedPopup.uuid)"
						/>
						<HIcon v-else name="ic-image-24" color="neutral--400" />
					</div>

					<div class="select-popup-panel__preview-info">
						<HIcon class="select-popup-panel__preview-info-icon" name="ic-info-circle-16" color="primary--500" />
						<HText as="span" variant="body-2">
							{{ translate('hostinger_reach_select_popup_preview_info') }}
						</HText>
					</div>
				</div>
			</div>
		</div>
	</div>

	<div v-if="isLoadingPopups || !hasEmptyState" class="select-popup-panel__footer">
		<div class="select-popup-panel__footer-start">
			<HHyperlink
				class="select-popup-panel__footer-create"
				:href="reachFormsCreateLink"
				target="_blank"
				variant="button-look"
				icon-prepend="ic-plus-16"
				icon-append="ic-arrow-up-right-square-16"
				icon-size="16px"
				:button-look-props="{ variant: 'outline', color: 'neutral', size: 'small' }"
			>
				{{ translate('hostinger_reach_select_form_modal_create_new') }}
			</HHyperlink>

			<HIconButton
				class="select-popup-panel__footer-refresh"
				icon="ic-refresh-16"
				:icon-description="translate('hostinger_reach_select_form_modal_refresh')"
				variant="outline"
				color="neutral"
				size="small"
				:is-loading="isLoadingPopups"
				@click="handleRefresh"
			/>
		</div>

		<div class="select-popup-panel__footer-actions">
			<HButton variant="text" color="neutral" size="small" @click="closeModal">
				{{ translate('hostinger_reach_select_form_modal_cancel') }}
			</HButton>
			<HButton
				class="select-popup-panel__add"
				color="primary"
				size="small"
				:is-disabled="!canAddSelected"
				:is-loading="isAdding"
				@click="handleAdd"
			>
				{{ translate('hostinger_reach_select_popup_add') }}
			</HButton>
		</div>
	</div>
</template>

<style lang="scss" scoped>
.select-popup-panel {
	&__content {
		&--empty {
			padding: 56px 24px;
		}
	}

	&__list {
		display: grid;
		grid-template-columns: 1fr 1fr;
		height: 480px;
	}

	&__list-popups {
		display: flex;
		flex-direction: column;
		min-height: 0;
		overflow-y: auto;
	}

	&__search {
		position: sticky;
		top: 0;
		z-index: 1;
		padding: 16px 24px 8px;
		background: var(--neutral--0);

		:deep(.h-form-field) {
			margin-bottom: 0;
		}

		:deep(input:focus) {
			box-shadow: none;
			outline: 0;
		}
	}

	&__grid {
		display: grid;
		grid-template-columns: 1fr 1fr;
		gap: 16px;
		align-content: start;
		padding: 24px;
	}

	&__item {
		display: flex;
		flex-direction: column;
		gap: 8px;
		min-width: 0;
		padding: 0;
		border: none;
		background: transparent;
		cursor: pointer;
		text-align: left;

		&:focus-visible {
			outline: none;
		}

		&--limited {
			cursor: not-allowed;

			.select-popup-panel__item-header,
			.select-popup-panel__image {
				opacity: 0.5;
			}
		}
	}

	&__item-header {
		display: flex;
		flex-direction: column;
		align-items: flex-start;
		gap: 4px;
		min-width: 0;
	}

	&__name {
		max-width: 100%;
		overflow: hidden;
		color: var(--neutral--800);
		text-overflow: ellipsis;
		white-space: nowrap;
	}

	&__labels {
		display: flex;
		flex-shrink: 0;
		gap: 4px;
	}

	&__limited-text {
		position: absolute;
		right: 0;
		bottom: 0;
		left: 0;
		padding: 8px 12px;
		background: var(--neutral--0);
		color: var(--neutral--600) !important;
		text-align: center;
	}

	&__thumb {
		position: relative;
		display: flex;
		align-items: center;
		justify-content: center;
		width: 100%;
		height: 140px;
		overflow: hidden;
		background: #f5f5f6;
		border-radius: 16px;
		border: 3px solid transparent;
		transition: border-color 0.2s ease;
	}

	&__image {
		width: 100%;
		height: 100%;
		object-fit: cover;
	}

	&__item--selected &__thumb {
		border-color: var(--h-bg-brand-default);
	}

	&__no-results {
		padding: 24px 16px;
		color: var(--neutral--300);
		text-align: center;
	}

	&__list-preview {
		display: flex;
		flex-direction: column;
		overflow-y: auto;
		padding: 24px;
		background: #f5f5f6;
	}

	&__preview {
		display: flex;
		flex-direction: column;
		overflow: hidden;
		border: 1px solid var(--neutral--200);
		border-radius: 12px;
		background: var(--neutral--0);
	}

	&__preview-image-wrapper {
		display: flex;
		align-items: center;
		justify-content: center;
		min-height: 320px;
		background: #f5f5f6;
	}

	&__preview-image {
		width: 100%;
		height: auto;
		object-fit: contain;
	}

	&__preview-info {
		display: flex;
		align-items: flex-start;
		gap: 8px;
		padding: 12px 16px;
		color: var(--neutral--600);
	}

	&__preview-info-icon {
		flex-shrink: 0;
		margin-top: 2px;
	}

	&__footer {
		display: flex;
		justify-content: space-between;
		align-items: center;
		gap: 8px;
		flex-wrap: wrap;
		border-top: 1px solid var(--neutral--200);
		padding: 16px 24px;
	}

	&__footer-start,
	&__footer-actions {
		display: flex;
		align-items: center;
		gap: 8px;
	}

	&__footer-create,
	&__footer-refresh {
		border: 1px solid var(--neutral--300) !important;
	}

	&__footer-refresh {
		--h-circle-loader-size-small: 16px;
	}

	@media (max-width: 768px) {
		&__list,
		&__grid {
			grid-template-columns: 1fr;
		}

		&__list-preview {
			display: none;
		}
	}
}
</style>
