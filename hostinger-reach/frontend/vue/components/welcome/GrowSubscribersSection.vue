<script setup lang="ts">
import FeatureCard from '@/components/welcome/FeatureCard.vue';
import PluginConnectionsVisual from '@/components/welcome/visuals/PluginConnectionsVisual.vue';
import ReachFormsVisual from '@/components/welcome/visuals/ReachFormsVisual.vue';
import { translate } from '@/utils/translate';
</script>

<template>
	<section class="welcome-section" aria-labelledby="grow-subscribers-heading">
		<HText
			id="grow-subscribers-heading"
			as="h2"
			variant="heading-2"
			color="h-fg-neutral-default"
			class="welcome-section__title"
		>
			{{ translate('hostinger_reach_welcome_grow_title') }}
		</HText>
		<div class="welcome-section__grid welcome-section__grid--two">
			<FeatureCard
				:title="translate('hostinger_reach_welcome_grow_forms_title')"
				:description="translate('hostinger_reach_welcome_grow_forms_description')"
				data-qa="grow-card-forms"
			>
				<ReachFormsVisual />
			</FeatureCard>
			<FeatureCard
				:title="translate('hostinger_reach_welcome_grow_plugins_title')"
				:description="translate('hostinger_reach_welcome_grow_plugins_description')"
				data-qa="grow-card-plugins"
			>
				<PluginConnectionsVisual />
			</FeatureCard>
		</div>
	</section>
</template>

<style scoped lang="scss">
@use './welcome-section';
</style>
