<script setup lang="ts">
import { ref } from 'vue';

import type { FAQItem } from '@/data/faq';
import { sanitizeHtml } from '@/utils/sanitizeHtml';
import { translate } from '@/utils/translate';

interface Props {
	faqData: FAQItem[];
	isCard?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
	isCard: false
});

const expandedFAQ = ref<string | null>(null);

const toggleFAQ = (id: string) => {
	expandedFAQ.value = expandedFAQ.value === id ? null : id;
};

const getIconName = (id: string): string => {
	const isExpanded = expandedFAQ.value === id;

	if (props.isCard) {
		return isExpanded ? 'ic-line-24' : 'ic-plus-24';
	}

	return isExpanded ? 'ic-chevron-up-24' : 'ic-chevron-down-24';
};
</script>

<template>
	<section class="faq" :class="{ 'faq--card': props.isCard }" aria-labelledby="faq-heading">
		<div class="faq__container">
			<div class="faq__list">
				<HText
					id="faq-heading"
					as="h2"
					variant="heading-2"
					:color="props.isCard ? 'h-fg-neutral-default' : undefined"
					class="faq__section-title"
				>
					{{ translate('hostinger_reach_faq_title') }}
				</HText>
				<div
					v-for="faq in props.faqData"
					:key="faq.id"
					class="faq__item"
					:class="{
						'faq__item--expanded': expandedFAQ === faq.id,
						'h-mb-8': !props.isCard
					}"
				>
					<button
						:id="`faq-question-${faq.id}`"
						class="faq__question"
						:aria-expanded="expandedFAQ === faq.id"
						:aria-controls="`faq-answer-${faq.id}`"
						@click="toggleFAQ(faq.id)"
					>
						<span class="faq__question-text">{{ faq.question }}</span>
						<span class="faq__toggle">
							<HIcon
								:name="getIconName(faq.id)"
								:dimensions="props.isCard ? '16px' : undefined"
								class="faq__icon"
								aria-hidden="true"
							/>
						</span>
					</button>
					<div
						v-show="expandedFAQ === faq.id"
						:id="`faq-answer-${faq.id}`"
						class="faq__answer"
						:aria-labelledby="`faq-question-${faq.id}`"
						role="region"
					>
						<div v-html="sanitizeHtml(faq.answer)"></div>
					</div>
				</div>
			</div>
		</div>
	</section>
</template>

<style scoped lang="scss">
.faq {
	width: 100%;

	@media (max-width: 768px) {
		padding: 32px 16px;
	}

	@media (max-width: 480px) {
		padding: 24px 12px;
	}

	&__section-title.h-typography {
		margin-bottom: 16px;
	}

	&__container {
		max-width: 100%;
		margin: 0 auto;
	}

	&__list {
		display: flex;
		flex-direction: column;
		gap: 8px;

		@media (max-width: 480px) {
			gap: 6px;
		}
	}

	&__item {
		background: var(--neutral--0);
		border-radius: 16px;
		border: 1px solid var(--neutral--200);
		overflow: hidden;
		transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);

		@media (max-width: 768px) {
			border-radius: 12px;
		}

		@media (max-width: 480px) {
			border-radius: 8px;
		}

		&--expanded {
			border-color: var(--neutral--200);
			box-shadow: 0 4px 12px rgba(103, 58, 183, 0.1);

			@media (max-width: 768px) {
				box-shadow: 0 2px 8px rgba(103, 58, 183, 0.1);
			}

			@media (max-width: 480px) {
				box-shadow: 0 1px 6px rgba(103, 58, 183, 0.1);
			}
		}
	}

	&__question {
		width: 100%;
		display: flex;
		align-items: center;
		justify-content: space-between;
		padding: 24px;
		background: none;
		border: none;
		text-align: left;
		cursor: pointer;
		transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
		border-bottom: 1px solid var(--neutral--200);

		@media (max-width: 768px) {
			padding: 16px 20px;
		}

		@media (max-width: 480px) {
			padding: 12px 16px;
		}
	}

	&__question-text {
		font-size: 16px;
		font-weight: 600;
		color: var(--neutral--600);
		line-height: 1.4;
		flex: 1;
		margin-right: 16px;

		@media (max-width: 768px) {
			font-size: 15px;
			margin-right: 12px;
		}

		@media (max-width: 480px) {
			font-size: 14px;
			margin-right: 10px;
		}
	}

	&__icon {
		color: var(--neutral--400);
		transition: color 0.3s cubic-bezier(0.4, 0, 0.2, 1);
		flex-shrink: 0;

		@media (max-width: 480px) {
			width: 20px;
			height: 20px;
		}

		.faq__item--expanded & {
			color: var(--neutral--200);
		}
	}

	&__answer {
		padding: 24px;
		animation: fadeIn 0.3s ease-in-out;

		@media (max-width: 768px) {
			padding: 0 20px 20px;
		}

		@media (max-width: 480px) {
			padding: 0 16px 16px;
		}

		p {
			font-size: 15px;
			line-height: 1.6;
			color: var(--neutral--500);
			margin: 0;

			@media (max-width: 768px) {
				font-size: 14px;
			}

			@media (max-width: 480px) {
				font-size: 13px;
			}
		}
	}
}

.faq--card {
	font-family: 'DM Sans', Roboto, sans-serif;

	.faq__container {
		overflow: hidden;
		background: var(--h-bg-neutral-default);
		border: 1px solid var(--h-stroke-default);
		border-radius: var(--h-border-radius-xl);
	}

	.faq__list {
		gap: 0;
		padding-bottom: var(--h-spacing-2xs);
	}

	.faq__section-title.h-typography {
		margin: 0 0 var(--h-spacing-2xs);
		padding: var(--h-spacing-md-alt) var(--h-spacing-md-alt) var(--h-spacing-sm);
		font-weight: 500;
		border-bottom: 1px solid var(--h-stroke-default);
	}

	.faq__item {
		margin: 0 var(--h-spacing-md-alt);
		overflow: visible;
		background: none;
		border: 0;
		border-radius: 0;
		box-shadow: none;

		& + .faq__item {
			border-top: 1px solid var(--h-stroke-default);
		}
	}

	.faq__question {
		gap: var(--h-spacing-md);
		padding: var(--h-spacing-sm) 0;
		font-family: inherit;
		border-bottom: 0;

		&:hover .faq__toggle {
			background: var(--h-bg-neutral-surface);
		}

		&:focus-visible {
			border-radius: var(--h-border-radius-xs);
			outline: 2px solid var(--h-stroke-brand);
			outline-offset: 2px;
		}
	}

	.faq__question-text {
		margin: 0;
		font-size: 16px;
		font-weight: 500;
		line-height: 24px;
		color: var(--h-fg-neutral-default);
	}

	.faq__toggle {
		display: flex;
		flex-shrink: 0;
		padding: var(--h-spacing-3xs);
		color: var(--h-fg-neutral-default);
		border-radius: var(--h-border-radius-xs);
		transition: background-color 150ms ease;
	}

	.faq__item--expanded .faq__toggle {
		background: var(--h-bg-neutral-hover);
	}

	.faq__answer {
		padding: 0 0 var(--h-spacing-sm);
		animation: none;

		:deep(p),
		:deep(div) {
			font-size: 16px;
			line-height: 24px;
			color: var(--h-fg-neutral-secondary);
		}
	}

	@media (max-width: 768px) {
		padding: 0;
	}
}

:deep(.h-card__header) {
	border-bottom: none;
	padding-top: 24px;
	padding-bottom: 0px;

	@media (max-width: 768px) {
		padding-top: 20px;
	}

	@media (max-width: 480px) {
		padding-top: 16px;
	}
}

@keyframes fadeIn {
	from {
		opacity: 0;
		transform: translateY(-10px);
	}
	to {
		opacity: 1;
		transform: translateY(0);
	}
}
</style>
