import {
	InspectorControls,
	PanelColorSettings,
	useSettings,
} from '@wordpress/block-editor';
import {
	BorderControl as StableBorderControl,
	PanelBody,
	RangeControl,
	SelectControl,
	// Stable name only exists in newer WordPress; fall back for older sites.
	// eslint-disable-next-line @wordpress/no-unsafe-wp-apis
	__experimentalBorderControl as ExperimentalBorderControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import Preview, { hasUsername } from '../shared/preview';
import { CheckboxGroup, Toggles, UsernameControl } from '../shared/controls';
import metadata from './block.json';

const BorderControl = StableBorderControl || ExperimentalBorderControl;

const STATS = [
	[ 'total', __( 'Total contributions', 'wpgh-blocks' ) ],
	[ 'current', __( 'Current streak', 'wpgh-blocks' ) ],
	[ 'longest', __( 'Longest streak', 'wpgh-blocks' ) ],
	[ 'best', __( 'Best day', 'wpgh-blocks' ) ],
	[ 'average', __( 'Daily average', 'wpgh-blocks' ) ],
	[ 'active', __( 'Active days', 'wpgh-blocks' ) ],
];

export default function Edit( { attributes, setAttributes } ) {
	const {
		username,
		stats,
		tileBackground,
		tileValueColor,
		tileLabelColor,
		tileBorder,
		tileRadius,
		tilePadding,
		tileGap,
		tileAlign,
	} = attributes;
	const [ palette ] = useSettings( 'color.palette' );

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
					<p className="components-base-control__help">
						{ __(
							'Tiles sit in one row when there’s room, and two per row in narrow spaces such as sidebars.',
							'wpgh-blocks'
						) }
					</p>
				</PanelBody>
				<PanelColorSettings
					title={ __( 'Tile colors', 'wpgh-blocks' ) }
					enableAlpha
					colorSettings={ [
						{
							label: __( 'Tile background', 'wpgh-blocks' ),
							value: tileBackground,
							onChange: ( value ) =>
								setAttributes( {
									tileBackground: value || '',
								} ),
						},
						{
							label: __( 'Numbers', 'wpgh-blocks' ),
							value: tileValueColor,
							onChange: ( value ) =>
								setAttributes( {
									tileValueColor: value || '',
								} ),
						},
						{
							label: __( 'Labels', 'wpgh-blocks' ),
							value: tileLabelColor,
							onChange: ( value ) =>
								setAttributes( {
									tileLabelColor: value || '',
								} ),
						},
					] }
				/>
				<PanelBody title={ __( 'Tiles', 'wpgh-blocks' ) }>
					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __(
							'Space between tiles (px)',
							'wpgh-blocks'
						) }
						min={ 0 }
						max={ 64 }
						value={ tileGap }
						onChange={ ( value ) =>
							setAttributes( { tileGap: value ?? 12 } )
						}
					/>
					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __(
							'Padding inside tiles (px)',
							'wpgh-blocks'
						) }
						min={ 0 }
						max={ 64 }
						value={ tilePadding }
						onChange={ ( value ) =>
							setAttributes( { tilePadding: value ?? 16 } )
						}
					/>
					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Corner radius (px)', 'wpgh-blocks' ) }
						min={ 0 }
						max={ 40 }
						value={ tileRadius }
						onChange={ ( value ) =>
							setAttributes( { tileRadius: value ?? 8 } )
						}
					/>
					<div className="wpgh-field">
						<BorderControl
							__next40pxDefaultSize
							label={ __( 'Tile border', 'wpgh-blocks' ) }
							value={ tileBorder }
							colors={ palette || [] }
							enableAlpha
							onChange={ ( value ) =>
								setAttributes( { tileBorder: value || {} } )
							}
						/>
					</div>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Text alignment', 'wpgh-blocks' ) }
						value={ tileAlign }
						options={ [
							{
								value: 'center',
								label: __( 'Center', 'wpgh-blocks' ),
							},
							{
								value: 'left',
								label: __( 'Left', 'wpgh-blocks' ),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { tileAlign: value } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<Preview
				name={ metadata.name }
				attributes={ attributes }
				setAttributes={ setAttributes }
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
