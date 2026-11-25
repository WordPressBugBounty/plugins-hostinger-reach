import type { AxiosResponse } from 'axios';

interface BaseApiResponse<T> {
	success?: boolean;
	data?: T;
	error?: Error | string | null;
}

export const generateCorrelationId = (): string => `${Date.now()}-${Math.random().toString(36).substr(2, 9)}`;

export const asyncCall = async <T>(
	promise: Promise<AxiosResponse<BaseApiResponse<T>>>
): Promise<[T | null, Error | null, number | null]> => {
	try {
		const response = await promise;

		if (!response.data.error || (Array.isArray(response.data.error) && !response.data.error.length)) {
			const responseData = response.data.data || response.data;

			return [responseData as T, null, response.status];
		}

		return [null, response.data.error as Error, response.status];
	} catch (error) {
		return [null, error as Error, error.status];
	}
};

export const formatLocaleDate = (isoDate: string, locale?: string): string => {
	const date = new Date(isoDate);
	const options: Intl.DateTimeFormatOptions = { dateStyle: 'medium' };

	try {
		return new Intl.DateTimeFormat(locale?.replace(/_/g, '-') || undefined, options).format(date);
	} catch {
		return new Intl.DateTimeFormat(undefined, options).format(date);
	}
};
