export const STORE_SYNC_STATUSES = {
	NOT_SYNCED: "not_synced",
	SYNCING: "syncing",
	SYNCED: "synced",
} as const;

export type StoreSyncStatus =
	(typeof STORE_SYNC_STATUSES)[keyof typeof STORE_SYNC_STATUSES];

export interface StoreSyncState {
	status: StoreSyncStatus;
	completedAt: string | null;
}
