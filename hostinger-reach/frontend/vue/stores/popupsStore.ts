import { defineStore } from 'pinia';
import { computed, ref } from 'vue';

import { amplitudeRepo } from '@/data/repositories/amplitudeRepo';
import { popupsRepo } from '@/data/repositories/popupsRepo';
import { AMPLITUDE_EVENT, SITE_POPUP_EVENT_PROPERTIES } from '@/types/enums/amplitudeEnum';
import type { AddedPopup, BuilderPopup } from '@/types/models';

const POPUP_FEATURE = 'FormPopups';
const POPUP_STATUS_ACTIVE = 'active';

export const usePopupsStore = defineStore('popupsStore', () => {
	const allPopups = ref<BuilderPopup[]>([]);
	const addedPopups = ref<AddedPopup[]>([]);
	const isPopupsAvailable = ref(true);
	const isLoading = ref(false);
	const isLoaded = ref(false);
	const hasLoadError = ref(false);

	const popups = computed(() => allPopups.value.filter((popup) => popup.status === POPUP_STATUS_ACTIVE));
	const hasAddedPopups = computed(() => addedPopups.value.length > 0);

	let inFlight: Promise<void> | null = null;

	const fetchPopups = async () => {
		isLoading.value = true;

		const [[response, popupsError], [features, featuresError]] = await Promise.all([
			popupsRepo.getBuilderPopups(),
			popupsRepo.getPopupFeatures()
		]);

		hasLoadError.value = !!popupsError;

		if (!popupsError) {
			allPopups.value = response?.resources ?? [];
		}

		if (!featuresError) {
			isPopupsAvailable.value = Array.isArray(features)
				? features.find((feature) => feature.feature === POPUP_FEATURE)?.available !== false
				: true;
		}

		isLoaded.value = true;
		isLoading.value = false;
	};

	const loadPopups = async (force = false) => {
		if (isLoaded.value && !hasLoadError.value && !force) return;
		if (inFlight) return inFlight;

		inFlight = fetchPopups().finally(() => {
			inFlight = null;
		});

		return inFlight;
	};

	const loadPopupStatuses = async () => {
		const [response, error] = await popupsRepo.getBuilderPopups();

		if (!error) {
			allPopups.value = response?.resources ?? [];
		}
	};

	const loadAddedPopups = async () => {
		const [data] = await popupsRepo.getAddedPopups();

		if (Array.isArray(data)) {
			addedPopups.value = data;
		}
	};

	const isPopupAdded = (uuid: string) => addedPopups.value.some((popup) => popup.uuid === uuid);

	const isPopupInactive = (uuid: string) => {
		const popup = allPopups.value.find((loadedPopup) => loadedPopup.uuid === uuid);

		return !!popup && popup.status !== POPUP_STATUS_ACTIVE;
	};

	const addPopup = async (uuid: string) => {
		const [data, error] = await popupsRepo.addPopup(uuid);

		if (error || !Array.isArray(data)) return false;

		addedPopups.value = data;
		amplitudeRepo.postHostingerAmplitude(AMPLITUDE_EVENT.SITE_FORM_ADD, SITE_POPUP_EVENT_PROPERTIES);

		return true;
	};

	const removePopup = async (uuid: string) => {
		const [data, error] = await popupsRepo.removePopup(uuid);

		if (error || !Array.isArray(data)) return false;

		addedPopups.value = data;
		amplitudeRepo.postHostingerAmplitude(AMPLITUDE_EVENT.SITE_FORM_REMOVE, SITE_POPUP_EVENT_PROPERTIES);

		return true;
	};

	return {
		allPopups,
		popups,
		addedPopups,
		hasAddedPopups,
		isPopupsAvailable,
		isLoading,
		isLoaded,
		hasLoadError,
		loadPopups,
		loadPopupStatuses,
		loadAddedPopups,
		isPopupAdded,
		isPopupInactive,
		addPopup,
		removePopup
	};
});
