<template>
	<div class="ext-sws-overview">
		<div
			v-if="canCreateSubjectPage"
			class="ext-sws-overview__actions"
		>
			<CdxButton
				action="progressive"
				weight="primary"
				@click="subjectStore.openSubjectCreator()"
			>
				<CdxIcon :icon="cdxIconAdd" />
				{{ $i18n( 'sws-createsubject-button' ).text() }}
			</CdxButton>
		</div>

		<CdxMessage
			v-if="showsFirstSteps"
			class="ext-sws-overview__first-steps"
		>
			{{ $i18n( 'sws-overview-first-steps' ).text() }}
		</CdxMessage>

		<div class="ext-sws-overview__pages">
			<CdxCard
				v-for="link in pageLinks"
				:key="link.page"
				:url="'url' in link ? link.url : pageUrl( link.page )"
				:icon="link.icon"
				:class="{ 'ext-sws-overview__mirrored-icon': 'mirrorIcon' in link && link.mirrorIcon }"
			>
				<template #title>
					{{ $i18n( link.label ).text() }}
					<CdxIcon :icon="cdxIconNext" size="small" />
				</template>
				<template #description>
					{{ $i18n( link.description ).text() }}
				</template>
			</CdxCard>
		</div>

		<RecentSubjectsTable v-if="showsRecentSubjects" />

		<SubjectCreatorDialog
			v-if="canCreateSubjectPage"
			v-model:open="subjectStore.subjectCreatorOpen"
			:host-page="null"
		/>
	</div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { CdxButton, CdxCard, CdxIcon, CdxMessage } from '@wikimedia/codex';
import {
	cdxIconAdd,
	cdxIconDatabase,
	cdxIconGlobe,
	cdxIconLayout,
	cdxIconListBullet,
	cdxIconNext,
	cdxIconSettings,
	cdxIconTable
} from '@wikimedia/codex-icons';
import SubjectCreatorDialog from '@/components/SubjectCreator/SubjectCreatorDialog.vue';
import RecentSubjectsTable from '@/components/SubjectsTable/RecentSubjectsTable.vue';
import { useSubjectPermissions } from '@/composables/useSubjectPermissions.ts';
import { useSubjectStore } from '@/stores/SubjectStore.ts';

const PAGE_LINKS = [
	{
		page: 'Special:Entities',
		label: 'sws-special-subjects',
		description: 'sws-overview-subjects-description',
		icon: cdxIconListBullet
	},
	{
		page: 'Special:Schemas',
		label: 'sws-special-schemas',
		description: 'sws-overview-schemas-description',
		icon: cdxIconTable
	},
	{
		page: 'Special:SWSClassification',
		label: 'sws-classifications-title',
		description: 'sws-overview-classification-description',
		icon: cdxIconListBullet,
		mirrorIcon: true
	},
	{
		page: 'Special:Layouts',
		label: 'sws-special-layouts',
		description: 'sws-overview-layouts-description',
		icon: cdxIconLayout
	},
	{
		page: 'Special:Mappings',
		label: 'sws-special-mappings',
		description: 'sws-overview-mappings-description',
		icon: cdxIconGlobe
	}
];

const GRAPH_EXPLORER_LINK = {
	page: 'graph-explorer',
	label: 'sws-graph-explorer-title',
	description: 'sws-overview-graph-explorer-description',
	icon: [
		'<path d="M4 4l12 12M4 16 16 4" stroke="currentColor" stroke-width="1.5"/>',
		'<circle cx="10" cy="10" r="2.75"/>',
		'<circle cx="4" cy="4" r="2.1"/><circle cx="16" cy="4" r="2.1"/>',
		'<circle cx="4" cy="16" r="2.1"/><circle cx="16" cy="16" r="2.1"/>'
	].join( '' )
};

const GRAPH_STORES_LINK = {
	page: 'Special:GraphStores',
	label: 'sws-special-graphstores',
	description: 'sws-overview-graph-stores-description',
	icon: cdxIconDatabase
};

const CONFIGURATION_LINK = {
	page: 'MediaWiki:SWS',
	label: 'sws-overview-configuration',
	description: 'sws-overview-configuration-description',
	icon: cdxIconSettings
};

const props = defineProps<{
	canManageGraphStores: boolean;
	canEditConfiguration: boolean;
	wikiHasSubjects: boolean;
	graphExplorerUrl: string;
}>();

const subjectStore = useSubjectStore();
const { canCreateSubjectPage, checkCreateSubjectPagePermission } = useSubjectPermissions();

const permissionKnown = ref( false );

// The note points at the create button, so only those offered the button get it.
const showsFirstSteps = computed( () => !props.wikiHasSubjects && canCreateSubjectPage.value );

// On a wiki without Subjects the table waits for the permission check, so it never loads for a user who gets the note.
const showsRecentSubjects = computed(
	() => props.wikiHasSubjects || ( permissionKnown.value && !showsFirstSteps.value )
);

const pageLinks = computed( () => [
	...PAGE_LINKS,
	...( props.graphExplorerUrl ? [ { ...GRAPH_EXPLORER_LINK, url: props.graphExplorerUrl } ] : [] ),
	...( props.canManageGraphStores ? [ GRAPH_STORES_LINK ] : [] ),
	...( props.canEditConfiguration ? [ CONFIGURATION_LINK ] : [] )
] );

function pageUrl( page: string ): string {
	return mw.util.getUrl( page );
}

onMounted( async () => {
	await checkCreateSubjectPagePermission();
	permissionKnown.value = true;
} );
</script>

<style lang="less">
@import ( reference ) '@wikimedia/codex-design-tokens/theme-wikimedia-ui.less';

.ext-sws-overview {
	max-width: 64rem;

	// A block of its own: Codex sets the button's margin to zero after this stylesheet loads.
	&__actions {
		margin-bottom: @spacing-150;
	}

	&__first-steps {
		margin-bottom: @spacing-150;
	}

	&__mirrored-icon .cdx-card__icon {
		transform: scaleX( -1 );
	}

	&__pages {
		display: grid;
		grid-template-columns: repeat( 2, 1fr );
		gap: @spacing-100;
		margin-bottom: @spacing-150;

		@media ( max-width: @max-width-breakpoint-mobile ) {
			grid-template-columns: 1fr;
		}
	}
}
</style>
