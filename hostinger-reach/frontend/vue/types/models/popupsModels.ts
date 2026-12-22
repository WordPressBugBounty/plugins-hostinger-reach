export type PopupVariant = "classic" | "wheel" | "scratch";

export interface BuilderPopup {
	uuid: string;
	name: string;
	type: string;
	status: string;
	variant: PopupVariant;
	websites: string[];
}

export interface BuilderPopupsResponse {
	resources: BuilderPopup[];
}

export interface PopupFeature {
	feature: string;
	available: boolean;
	locked: boolean;
}

export interface AddedPopup {
	uuid: string;
	name: string;
	variant: PopupVariant;
	profileUuid: string;
}
