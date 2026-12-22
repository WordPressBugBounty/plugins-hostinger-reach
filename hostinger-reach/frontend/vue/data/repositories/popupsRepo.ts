import { useGeneralDataStore } from '@/stores/generalDataStore';
import { Header } from '@/types/enums';
import type { AddedPopup, BuilderPopupsResponse, PopupFeature } from '@/types/models';
import { generateCorrelationId } from '@/utils/helpers';
import httpService from '@/utils/services/httpService';

const URL = `${hostinger_reach_reach_data.rest_base_url}hostinger-reach/v1`;

const getHeaders = () => {
	const { nonce } = useGeneralDataStore();

	return {
		[Header.CORRELATION_ID]: generateCorrelationId(),
		[Header.WP_NONCE]: nonce
	};
};

export const popupsRepo = {
	getBuilderPopups: () =>
		httpService.get<BuilderPopupsResponse>(`${URL}/builder-popups`, {
			headers: getHeaders(),
			params: {
				_: Date.now()
			}
		}),

	getPopupFeatures: () =>
		httpService.get<PopupFeature[]>(`${URL}/builder-popups/features`, {
			headers: getHeaders()
		}),

	getAddedPopups: () =>
		httpService.get<AddedPopup[]>(`${URL}/popups`, {
			headers: getHeaders()
		}),

	addPopup: (uuid: string) =>
		httpService.post<AddedPopup[]>(
			`${URL}/popups`,
			{ uuid },
			{
				headers: getHeaders()
			}
		),

	removePopup: (uuid: string) =>
		httpService.delete<AddedPopup[]>(`${URL}/popups/${encodeURIComponent(uuid)}`, {
			headers: getHeaders()
		})
};
