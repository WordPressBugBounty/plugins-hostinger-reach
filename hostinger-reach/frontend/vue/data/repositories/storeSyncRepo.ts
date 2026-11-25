import { useGeneralDataStore } from '@/stores/generalDataStore';
import { Header } from '@/types/enums';
import type { AuthorizeRequestHeaders, StoreSyncState } from '@/types/models';
import { generateCorrelationId } from '@/utils/helpers';
import httpService from '@/utils/services/httpService';

const URL = `${hostinger_reach_reach_data.rest_base_url}hostinger-reach/v1/store-sync`;

const getConfig = (headers?: AuthorizeRequestHeaders) => {
	const { nonce } = useGeneralDataStore();

	return {
		headers: {
			[Header.CORRELATION_ID]: headers?.[Header.CORRELATION_ID] || generateCorrelationId(),
			[Header.WP_NONCE]: nonce
		}
	};
};

export const storeSyncRepo = {
	getStatus: (headers?: AuthorizeRequestHeaders) => httpService.get<StoreSyncState>(URL, getConfig(headers)),

	startSync: (headers?: AuthorizeRequestHeaders) => httpService.post<StoreSyncState>(URL, {}, getConfig(headers))
};
