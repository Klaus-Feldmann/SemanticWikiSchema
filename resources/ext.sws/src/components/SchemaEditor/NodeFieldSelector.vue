<template>
	<CdxField
		:optional="true"
		:status="invalidSelection ? 'error' : 'default'"
		:messages="messages"
		class="ext-sws-schema-node-field"
	>
		<template #label>{{ $i18n( 'sws-schema-node-name' ).text() }}</template>
		<CdxSelect
			:selected="schema.getNodeField() ?? 0"
			:menu-items="items"
			@update:selected="onSelected"
		/>
	</CdxField>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { CdxField, CdxSelect, type MenuItemData } from '@wikimedia/codex';
import { isNodeFieldEligible, isNodeFieldTypeEligible } from '@/domain/nodeFieldEligibility';
import type { Schema } from '@/domain/Schema';

const props = defineProps<{ schema: Schema }>();
const emit = defineEmits<{ 'update:selected': [ key: string | null ] }>();

const invalidSelection = computed( () => {
	const key = props.schema.getNodeField();
	return key !== null && !isNodeFieldEligible( props.schema, key );
} );
const messages = computed( () => invalidSelection.value ? { error: mw.msg( 'sws-schema-node-field-invalid' ) } : {} );

const items = computed<MenuItemData[]>( () => {
	const options: MenuItemData[] = [ { value: 0, label: mw.msg( 'sws-schema-node-none' ) } ];
	const key = props.schema.getNodeField();
	// Preserve a previously stored invalid selection visibly until the author clears or replaces it.
	if ( invalidSelection.value && key !== null ) {
		options.push( { value: key, label: key, disabled: true } );
	}
	for ( const property of props.schema.getPropertyDefinitions() ) {
		if ( isNodeFieldTypeEligible( property.type ) ) {
			options.push( { value: property.name.toString(), label: property.name.toString() } );
		}
	}
	return options;
} );

function onSelected( key: string | number | null ): void {
	if ( typeof key === 'string' ) {
		if ( isNodeFieldEligible( props.schema, key ) ) {
			emit( 'update:selected', key );
		}
	} else if ( key === 0 ) {
		emit( 'update:selected', null );
	}
}
</script>
