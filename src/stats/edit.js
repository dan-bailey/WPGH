import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody, SelectControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import Preview, { hasUsername } from '../shared/preview';
import { CheckboxGroup, Toggles, UsernameControl } from '../shared/controls';
import metadata from './block.json';

const STATS = [
	[ 'total', __( 'Total contributions', 'wpgh-blocks' ) ],
	[ 'current', __( 'Current streak', 'wpgh-blocks' ) ],
	[ 'longest', __( 'Longest streak', 'wpgh-blocks' ) ],
	[ 'best', __( 'Best day', 'wpgh-blocks' ) ],
	[ 'average', __( 'Daily average', 'wpgh-blocks' ) ],
	[ 'active', __( 'Active days', 'wpgh-blocks' ) ],
];

export default function Edit( { attributes, setAttributes } ) {
	const { username, stats, layout } = attributes;

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Settings', 'wpgh-blocks' ) }>
					<UsernameControl
						value={ username }
						onChange={ ( value ) =>
							setAttributes( { username: value } )
						}
					/>
					<CheckboxGroup
						label={ __( 'Stats to show', 'wpgh-blocks' ) }
						value={ stats }
						options={ STATS }
						onChange={ ( value ) =>
							setAttributes( { stats: value } )
						}
					/>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Layout', 'wpgh-blocks' ) }
						value={ layout }
						options={ [
							{
								value: 'row',
								label: __( 'Tiles', 'wpgh-blocks' ),
							},
							{
								value: 'list',
								label: __( 'List', 'wpgh-blocks' ),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { layout: value } )
						}
					/>
					<Toggles
						attributes={ attributes }
						setAttributes={ setAttributes }
						items={ [
							[
								'showLabels',
								__( 'Show labels', 'wpgh-blocks' ),
							],
						] }
					/>
				</PanelBody>
			</InspectorControls>
			<Preview
				name={ metadata.name }
				attributes={ attributes }
				icon={ metadata.icon }
				label={ metadata.title }
				ready={ hasUsername( username ) && stats.length > 0 }
				hint={ __(
					'Enter a GitHub username and choose at least one stat.',
					'wpgh-blocks'
				) }
			/>
		</>
	);
}
