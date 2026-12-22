<script lang="ts" setup>
import { HButton, HCard, HHyperlink, HIcon, HLabel, HText } from '@hostinger/hcomponents';
import { computed, ref } from 'vue';

import BaseModal from '@/components/Modals/Base/BaseModal.vue';
import { useModal } from '@/composables';
import { useReachUrls } from '@/composables/useReachUrls';
import type { BuilderPopup } from '@/types/models';
import { getPopupVariantLabel } from '@/utils/popups';
import { translate } from '@/utils/translate';

interface Props {
	data?: Record<string, unknown>;
}

const props = defineProps<Props>();

const { closeModal } = useModal();
const { reachFormsLink, getReachPopupLink } = useReachUrls();

const popup = computed(() => props.data?.popup as BuilderPopup | undefined);
const previewUrl = computed(() => props.data?.previewUrl as string | undefined);
const editLink = computed(() => (popup.value ? getReachPopupLink(popup.value.uuid) : reachFormsLink.value));
const hasPreviewFailed = ref(false);
</script>

<template>
	<BaseModal title-alignment="left" :title="translate('hostinger_reach_popup_added_modal_title')">
		<div class="popup-added-modal">
			<HCard v-if="popup" padding="12px" border-radius="12px">
				<div class="popup-added-modal__popup">
					<img
						v-if="previewUrl && !hasPreviewFailed"
						class="popup-added-modal__image"
						:src="previewUrl"
						:alt="popup.name"
						@error="hasPreviewFailed = true"
					/>
					<div v-else class="popup-added-modal__image popup-added-modal__image--fallback">
						<HIcon name="ic-image-24" color="neutral--400" />
					</div>

					<div class="popup-added-modal__popup-text">
						<HText variant="body-1-bold" as="span" class="popup-added-modal__popup-name">
							{{ popup.name }}
						</HText>
						<HLabel variant="contain" color="primary">
							{{ getPopupVariantLabel(popup.variant) }}
						</HLabel>
					</div>
				</div>
			</HCard>

			<div class="popup-added-modal__content">
				<HText variant="body-2" as="p">
					{{ translate('hostinger_reach_popup_added_modal_live_text') }}
				</HText>
				<HText variant="body-2" as="p">
					{{ translate('hostinger_reach_popup_added_modal_rules_text') }}
				</HText>
			</div>

			<div class="popup-added-modal__footer">
				<HHyperlink
					class="popup-added-modal__edit-rules"
					:href="editLink"
					target="_blank"
					variant="button-look"
					icon-append="ic-arrow-up-right-square-16"
					icon-size="16px"
					:button-look-props="{ variant: 'outline', color: 'neutral', size: 'small' }"
				>
					{{ translate('hostinger_reach_popup_added_modal_edit_rules') }}
				</HHyperlink>
				<HButton color="primary" size="small" @click="closeModal">
					{{ translate('hostinger_reach_popup_added_modal_done') }}
				</HButton>
			</div>
		</div>
	</BaseModal>
</template>

<style lang="scss" scoped>
.popup-added-modal {
	display: flex;
	flex-direction: column;
	gap: 24px;
	margin-top: 24px;

	&__popup {
		display: flex;
		align-items: center;
		gap: 12px;
	}

	&__image {
		height: 44px;
		width: auto;
		max-width: 72px;
		flex-shrink: 0;
		object-fit: cover;
		border-radius: var(--h-border-radius-sm);

		&--fallback {
			display: flex;
			align-items: center;
			justify-content: center;
			width: 44px;
			background: var(--neutral--100);
		}
	}

	&__popup-text {
		display: flex;
		flex-direction: column;
		align-items: flex-start;
		gap: 4px;
		min-width: 0;
	}

	&__popup-name {
		color: var(--neutral--800);
	}

	&__content {
		display: flex;
		flex-direction: column;
		gap: 12px;
		color: var(--neutral--600);
	}

	&__footer {
		display: flex;
		justify-content: space-between;
		align-items: center;
		gap: 8px;
	}

	&__edit-rules {
		border: 1px solid var(--neutral--300) !important;
	}
}
</style>
