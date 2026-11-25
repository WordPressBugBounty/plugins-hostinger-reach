<script setup lang="ts">
import { HNotificationRow, HSkeletonLoader } from '@hostinger/hcomponents';
import { computed, onBeforeUnmount, onMounted } from 'vue';

import { useGeneralDataStore } from '@/stores/generalDataStore';
import { useStoreSyncStore } from '@/stores/storeSyncStore';
import { formatLocaleDate } from '@/utils/helpers';
import { translate } from '@/utils/translate';

const storeSyncStore = useStoreSyncStore();
const generalDataStore = useGeneralDataStore();

const label = computed(() => {
	if (storeSyncStore.isSyncing) {
		return translate('hostinger_reach_store_sync_syncing_label');
	}

	if (storeSyncStore.isSynced && storeSyncStore.completedAt) {
		return translate('hostinger_reach_store_sync_synced_label').replace(
			'{date}',
			formatLocaleDate(storeSyncStore.completedAt, generalDataStore.locale)
		);
	}

	return translate('hostinger_reach_store_sync_not_synced_label');
});

const actionText = computed(() => {
	if (storeSyncStore.isSyncing) {
		return undefined;
	}

	return translate(
		storeSyncStore.isSynced ? 'hostinger_reach_store_sync_resync_button' : 'hostinger_reach_store_sync_button'
	);
});

onMounted(() => storeSyncStore.startPolling());
onBeforeUnmount(() => storeSyncStore.stopPolling());
</script>

<template>
	<HSkeletonLoader v-if="!storeSyncStore.hasLoadedStatus" width="100%" height="56px" border-radius="lg" />
	<HNotificationRow
		v-else
		:show-close-icon="false"
		:label="label"
		:primary-action-text="actionText"
		:primary-action-props="{ isLoading: storeSyncStore.isStarting, variant: 'outlineStrong' }"
		:variant="storeSyncStore.isSynced ? 'success' : 'info'"
		@primary-action-click="storeSyncStore.startSync()"
	/>
</template>
