<script setup lang="ts">
interface Props {
	title: string;
	description: string;
	image?: string;
	isCompact?: boolean;
	imagePosition?: string;
}

defineProps<Props>();
</script>

<template>
	<div class="feature-card">
		<div class="feature-card__visual" :class="{ 'feature-card__visual--compact': isCompact }">
			<slot>
				<img
					v-if="image"
					:src="image"
					alt=""
					loading="lazy"
					decoding="async"
					class="feature-card__image"
					:style="imagePosition ? { objectPosition: imagePosition } : undefined"
				/>
			</slot>
		</div>
		<div class="feature-card__text">
			<HText as="h3" variant="body-1-medium" color="h-fg-neutral-default" class="feature-card__title">
				{{ title }}
			</HText>
			<HText as="p" variant="body-2" color="h-fg-neutral-secondary" class="feature-card__description">
				{{ description }}
			</HText>
		</div>
	</div>
</template>

<style scoped lang="scss">
.feature-card {
	display: flex;
	flex-direction: column;
	gap: var(--h-spacing-md-alt);
	min-width: 0;
	padding: var(--h-spacing-2xs);
	background: var(--h-bg-neutral-default);
	border: 1px solid var(--h-stroke-default);
	border-radius: var(--h-border-radius-xl);

	&__visual {
		position: relative;
		width: 100%;
		aspect-ratio: 492 / 224;
		overflow: hidden;
		border-radius: var(--h-border-radius-lg);
		background: var(--h-color-primary-50);

		&--compact {
			aspect-ratio: 7 / 5;
		}
	}

	&__image {
		display: block;
		width: 100%;
		height: 100%;
		object-fit: cover;
	}

	&__text {
		display: flex;
		flex-direction: column;
		gap: var(--h-spacing-3xs);
		padding: 0 var(--h-spacing-2xs) var(--h-spacing-2xs);
	}

	&__title {
		margin: 0;
	}

	&__description {
		margin: 0;
	}
}
</style>
