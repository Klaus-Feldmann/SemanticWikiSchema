<template>
	<a
		v-if="title"
		:href="mw.util.getUrl( title )"
		@click.stop
	>{{ $i18n( 'sws-schema-table-link' ).text() }}</a>
</template>

<script setup lang="ts">
defineProps<{ title?: string | null }>();
const mw = globalThis.mw;
</script>
