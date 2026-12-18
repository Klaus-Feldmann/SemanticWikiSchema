import { mount } from '@vue/test-utils';
import { CdxSelect, CdxField } from '@wikimedia/codex';
import { beforeEach, describe, expect, it } from 'vitest';
import NodeFieldSelector from '@/components/SchemaEditor/NodeFieldSelector.vue';
import { newTextProperty } from '@/domain/propertyTypes/Text';
import { PropertyDefinitionList } from '@/domain/PropertyDefinitionList';
import { newSchema } from '@/TestHelpers';
import { createI18nMock, setupMwMock } from '../../VueTestHelpers';

const types = [ 'text', 'number', 'boolean', 'date', 'dateTime', 'historicalDate', 'monolingualText', 'page', 'url', 'select', 'wikitext', 'wikitextValue', 'image', 'relation' ];
const excluded = [ 'wikitext', 'wikitextValue', 'image', 'relation' ];
const schema = newSchema( { properties: new PropertyDefinitionList( types.map(
	type => ( { ...newTextProperty( { name: type } ), type } )
) ) } );

describe( 'NodeFieldSelector', () => {
	beforeEach( () => setupMwMock( { functions: [ 'msg', 'message' ] } ) );

	function render( key: string | null = null ) {
		return mount( NodeFieldSelector, { props: { schema: schema.withNodeField( key ) },
			global: { mocks: { $i18n: createI18nMock() } } } );
	}

	it( 'offers only eligible field types and the clearing option', async () => {
		const wrapper = render();
		const select = wrapper.getComponent( CdxSelect );
		expect( select.props( 'menuItems' ).map( item => item.value ) ).toEqual(
			[ 0, ...types.filter( type => !excluded.includes( type ) ) ]
		);
		for ( const type of excluded ) {
			await select.vm.$emit( 'update:selected', type );
		}
		expect( wrapper.emitted( 'update:selected' ) ).toBeUndefined();
		await select.vm.$emit( 'update:selected', 'text' );
		await select.vm.$emit( 'update:selected', 0 );
		expect( wrapper.emitted( 'update:selected' ) ).toEqual( [ [ 'text' ], [ null ] ] );
		wrapper.unmount();
	} );

	it( 'shows a stored invalid field as disabled and allows explicit correction', async () => {
		const wrapper = render( 'wikitext' );
		const select = wrapper.getComponent( CdxSelect );
		expect( select.props( 'selected' ) ).toBe( 'wikitext' );
		expect( select.props( 'menuItems' ).find( item => item.value === 'wikitext' )?.disabled ).toBe( true );
		expect( wrapper.getComponent( CdxField ).props( 'status' ) ).toBe( 'error' );
		await select.vm.$emit( 'update:selected', 0 );
		expect( wrapper.emitted( 'update:selected' ) ).toEqual( [ [ null ] ] );
		wrapper.unmount();
	} );
} );
