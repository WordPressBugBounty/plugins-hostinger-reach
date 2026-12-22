import type { PopupVariant } from '@/types/models';
import { translate } from '@/utils/translate';

const VARIANT_LABEL_KEYS: Record<PopupVariant, string> = {
	classic: 'hostinger_reach_popup_variant_classic',
	wheel: 'hostinger_reach_popup_variant_wheel',
	scratch: 'hostinger_reach_popup_variant_scratch'
};

const normalizeDomain = (domain: string) => domain.toLowerCase().replace(/^www\./, '');

export const isPopupLimitedToOtherSites = (websites: string[] | undefined, domain: string) => {
	if (!websites?.length) return false;

	const siteDomain = normalizeDomain(domain ?? '');

	return !websites.some((website) => normalizeDomain(website) === siteDomain);
};

export const getPopupLimitText = (websites: string[]) =>
	websites.length === 1
		? translate('hostinger_reach_select_popup_limited_to_domain').replace('{domain}', websites[0])
		: translate('hostinger_reach_select_popup_limited_to_other_sites');

export const getPopupVariantLabel = (variant?: string) =>
	translate(VARIANT_LABEL_KEYS[variant as PopupVariant] ?? VARIANT_LABEL_KEYS.classic);
