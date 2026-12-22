export const AMPLITUDE_EVENT = {
	FORM_SUBMITTED: "wordpress.reach.form_submitted",
	SITE_FORM_ADD: "reach.site_form.add",
	SITE_FORM_REMOVE: "reach.site_form.remove",
	POPUP_SHOW: "popup.show",
	POPUP_CLICK: "popup.click",
} as const;

export const SITE_POPUP_EVENT_PROPERTIES = {
	location: "wordpress_plugin",
	form_type: "popup",
} as const;

export const POPUP_UPGRADE_EVENT_PROPERTIES = {
	popup_name: "reach_popup_upgrade",
	creation_location: "wordpress_plugin",
} as const;

export type AmplitudeEvent =
	(typeof AMPLITUDE_EVENT)[keyof typeof AMPLITUDE_EVENT];
