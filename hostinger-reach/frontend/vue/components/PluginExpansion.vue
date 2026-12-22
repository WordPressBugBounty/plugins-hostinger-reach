<script setup lang="ts">
import { computed } from 'vue';

import FormItem from '@/components/FormItem.vue';
import PopupItem from '@/components/PopupItem.vue';
import type { AddedPopup, Form, Integration } from '@/types/models';
import { toKebabCase } from '@/utils/caseConversion';
import { translate } from '@/utils/translate';

interface Props {
	integration: Integration;
	forms: Form[];
	popups?: AddedPopup[];
}

const { integration, forms, popups = [] } = defineProps<Props>();

const emit = defineEmits<{
	toggleFormStatus: [form: Form, status: boolean];
	viewForm: [form: Form];
	editForm: [form: Form];
}>();

const rowCount = computed(() => forms.length + popups.length);
</script>

<template>
	<div :id="`plugin-expansion-${toKebabCase(integration.id)}`" class="plugin-expansion-content">
		<div v-if="rowCount > 0" class="plugin-expansion-content__forms-list">
			<FormItem
				v-for="(form, index) in forms"
				:key="form.formId"
				:integration="integration"
				:form="form"
				:class="{
					'plugin-expansion-content__form-item--with-top-spacing': rowCount > 1 && index !== 0,
					'plugin-expansion-content__form-item--with-bottom-spacing': rowCount > 1 && index !== rowCount - 1
				}"
				@toggle-status="(form, status) => emit('toggleFormStatus', form, status)"
				@view-form="(form) => emit('viewForm', form)"
				@edit-form="(form) => emit('editForm', form)"
			/>
			<PopupItem
				v-for="(popup, index) in popups"
				:key="popup.uuid"
				:popup="popup"
				:class="{
					'plugin-expansion-content__form-item--with-top-spacing': rowCount > 1 && forms.length + index !== 0,
					'plugin-expansion-content__form-item--with-bottom-spacing':
						rowCount > 1 && forms.length + index !== rowCount - 1
				}"
			/>
		</div>
		<div v-else class="plugin-expansion-content__no-forms">
			<span class="plugin-expansion-content__no-forms-text">
				{{ translate('hostinger_reach_plugin_expansion_no_forms') }}
			</span>
		</div>
	</div>
</template>

<style scoped lang="scss">
.plugin-expansion-content {
	border-radius: 12px;
	padding: 16px;
	display: flex;
	flex-direction: column;
	gap: 4px;
	box-sizing: border-box;

	&__coming-soon-notice {
		background: var(--neutral--100);
		padding: 8px 16px;
		gap: 10px;
		border-radius: 12px;
		font-size: 14px;
		color: #1d1e20;
		display: flex;
		flex-direction: row;
		align-items: center;
		justify-content: space-evenly;
		margin-bottom: 20px;
	}

	&__forms-list {
		display: flex;
		flex-direction: column;
		gap: 4px;
	}

	&__form-item--with-top-spacing {
		padding-top: 16px;
	}

	&__form-item--with-bottom-spacing {
		padding-bottom: 16px;
	}

	&__no-forms {
		display: flex;
		justify-content: center;
		align-items: center;
	}

	&__no-forms-text {
		font-size: 14px;
		color: var(--neutral--500);
		text-align: center;
	}
}
</style>
