import { InspectorControls, useSettings } from '@wordpress/block-editor';
import {
	BorderBoxControl,
	BoxControl,
	RangeControl,
	ToolsPanel,
	ToolsPanelItem,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

const SIDES = [ 'top', 'right', 'bottom', 'left' ];

const cap = ( word ) => word[ 0 ].toUpperCase() + word.slice( 1 );

/**
 * React style object for the Box settings. Mirrors wpgh_box_style() in
 * includes/helpers.php, which builds the same rules on the front end.
 *
 * @param {Object} box The block's box attribute.
 * @return {Object} Style object.
 */
export function boxStyle( box = {} ) {
	const style = {};

	[ 'margin', 'padding' ].forEach( ( prop ) => {
		SIDES.forEach( ( side ) => {
			if ( box[ prop ]?.[ side ] ) {
				style[ prop + cap( side ) ] = box[ prop ][ side ];
			}
		} );
	} );

	// The border control stores either one border for all sides or one per side.
	const border = box.border || {};
	SIDES.forEach( ( side ) => {
		const edge = border[ side ] || border;
		const key = 'border' + cap( side );
		let borderStyle = edge.style;
		if ( edge.width ) {
			style[ key + 'Width' ] = edge.width;
			// A width with no style would draw nothing.
			borderStyle = borderStyle || 'solid';
		}
		if ( borderStyle ) {
			style[ key + 'Style' ] = borderStyle;
		}
		if ( edge.color ) {
			style[ key + 'Color' ] = edge.color;
		}
	} );

	if ( box.radius ) {
		style.borderRadius = box.radius;
	}

	return style;
}

/**
 * Margin, padding, border and corner radius, in the block's Styles tab.
 * Themes without theme.json support (most classic themes) hide WordPress's
 * own spacing and border controls, so the blocks bring their own.
 *
 * @param {Object}                  props
 * @param {Object}                  props.box           The block's box attribute.
 * @param {(attrs: Object) => void} props.setAttributes Block attribute setter.
 */
export function BoxPanel( { box = {}, setAttributes } ) {
	const [ palette ] = useSettings( 'color.palette' );
	const set = ( key, value ) => {
		const next = { ...box, [ key ]: value };
		if ( value === undefined ) {
			delete next[ key ];
		}
		setAttributes( { box: next } );
	};

	return (
		<InspectorControls group="styles">
			<ToolsPanel
				label={ __( 'Box', 'wpgh-blocks' ) }
				resetAll={ () => setAttributes( { box: {} } ) }
			>
				<ToolsPanelItem
					label={ __( 'Border', 'wpgh-blocks' ) }
					hasValue={ () => !! box.border }
					onDeselect={ () => set( 'border', undefined ) }
					isShownByDefault
				>
					<BorderBoxControl
						__next40pxDefaultSize
						label={ __( 'Border', 'wpgh-blocks' ) }
						value={ box.border }
						colors={ palette || [] }
						enableAlpha
						onChange={ ( value ) => set( 'border', value ) }
					/>
				</ToolsPanelItem>
				<ToolsPanelItem
					label={ __( 'Radius', 'wpgh-blocks' ) }
					hasValue={ () => !! box.radius }
					onDeselect={ () => set( 'radius', undefined ) }
					isShownByDefault
				>
					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Corner radius (px)', 'wpgh-blocks' ) }
						min={ 0 }
						max={ 40 }
						allowReset
						value={
							box.radius ? parseInt( box.radius, 10 ) : undefined
						}
						onChange={ ( value ) =>
							set(
								'radius',
								value === undefined ? undefined : value + 'px'
							)
						}
					/>
				</ToolsPanelItem>
				<ToolsPanelItem
					label={ __( 'Padding', 'wpgh-blocks' ) }
					hasValue={ () => !! box.padding }
					onDeselect={ () => set( 'padding', undefined ) }
					isShownByDefault
				>
					<BoxControl
						__next40pxDefaultSize
						label={ __( 'Padding', 'wpgh-blocks' ) }
						values={ box.padding }
						onChange={ ( value ) => set( 'padding', value ) }
					/>
				</ToolsPanelItem>
				<ToolsPanelItem
					label={ __( 'Margin', 'wpgh-blocks' ) }
					hasValue={ () => !! box.margin }
					onDeselect={ () => set( 'margin', undefined ) }
					isShownByDefault
				>
					<BoxControl
						__next40pxDefaultSize
						label={ __( 'Margin', 'wpgh-blocks' ) }
						values={ box.margin }
						inputProps={ { min: -999 } }
						onChange={ ( value ) => set( 'margin', value ) }
					/>
				</ToolsPanelItem>
			</ToolsPanel>
		</InspectorControls>
	);
}
