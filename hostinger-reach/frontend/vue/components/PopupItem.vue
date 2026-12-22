<script setup lang="ts">
import { HLabel, HMenu, HMenuItem } from '@hostinger/hcomponents';
import { ref } from 'vue';

import { useReachUrls } from '@/composables/useReachUrls';
import { useToast } from '@/composables/useToast';
import { usePopupsStore } from '@/stores/popupsStore';
import type { AddedPopup } from '@/types/models';
import { translate } from '@/utils/translate';

interface Props {
	popup: AddedPopup;
}

const props = defineProps<Props>();

const popupsStore = usePopupsStore();
const { getReachPopupLink } = useReachUrls();
const { showSuccess, showError } = useToast();

const isRemoving = ref(false);

const handleRemove = async () => {
	if (isRemoving.value) return;

	isRemoving.value = true;

	const isRemoved = await popupsStore.removePopup(props.popup.uuid);
	isRemoving.value = false;

	if (!isRemoved) {
		showError(translate('hostinger_reach_error_message'));

		return;
	}

	showSuccess(translate('hostinger_reach_popup_item_removed'));
};
</script>

<template>
	<div class="popup-item">
		<div class="popup-item__cell popup-item__cell--name">
			<span class="popup-item__title">{{ props.popup.name }}</span>
			<HLabel variant="contain" color="primary">
				{{ translate('hostinger_reach_popup_item_label') }}
			</HLabel>
		</div>
		<div class="popup-item__cell popup-item__cell--status">
			<HLabel v-if="popupsStore.isPopupInactive(props.popup.uuid)" variant="contain" color="grayLight">
				{{ translate('hostinger_reach_popup_item_inactive') }}
			</HLabel>
		</div>
		<div class="popup-item__cell popup-item__cell--actions">
			<HMenu
				trigger-component="iconButton"
				icon="ic-dots-vertical-16"
				:label="translate('hostinger_reach_popup_item_actions')"
				:icon-button-props="{ variant: 'outline', color: 'neutral', size: 'small' }"
				placement="bottom-end"
				:is-loading="isRemoving"
			>
				<HMenuItem
					:label="translate('hostinger_reach_popup_item_edit')"
					icon-prepend="ic-arrow-up-right-square-16"
					:href="getReachPopupLink(props.popup.uuid)"
					target="_blank"
				/>
				<HMenuItem
					:label="translate('hostinger_reach_popup_item_remove')"
					icon-prepend="ic-bin-16"
					@click="handleRemove"
				/>
			</HMenu>
		</div>
	</div>
</template>

<style scoped lang="scss">
.popup-item {
	display: flex;
	align-items: center;
	border-top: 1px solid var(--neutral--200);

	&:first-child {
		border-top: none;
	}

	&__cell {
		display: flex;
		align-items: center;

		&--name {
			width: 40%;
			gap: 8px;
		}

		&--status {
			width: 27%;
		}

		&--actions {
			width: 40%;
			justify-content: flex-end;
		}
	}

	&__title {
		font-weight: 500;
		font-size: 14px;
		color: var(--neutral--600);
	}

	@media (max-width: 1023px) {
		flex-direction: column;
		gap: 12px;
		background: var(--neutral--50);
		margin-bottom: 12px;

		&__cell--name,
		&__cell--actions {
			width: 100%;
			justify-content: flex-start;
		}

		&__cell--status {
			display: none;
		}
	}
}
</style>
