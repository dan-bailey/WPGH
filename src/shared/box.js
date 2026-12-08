import { InspectorControls, useSettings } from '@wordpress/block-editor';
import {
	BorderBoxControl as StableBorderBoxControl,
	BoxControl as StableBoxControl,
	PanelBody,
	RangeControl,
	// Stable names only exist in newer WordPress; fall back for older sites.
	/* eslint-disable @wordpress/no-unsafe-wp-apis */
	__experimentalBorderBoxControl as ExperimentalBorderBoxControl,
	__experimentalBoxControl as ExperimentalBoxControl,
	/* eslint-enable @wordpress/no-unsafe-wp-apis */
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

const BoxControl = StableBoxControl || ExperimentalBoxControl;
const BorderBoxControl = StableBorderBoxControl || ExperimentalBorderBoxControl;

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
 * Border, corner radius, padding and margin, in the block's Settings tab.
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
		<InspectorControls>
			<PanelBody title={ __( 'Border & spacing', 'wpgh-blocks' ) }>
				<div className="wpgh-field">
					<BorderBoxControl
						__next40pxDefaultSize
						label={ __( 'Border', 'wpgh-blocks' ) }
						value={ box.border }
						colors={ palette || [] }
						enableAlpha
						onChange={ ( value ) => set( 'border', value ) }
					/>
				</div>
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
				<div className="wpgh-field">
					<BoxControl
						__next40pxDefaultSize
						label={ __( 'Padding', 'wpgh-blocks' ) }
						values={ box.padding }
						allowReset
						onChange={ ( value ) => set( 'padding', value ) }
					/>
				</div>
				<div className="wpgh-field">
					<BoxControl
						__next40pxDefaultSize
						label={ __( 'Margin', 'wpgh-blocks' ) }
						values={ box.margin }
						allowReset
						onChange={ ( value ) => set( 'margin', value ) }
					/>
				</div>
			</PanelBody>
		</InspectorControls>
	);
}
