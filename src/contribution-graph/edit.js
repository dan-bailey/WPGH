import { InspectorControls } from '@wordpress/block-editor';
import {
	BaseControl,
	ColorPalette,
	DatePicker,
	Dropdown,
	Button,
	PanelBody,
	RangeControl,
	SelectControl,
	ToggleControl,
} from '@wordpress/components';
import { dateI18n } from '@wordpress/date';
import { __, sprintf } from '@wordpress/i18n';
import Preview, { hasUsername } from '../shared/preview';
import { UsernameControl } from '../shared/controls';
import palettes from '../../includes/palettes.json';
import metadata from './block.json';

const TIMEFRAMES = [
	{ value: 'this_month', label: __( 'This month', 'wpgh-blocks' ) },
	{ value: 'last_3_months', label: __( 'Last 3 months', 'wpgh-blocks' ) },
	{ value: 'last_6_months', label: __( 'Last 6 months', 'wpgh-blocks' ) },
	{ value: 'last_12_months', label: __( 'Last 12 months', 'wpgh-blocks' ) },
	{ value: 'this_year', label: __( 'This year so far', 'wpgh-blocks' ) },
	{ value: 'year', label: __( 'A specific year', 'wpgh-blocks' ) },
	{ value: 'custom', label: __( 'Custom range', 'wpgh-blocks' ) },
];

// GitHub launched in 2008.
const YEARS = Array.from(
	{ length: new Date().getFullYear() - 2007 },
	( _, i ) => new Date().getFullYear() - i
);

const LEVEL_LABELS = [
	__( 'No contributions', 'wpgh-blocks' ),
	__( 'Level 1 (fewest)', 'wpgh-blocks' ),
	__( 'Level 2', 'wpgh-blocks' ),
	__( 'Level 3', 'wpgh-blocks' ),
	__( 'Level 4 (most)', 'wpgh-blocks' ),
];

function DateField( { label, value, onChange } ) {
	return (
		<div className="wpgh-field">
			<BaseControl.VisualLabel>{ label }</BaseControl.VisualLabel>
			<Dropdown
				popoverProps={ { placement: 'left-start' } }
				renderToggle={ ( { onToggle, isOpen } ) => (
					<Button
						variant="secondary"
						onClick={ onToggle }
						aria-expanded={ isOpen }
					>
						{ value
							? dateI18n( 'M j, Y', value )
							: __( 'Choose a date', 'wpgh-blocks' ) }
					</Button>
				) }
				renderContent={ () => (
					<DatePicker
						currentDate={ value }
						onChange={ ( next ) => onChange( next.slice( 0, 10 ) ) }
					/>
				) }
			/>
		</div>
	);
}

function Swatches( { colors } ) {
	return (
		<span className="wpgh-swatches" aria-hidden="true">
			{ colors.map( ( color, i ) => (
				<span key={ i } style={ { background: color } } />
			) ) }
		</span>
	);
}

export default function Edit( { attributes, setAttributes } ) {
	const {
		username,
		timeframe,
		year,
		startDate,
		endDate,
		colorScheme,
		customColors,
		orientation,
		squareSize,
		squareGap,
		squareRadius,
		fitWidth,
		weekStart,
		showTotal,
		showMonthLabels,
		showDayLabels,
		showLegend,
	} = attributes;

	const thisYear = new Date().getFullYear();
	const schemeColors =
		colorScheme === 'custom'
			? customColors
			: palettes[ colorScheme ]?.colors || [];

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Data', 'wpgh-blocks' ) }>
					<UsernameControl
						value={ username }
						onChange={ ( value ) =>
							setAttributes( { username: value } )
						}
					/>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Timeframe', 'wpgh-blocks' ) }
						value={ timeframe }
						options={ TIMEFRAMES }
						onChange={ ( value ) =>
							setAttributes( { timeframe: value } )
						}
					/>
					{ timeframe === 'year' && (
						<SelectControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							label={ __( 'Year', 'wpgh-blocks' ) }
							value={ String( year || thisYear ) }
							options={ YEARS.map( ( y ) => ( {
								value: String( y ),
								label: String( y ),
							} ) ) }
							onChange={ ( value ) =>
								setAttributes( { year: parseInt( value, 10 ) } )
							}
						/>
					) }
					{ timeframe === 'custom' && (
						<>
							<DateField
								label={ __( 'Start date', 'wpgh-blocks' ) }
								value={ startDate }
								onChange={ ( value ) =>
									setAttributes( { startDate: value } )
								}
							/>
							<DateField
								label={ __( 'End date', 'wpgh-blocks' ) }
								value={ endDate }
								onChange={ ( value ) =>
									setAttributes( { endDate: value } )
								}
							/>
							<p className="components-base-control__help">
								{ __(
									'GitHub returns at most one year at a time, so longer ranges show the final 12 months.',
									'wpgh-blocks'
								) }
							</p>
						</>
					) }
				</PanelBody>

				<PanelBody title={ __( 'Squares', 'wpgh-blocks' ) }>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Color scheme', 'wpgh-blocks' ) }
						value={ colorScheme }
						options={ Object.entries( palettes ).map(
							( [ value, p ] ) => ( {
								value,
								label: p.label,
							} )
						) }
						onChange={ ( value ) =>
							setAttributes( { colorScheme: value } )
						}
					/>
					{ schemeColors.length > 0 && (
						<Swatches colors={ schemeColors } />
					) }
					{ colorScheme === 'theme' && (
						<p className="components-base-control__help">
							{ __(
								'Shades of the block’s text color. Set it under Styles → Color.',
								'wpgh-blocks'
							) }
						</p>
					) }
					{ colorScheme === 'custom' &&
						LEVEL_LABELS.map( ( label, i ) => (
							<div key={ i } className="wpgh-field">
								<BaseControl.VisualLabel>
									{ label }
								</BaseControl.VisualLabel>
								<ColorPalette
									value={ customColors[ i ] }
									clearable={ false }
									onChange={ ( color ) => {
										const next = [ ...customColors ];
										next[ i ] =
											color ||
											metadata.attributes.customColors
												.default[ i ];
										setAttributes( { customColors: next } );
									} }
								/>
							</div>
						) ) }
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Orientation', 'wpgh-blocks' ) }
						help={ __(
							'Automatic lays weeks out in columns, and switches to rows in narrow spaces such as sidebars.',
							'wpgh-blocks'
						) }
						value={ orientation }
						options={ [
							{
								value: 'auto',
								label: __( 'Automatic', 'wpgh-blocks' ),
							},
							{
								value: 'horizontal',
								label: __(
									'Horizontal (weeks in columns)',
									'wpgh-blocks'
								),
							},
							{
								value: 'vertical',
								label: __(
									'Vertical (weeks in rows)',
									'wpgh-blocks'
								),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { orientation: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Stretch to fill width', 'wpgh-blocks' ) }
						help={ __(
							'Squares grow to fill the block instead of stopping at a maximum size.',
							'wpgh-blocks'
						) }
						checked={ fitWidth }
						onChange={ ( value ) =>
							setAttributes( { fitWidth: value } )
						}
					/>
					{ ! fitWidth && (
						<RangeControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							label={ __(
								'Maximum square size (px)',
								'wpgh-blocks'
							) }
							help={ __(
								'Squares shrink to fit narrower spaces.',
								'wpgh-blocks'
							) }
							min={ 6 }
							max={ 40 }
							value={ squareSize }
							onChange={ ( value ) =>
								setAttributes( { squareSize: value } )
							}
						/>
					) }
					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Gap (px)', 'wpgh-blocks' ) }
						min={ 0 }
						max={ 12 }
						value={ squareGap }
						onChange={ ( value ) =>
							setAttributes( { squareGap: value } )
						}
					/>
					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Corner radius (px)', 'wpgh-blocks' ) }
						min={ 0 }
						max={ 20 }
						value={ squareRadius }
						onChange={ ( value ) =>
							setAttributes( { squareRadius: value } )
						}
					/>
				</PanelBody>

				<PanelBody title={ __( 'Display', 'wpgh-blocks' ) }>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Weeks start on', 'wpgh-blocks' ) }
						value={ weekStart }
						options={ [
							{
								value: 'sunday',
								label: __( 'Sunday', 'wpgh-blocks' ),
							},
							{
								value: 'monday',
								label: __( 'Monday', 'wpgh-blocks' ),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { weekStart: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Show total', 'wpgh-blocks' ) }
						checked={ showTotal }
						onChange={ ( value ) =>
							setAttributes( { showTotal: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Show month labels', 'wpgh-blocks' ) }
						checked={ showMonthLabels }
						onChange={ ( value ) =>
							setAttributes( { showMonthLabels: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Show day labels', 'wpgh-blocks' ) }
						checked={ showDayLabels }
						onChange={ ( value ) =>
							setAttributes( { showDayLabels: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Show legend', 'wpgh-blocks' ) }
						checked={ showLegend }
						onChange={ ( value ) =>
							setAttributes( { showLegend: value } )
						}
					/>
				</PanelBody>
			</InspectorControls>

			<Preview
				name={ metadata.name }
				attributes={ attributes }
				setAttributes={ setAttributes }
				icon="grid-view"
				label={ metadata.title }
				ready={ hasUsername( username ) }
				hint={ sprintf(
					/* translators: %s: panel name. */
					__(
						'Enter a GitHub username in the %s panel.',
						'wpgh-blocks'
					),
					__( 'Data', 'wpgh-blocks' )
				) }
			/>
		</>
	);
}
